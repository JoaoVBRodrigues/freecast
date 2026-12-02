<script setup lang="ts">
import WorkspaceDialog from '@/Components/WorkspaceDialog.vue';
import { LockKeyhole } from '@lucide/vue';
import axios from 'axios';
import { computed, ref, watch } from 'vue';

interface Group {
    id: number;
    name: string;
    revision: number;
    can_read: boolean;
    member_ids: number[];
}

interface GroupMessage {
    id: number;
    author: string;
    persona_name: string | null;
    body: string;
    message_type: MessageType;
    roll: { expression: string; total: number; components: Array<{ results?: number[] }> } | null;
    assets: Array<{ id: number; name: string; url: string }>;
    created_at: string;
}

type MessageType = 'speech' | 'narration' | 'action' | 'thought' | 'roll';

const props = defineProps<{
    roomId: number;
    userId: number;
    canManage: boolean;
    members: Array<{ id: number; name: string }>;
    assets: Array<{ id: number; name: string }>;
    personaId: number | null;
    version: number;
    connectionVersion: number;
}>();

const typeNames: Record<MessageType, string> = {
    speech: 'Fala', narration: 'Narração', action: 'Ação', thought: 'Pensamento', roll: 'Rolagem',
};
const base = computed(() => '/mesas/' + props.roomId + '/grupos-privados');
const open = ref(false);
const groups = ref<Group[]>([]);
const selectedId = ref<number | null>(null);
const selected = computed(() => groups.value.find(group => group.id === selectedId.value));
const messages = ref<GroupMessage[]>([]);
const before = ref<number | null>(null);
const loading = ref(false);
const busy = ref(false);
const error = ref('');
const editor = ref<Group | null>(null);
const body = ref('');
const type = ref<MessageType>('speech');
const assetIds = ref<number[]>([]);
const pendingInvalidation = ref(false);
let generation = 0;
let sent: { path: string; input: string; key: string } | null = null;

function clearDraft() {
    body.value = '';
    type.value = 'speech';
    assetIds.value = [];
    sent = null;
}

function close() {
    open.value = false;
    generation++;
    groups.value = [];
    selectedId.value = null;
    messages.value = [];
    before.value = null;
    editor.value = null;
    error.value = '';
    clearDraft();
}

function openGroups() {
    open.value = true;
    pendingInvalidation.value = false;
    void refresh();
}

function showError(reason: unknown) {
    if (axios.isAxiosError(reason)) {
        const validation = Object.values(reason.response?.data?.errors ?? {}).flat().find(value => typeof value === 'string');
        error.value = typeof validation === 'string'
            ? validation
            : (reason.response?.status === 404 || reason.response?.status === 403
                ? 'O acesso ao grupo mudou.'
                : reason.response?.data?.message ?? 'Não foi possível concluir a operação.');
    } else {
        error.value = 'Não foi possível concluir a operação.';
    }
}

async function refresh() {
    if (!open.value) return;
    const request = ++generation;
    loading.value = true;
    messages.value = [];
    before.value = null;
    try {
        const { data } = await axios.get<{ groups: Group[] }>(base.value);
        if (request !== generation) return;
        groups.value = data.groups;
        if (!selected.value) {
            if (selectedId.value !== null) clearDraft();
            selectedId.value = groups.value[0]?.id ?? null;
        }
        if (selected.value?.can_read) {
            await readMessages(request, selected.value.id);
        } else {
            clearDraft();
        }
    } catch (reason) {
        if (request !== generation) return;
        showError(reason);
        if (axios.isAxiosError(reason) && [403, 404].includes(reason.response?.status ?? 0)) {
            groups.value = [];
            selectedId.value = null;
            editor.value = null;
            clearDraft();
        }
    } finally {
        if (request === generation) loading.value = false;
    }
}

async function readMessages(request: number, groupId: number, cursor: number | null = null) {
    const { data } = await axios.get<{ messages: GroupMessage[]; before: number | null }>(
        base.value + '/' + groupId + '/mensagens',
        { params: { before: cursor ?? undefined } },
    );
    if (request !== generation) return;
    messages.value = [...data.messages, ...messages.value];
    before.value = data.before;
}

