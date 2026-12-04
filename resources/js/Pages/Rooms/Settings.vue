<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { reactive, ref } from 'vue';

interface Member {
    id: number;
    name: string;
    role: 'owner' | 'master' | 'player';
}
interface Command {
    path: string;
    body: Record<string, string | number | boolean | null>;
    notice: string;
}

const props = defineProps<{
    room: { id: number; title: string; system: string; description: string; is_public: boolean; revision: number };
    members: Member[];
    banned: Array<Pick<Member, 'id' | 'name'>>;
}>();
const base = `/mesas/${props.room.id}`;
const form = reactive({
    title: props.room.title, system: props.room.system, description: props.room.description,
    is_public: props.room.is_public, password: '',
});
const draftRoles = reactive<Record<number, 'master' | 'player'>>({});
const revision = ref(props.room.revision);
const busy = ref(false);
const notice = ref('');
const error = ref('');
const shouldReload = ref(false);
const disconnectRetry = ref<{ command: Command; expectedRevision: number; key: string }>();
let priorAttempt: { signature: string; key: string } | undefined;

async function execute(command: Command, expectedRevision = revision.value, retryKey?: string) {
    const signature = JSON.stringify([command.path, expectedRevision, command.body]);
    if (!priorAttempt || priorAttempt.signature !== signature) {
        priorAttempt = { signature, key: retryKey ?? crypto.randomUUID() };
    }
    busy.value = true;
    error.value = '';
    notice.value = '';
    try {
        const { data } = await axios.patch<{ revision: number }>(command.path, {
            ...command.body, expected_revision: expectedRevision, idempotency_key: priorAttempt.key,
        });
        revision.value = data.revision;
        priorAttempt = undefined;
        disconnectRetry.value = undefined;
        if (command.path === base + '/configuracoes') form.password = '';
        notice.value = command.notice;
        router.reload({
            onSuccess: () => {
                revision.value = props.room.revision;
                Object.keys(draftRoles).forEach(id => delete draftRoles[Number(id)]);
            },
            onFinish: () => { busy.value = false; },
        });
    } catch (failure) {
        if (axios.isAxiosError(failure)) {
            const { status, data } = failure.response ?? {};
            if (status === 503 && priorAttempt) {
                disconnectRetry.value = { command, expectedRevision, key: priorAttempt.key };
            }
            shouldReload.value = status === 409;
            const details = data?.errors as Record<string, string[]> | undefined;
            error.value = (details ? Object.values(details).flat().join(' ') : data?.message) ||
                'Não foi possível salvar a alteração. Tente novamente.';
        } else {
            error.value = 'Não foi possível salvar a alteração. Tente novamente.';
        }
        busy.value = false;
    }
}

function saveSettings() {
    return execute({
        path: base + '/configuracoes',
        body: { ...form, password: form.is_public ? null : (form.password || null) },
        notice: 'Configurações salvas.',
    });
}

function saveRole(member: Member) {
    return execute({
        path: base + '/participantes/' + member.id,
        body: { action: 'role', role: draftRoles[member.id] },
        notice: 'Papel atualizado.',
    });
}

function changeAccess(member: Pick<Member, 'id' | 'name'>, action: 'remove' | 'ban' | 'unban') {
    const messages = {
        remove: ['Remover', 'Participante removido.'],
        ban: ['Banir', 'Participante banido.'],
        unban: ['Reabilitar a entrada de', 'Banimento removido. A pessoa pode solicitar entrada.'],
    };
    const [prompt, notice] = messages[action];
    if (!window.confirm(`${prompt} ${member.name}?`)) return;
    return execute({ path: base + '/participantes/' + member.id, body: { action }, notice });
}
</script>