async function readOlder() {
    if (!selected.value?.can_read || !before.value || loading.value) return;
    const request = generation;
    loading.value = true;
    try {
        await readMessages(request, selected.value.id, before.value);
    } catch (reason) {
        if (request !== generation) return;
        showError(reason);
        await refresh();
    } finally {
        if (request === generation) loading.value = false;
    }
}

function chooseGroup() {
    editor.value = null;
    error.value = '';
    clearDraft();
    void refresh();
}

function edit(group?: Group) {
    editor.value = group
        ? { ...group, member_ids: [...group.member_ids] }
        : { id: 0, name: '', revision: 0, can_read: false, member_ids: [props.userId] };
}

async function run(action: () => Promise<void>) {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    try {
        await action();
        await refresh();
    } catch (reason) {
        if (!open.value) return;
        showError(reason);
        if (axios.isAxiosError(reason) && [403, 404, 409].includes(reason.response?.status ?? 0)) {
            await refresh();
        }
    } finally {
        busy.value = false;
    }
}

function saveGroup() {
    const draft = editor.value;
    if (!draft) return;
    void run(async () => {
        const payload = { name: draft.name, member_ids: draft.member_ids, idempotency_key: crypto.randomUUID() };
        const { data } = draft.id
            ? await axios.patch(base.value + '/' + draft.id, { ...payload, expected_revision: draft.revision })
            : await axios.post(base.value, payload);
        if (!open.value) return;
        selectedId.value = data.groupId;
        editor.value = null;
    });
}

function leave() {
    const group = selected.value;
    if (!group?.can_read) return;
    void run(async () => {
        await axios.delete(base.value + '/' + group.id + '/participacao', {
            data: { expected_revision: group.revision, idempotency_key: crypto.randomUUID() },
        });
        clearDraft();
    });
}

function send() {
    const group = selected.value;
    if (!group?.can_read || (!body.value.trim() && !assetIds.value.length)) return;
    void run(async () => {
        const path = base.value + '/' + group.id + '/mensagens';
        const payload = {
            body: body.value, message_type: type.value, persona_character_id: props.personaId, asset_ids: assetIds.value,
        };
        const input = JSON.stringify(payload);
        if (sent?.path !== path || sent.input !== input) {
            sent = { path, input, key: crypto.randomUUID() };
        }
        await axios.post(path, { ...payload, idempotency_key: sent.key });
        if (selectedId.value === group.id) clearDraft();
    });
}

watch(() => props.version, () => {
    if (open.value) void refresh();
    else pendingInvalidation.value = true;
});

watch(() => props.connectionVersion, () => {
    if (open.value) void refresh();
});
</script>