<template>
    <Head title="Configurações da mesa" />
    <AppLayout :room-title="room.title" :room-id="room.id">
        <div class="page-content create-page settings-page">
            <Link class="back-link" :href="base">Voltar à mesa</Link>
            <section class="form-panel" aria-labelledby="settings-title">
                <h1 id="settings-title">Configurações da mesa</h1>
                <p v-if="notice" role="status">{{ notice }}</p>
                <p v-if="error" class="auth-error" role="alert">{{ error }}</p>
                <button v-if="shouldReload" type="button" class="button-secondary" @click="router.visit(base + '/configuracoes')">Recarregar configurações</button>
                <button v-if="disconnectRetry" :disabled="busy" type="button" class="button-secondary"
                    @click="execute(disconnectRetry.command, disconnectRetry.expectedRevision, disconnectRetry.key)">Repetir encerramento da conexão</button>
                <form @submit.prevent="saveSettings">
                    <fieldset class="room-form" :disabled="busy || shouldReload || Boolean(disconnectRetry)">
                        <legend>Dados da campanha</legend>
                        <label class="field-label" for="campaign-title">Nome da mesa</label>
                        <input id="campaign-title" v-model="form.title" required maxlength="80" />
                        <label class="field-label" for="campaign-system">Sistema</label>
                        <input id="campaign-system" v-model="form.system" required maxlength="60" />
                        <label class="field-label" for="campaign-description">Descrição</label>
                        <textarea id="campaign-description" v-model="form.description" maxlength="600" rows="4" />
                        <label class="field-label" for="campaign-visibility">Visibilidade</label>
                        <select id="campaign-visibility" v-model="form.is_public">
                            <option :value="true">Pública</option><option :value="false">Privada</option>
                        </select>
                        <template v-if="!form.is_public">
                            <label class="field-label" for="campaign-password">Senha de entrada</label>
                            <input id="campaign-password" v-model="form.password" type="password" autocomplete="new-password"
                                minlength="6" maxlength="100" aria-describedby="campaign-password-help" />
                            <p id="campaign-password-help">Deixe em branco para manter a senha atual. Ao tornar uma mesa pública em privada, defina uma senha.</p>
                        </template>
                        <button type="submit" class="button-primary">Salvar configurações</button>
                    </fieldset>
                </form>
            </section>
            <section class="form-panel" aria-labelledby="campaign-export-title">
                <h2 id="campaign-export-title">Portabilidade da campanha</h2>
                <p>Baixe um pacote ZIP para recuperar esta campanha em outra instalação do Freecast.</p>
                <a class="button-secondary" :href="base + '/exportar'">Exportar campanha Freecast</a>
            </section>
            <section class="form-panel" aria-labelledby="members-title">
                <h2 id="members-title">Participantes</h2>
                <p>Co-mestres conduzem a partida e gerenciam convites. O proprietário define papéis e revoga acesso.</p>
                <ul class="settings-members">
                    <li v-for="member in members" :key="member.id">
                        <strong>{{ member.name }}</strong>
                        <span v-if="member.role === 'owner'">Proprietário</span>
                        <template v-else>
                            <select :aria-label="`Papel de ${member.name}`" :value="draftRoles[member.id] ?? member.role"
                                :disabled="busy || shouldReload || Boolean(disconnectRetry)"
                                @change="draftRoles[member.id] = ($event.target as HTMLSelectElement).value as 'player' | 'master'">
                                <option value="player">Jogador</option><option value="master">Co-mestre</option>
                            </select>
                            <button class="button-secondary" type="button" :aria-label="`Salvar papel de ${member.name}`"
                                :disabled="busy || shouldReload || Boolean(disconnectRetry) || !draftRoles[member.id] || draftRoles[member.id] === member.role"
                                @click="saveRole(member)">Salvar papel</button>
                            <button class="button-secondary" type="button" :aria-label="`Remover ${member.name}`"
                                :disabled="busy || shouldReload || Boolean(disconnectRetry)" @click="changeAccess(member, 'remove')">Remover</button>
                            <button class="button-secondary" type="button" :aria-label="`Banir ${member.name}`"
                                :disabled="busy || shouldReload || Boolean(disconnectRetry)" @click="changeAccess(member, 'ban')">Banir</button>
                        </template>
                    </li>
                </ul>
                <h3>Participantes banidos</h3>
                <p v-if="!banned.length">Nenhum participante banido.</p>
                <ul v-else class="settings-members">
                    <li v-for="member in banned" :key="member.id">
                        <strong>{{ member.name }}</strong>
                        <button class="button-secondary" type="button" :aria-label="`Remover banimento de ${member.name}`"
                            :disabled="busy || shouldReload || Boolean(disconnectRetry)" @click="changeAccess(member, 'unban')">Remover banimento</button>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.settings-page { display: grid; gap: 1rem; }
.settings-page fieldset { border: 0; margin: 0; padding: 0; min-width: 0; }
.settings-page legend { margin-bottom: 0.5rem; }
.settings-members { display: grid; gap: 0.75rem; list-style: none; padding: 0; }
.settings-members li { display: flex; align-items: center; flex-wrap: wrap; gap: 0.5rem; }
</style>