<template>
    <button class="group-trigger" type="button" aria-label="Grupos privados" :title="pendingInvalidation ? 'Há atualizações' : undefined" @click="openGroups">
        <LockKeyhole :size="14" /> Grupos privados<span v-if="pendingInvalidation" class="group-update" aria-hidden="true"></span>
    </button>
    <WorkspaceDialog :open="open" title="Grupos privados" wide @close="close">
        <div class="private-groups" :aria-busy="loading">
            <p v-if="error" role="alert">{{ error }}</p>
            <div class="group-toolbar">
                <label v-if="groups.length">
                    Grupo
                    <select v-model.number="selectedId" :disabled="busy" @change="chooseGroup">
                        <option v-for="group in groups" :key="group.id" :value="group.id">{{ group.name }}</option>
                    </select>
                </label>
                <span v-else-if="!loading">Nenhum grupo disponível.</span>
                <button v-if="canManage" type="button" :disabled="busy" @click="edit()">Criar grupo</button>
                <button v-if="canManage && selected" type="button" :disabled="busy" @click="edit(selected)">Editar participantes</button>
                <button v-if="selected?.can_read" type="button" :disabled="busy || loading" @click="leave">Sair do grupo</button>
            </div>

            <form v-if="editor && canManage" class="group-form" @submit.prevent="saveGroup">
                <label>Nome do grupo <input v-model.trim="editor.name" required maxlength="100" :disabled="busy" /></label>
                <fieldset :disabled="busy">
                    <legend>Participantes</legend>
                    <label v-for="member in members" :key="member.id">
                        <input v-model="editor.member_ids" type="checkbox" :value="member.id" /> {{ member.name }}
                    </label>
                </fieldset>
                <p>Quem entra recebe as mensagens enviadas a partir da inclusão. Ao sair, perde acesso ao histórico.</p>
                <div class="group-toolbar">
                    <button type="submit" :disabled="busy">Salvar grupo</button>
                    <button type="button" :disabled="busy" @click="editor = null">Cancelar edição</button>
                </div>
            </form>

            <template v-if="selected?.can_read">
                <div class="group-history" aria-label="Histórico do grupo" aria-live="polite">
                    <button v-if="before" type="button" :disabled="loading" @click="readOlder">Carregar mensagens anteriores</button>
                    <p v-if="!messages.length && !loading">Nenhuma mensagem disponível.</p>
                    <article v-for="message in messages" :key="message.id">
                        <header>
                            <strong>{{ message.persona_name ?? message.author }}</strong>
                            <small>{{ typeNames[message.message_type] }} · {{ new Date(message.created_at).toLocaleString('pt-BR') }}</small>
                        </header>
                        <p v-if="message.roll">
                            <strong>{{ message.roll.expression }} = {{ message.roll.total }}</strong>
                            <span v-for="(component, index) in message.roll.components" :key="index">
                                {{ component.results?.length ? ' · ' + component.results.join(', ') : '' }}
                            </span>
                        </p>
                        <p v-else-if="message.body" class="group-message-body">{{ message.body }}</p>
                        <a v-for="asset in message.assets" :key="asset.id" :href="asset.url">{{ asset.name }}</a>
                    </article>
                </div>
                <form class="group-form" @submit.prevent="send">
                    <label>Tipo de mensagem
                        <select v-model="type" :disabled="busy">
                            <option v-for="(name, key) in typeNames" :key="key" :value="key">{{ name }}</option>
                        </select>
                    </label>
                    <label>
                        {{ type === 'roll' ? 'Expressão de dados' : 'Mensagem ao grupo' }}
                        <textarea v-model="body" :placeholder="type === 'roll' ? '1d20+4' : ''" maxlength="2000" :disabled="busy" :required="type === 'roll'" />
                    </label>
                    <details v-if="assets.length">
                        <summary>Anexos da biblioteca</summary>
                        <label v-for="asset in assets" :key="asset.id">
                            <input v-model="assetIds" type="checkbox" :value="asset.id" :disabled="busy || (assetIds.length >= 4 && !assetIds.includes(asset.id))" /> {{ asset.name }}
                        </label>
                    </details>
                    <button type="submit" :disabled="loading || busy || (!body.trim() && !assetIds.length)">Enviar ao grupo</button>
                </form>
            </template>
            <p v-else-if="selected && !loading">Você pode gerenciar este grupo. A leitura está disponível aos participantes.</p>
        </div>
    </WorkspaceDialog>
</template>

<style scoped>
.group-trigger, .group-toolbar { display: flex; align-items: center; gap: .5rem; }
.group-toolbar { flex-wrap: wrap; }
.group-update { width: .45rem; height: .45rem; background: currentColor; border-radius: 50%; }
.private-groups, .group-form, .group-history { display: grid; gap: .65rem; }
.group-form, .group-history article { padding: .7rem; border: 1px solid currentColor; border-radius: .35rem; }
.group-form label { display: block; }
.group-form label select, .group-form label textarea, .group-form label input:not([type="checkbox"]) { display: block; width: 100%; }
.group-form button { justify-self: start; }
.group-form p, .group-history p { margin: 0; }
.group-history { align-content: start; overflow: auto; max-height: 40vh; }
.group-history header, .group-history a { display: flex; align-items: baseline; gap: .5rem; }
.group-message-body { white-space: pre-wrap; overflow-wrap: anywhere; }
</style>
