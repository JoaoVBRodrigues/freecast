<script setup lang="ts">
import CharacterPanel from '@/Components/CharacterPanel.vue';
import MacroSteps, { type MacroDefinition, type MacroStep } from '@/Components/MacroSteps.vue';
import PrivateChatGroups from '@/Components/PrivateChatGroups.vue';
import WorkspaceDialog from '@/Components/WorkspaceDialog.vue';
import { damageTypes } from '@/characterSheet';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useRoomEventRecovery, type RoomSyncEnvelope } from '@/composables/useRoomEventRecovery';
import { isRoomAccessEvent, useRoomAccessReconciliation } from '@/composables/useRoomAccessReconciliation';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import {
    BookOpen,
    Check,
    ChevronDown,
    Dices,
    LockKeyhole,
    MapPinned,
    MessageSquare,
    PanelRight,
    Paperclip,
    Send,
    Settings,
    Shield,
    Users,
    X,
    Trash2,
} from '@lucide/vue';
import { computed, nextTick, onUnmounted, reactive, ref, watch } from 'vue';
import { echo, useEcho, useEchoPresence } from '@laravel/echo-vue';

interface RoomMember {
    id: number;
    name: string;
    role: 'owner' | 'master' | 'player';
}

const rollAudiences = {
    room: 'Toda a mesa',
    self: 'Somente autor',
    author_masters: 'Autor e mestres',
    masters: 'Somente mestres',
    recipient: 'Destinatário e autor',
} as const;
type RollAudience = keyof typeof rollAudiences;

interface RoomMessage {
    id: number;
    command_id?: string;
    author_id?: number;
    author: string;
    recipient?: string | null;
    message_type?: 'public' | 'narration' | 'private' | 'action' | 'thought' | 'roll' | 'spell';
    spell_cast_id?: string;
    spell_name?: string;
    spell_level?: number;
    slot_level?: number | null;
    ritual?: boolean;
    duration?: string;
    save_dc?: number | null;
    effect?: { type: 'damage' | 'heal'; dice: string; damage_type?: keyof typeof damageTypes; concentration: boolean };
    persona_character_id?: number | null;
    persona_name?: string | null;
    body: string;
    assets?: Array<{ id: number; name: string; url: string }>;
    created_at: string;
    expression?: string;
    roll_audience?: RollAudience;
    character_name?: string;
    purpose?: string;
    sheet_modifier?: number;
    manual_adjustment?: number;
    weapon_name?: string;
    damage_type?: keyof typeof damageTypes | null;
    roll_kind?: 'attack' | 'damage';
    critical?: boolean;
    components?: Array<{ kind: string; sign: number; count?: number; sides?: number; results?: number[]; kept_results?: number[]; value?: number; subtotal: number }>;
    total?: number;
    pending?: boolean;
}

interface Macro {
    id: number;
    scope: 'personal_room' | 'personal_global' | 'shared_room';
    name: string;
    body: string;
    definition?: MacroDefinition | null;
    revision: number;
}

interface PersonaCharacter {
    id: number;
    name: string;
    is_npc?: boolean;
    can_edit: boolean;
}

interface PersonaSnapshot {
    characters: PersonaCharacter[];
    active_persona_id: number | null;
}

interface PresenceUser {
    id: number;
    name: string;
    role: RoomMember['role'];
}

const props = defineProps<{
    room: { id: number; title: string; system: string; description: string; owner_name: string; is_owner: boolean; active_map_id: number | null; active_map_title: string | null };
    user_id: number;
    can_manage: boolean;
    members: RoomMember[];
    messages: RoomMessage[];
    history_before: number | null;
    macros: Macro[];
    library_assets: Array<{ id: number; name: string; url: string }>;
    panels: Record<string, boolean>;
    persona: PersonaSnapshot;
}>();

const panelState = reactive({ ...props.panels });
const characterVersion = ref(0);
const privateChatVersion = ref(0);
const privateChatConnectionVersion = ref(0);
const showPanelMenu = ref(false);
const messageList = ref<RoomMessage[]>([...props.messages]);
const macroList = ref<Macro[]>([...props.macros]);
const messageBody = ref('');
const messageType = ref<'public' | 'narration' | 'private' | 'action' | 'thought'>('public');
const composingRoll = computed(() => messageType.value === 'public' && /^\/r(?:\s|$)/.test(messageBody.value.trim()));
const rollAudience = ref<RollAudience>('room');
const rollRecipientId = ref<number | null>(null);
const rollNotice = ref('');
const personaSnapshot = ref(props.persona);
const personaCharacterId = ref(props.persona.active_persona_id);
const messageEditor = ref<HTMLTextAreaElement | null>(null);
const recipientId = ref<number | null>(null);
const selectedAssetIds = ref<number[]>([]);
const messageError = ref('');
const historyBefore = ref(props.history_before);
const initialMessageId = props.messages.at(-1)?.id ?? 0;
const historyLoading = ref(false);
interface DamageTarget { id: number; name: string; revision: number; hp_current: number; hp_max: number; sheet_rules?: unknown }
const damageRoll = ref<RoomMessage | null>(null);
const damageTargets = ref<DamageTarget[]>([]);
const damageTargetId = ref<number | null>(null);
const damageBusy = ref(false);
const damageError = ref('');
const damageNotice = ref('');
const onlineMembers = ref<number[]>([]);
const macroName = ref('');
const macroBody = ref('');
const macroFormat = ref<'text' | 'structured'>('text');
const macroSteps = ref<MacroStep[]>([{ type: 'message', text: '' }]);
const macroScope = ref<'personal_room' | 'personal_global' | 'shared_room'>('personal_room');
const macroError = ref('');
const macroCreating = ref(false);
const macroEdit = ref<{ macro: Macro; name: string; steps: MacroStep[] } | null>(null);
const macroEditError = ref('');
const macroEditing = ref(false);
const macroRun = ref<Macro | null>(null);
const macroTargets = ref<PersonaCharacter[]>([]);
const macroTargetId = ref<number | null>(null);
const macroRunError = ref('');
const macroRunning = ref(false);
const panels = [
    { key: 'library', label: 'Exibir Biblioteca da mesa' },
    { key: 'macros', label: 'Exibir Macros' },
    { key: 'combat', label: 'Exibir Tracker de Combate' },
    { key: 'participants', label: 'Exibir participantes' },
];

function syncPersonas(snapshot: PersonaSnapshot) {
    const characters = snapshot.characters.filter(character => character.can_edit && (props.can_manage || !character.is_npc));
    const active = snapshot.active_persona_id;
    if (active !== personaSnapshot.value.active_persona_id
        || (personaCharacterId.value !== null && !characters.some(character => character.id === personaCharacterId.value))) {
        personaCharacterId.value = active;
    }
    personaSnapshot.value = { characters, active_persona_id: active };
}

function selectConfirmedPersona(id: number) {
    if (personaSnapshot.value.active_persona_id === id) personaCharacterId.value = id;
}

let personaReloading = false;
let personaReloadPending = false;
let personaDisposed = false;
function refreshPersonasWithoutPanel() {
    if (personaDisposed || panelState.combat) return;
    if (personaReloading) {
        personaReloadPending = true;
        return;
    }
    personaReloading = true;
    personaReloadPending = false;
    router.reload({
        only: ['persona'],
        onFinish: () => {
            personaReloading = false;
            if (personaReloadPending) refreshPersonasWithoutPanel();
        },
    });
}
watch(() => props.persona, snapshot => {
    if (!panelState.combat) syncPersonas(snapshot);
});

function messageKey(item: RoomMessage): string {
    if (item.pending) return `pending:${item.command_id}`;
    if (item.message_type === 'spell') return `spell:${item.spell_cast_id}`;
    return `${item.message_type === 'roll' ? 'roll' : 'message'}:${item.id}`;
}

function upsertMessage(item: RoomMessage): void {
    const key = messageKey(item);
    const existingIndex = messageList.value.findIndex((message) => messageKey(message) === key);
    if (existingIndex >= 0) {
        messageList.value.splice(existingIndex, 1, { ...messageList.value[existingIndex], ...item, pending: false });
    } else {
        messageList.value.push(item);
    }
    messageList.value.sort((left, right) => left.created_at.localeCompare(right.created_at));
    nextTick(() => {
        const list = document.querySelector('.chat-history');
        if (list) list.scrollTop = list.scrollHeight;
    });
}

function formatMessageBody(body: string): string {
    return body
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;')
        .replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[^*])\*([^*\n]+)\*(?!\*)/g, '$1<em>$2</em>')
        .replace(/__([^_\n]+)__/g, '<u>$1</u>')
        .replace(/\n/g, '<br>');
}

function wrapMessageSelection(marker: string): void {
    const editor = messageEditor.value;
    if (!editor) return;

    const start = editor.selectionStart;
    const end = editor.selectionEnd;
    const selected = messageBody.value.slice(start, end);
    messageBody.value = `${messageBody.value.slice(0, start)}${marker}${selected}${marker}${messageBody.value.slice(end)}`;
    nextTick(() => {
        editor.focus();
        const selectionStart = start + marker.length;
        editor.setSelectionRange(selectionStart, selectionStart + selected.length);
    });
}

function applyEvent(event: RoomSyncEnvelope): void {
    const payload = event.payload;
    if (isRoomAccessEvent(event.type)) void reconcileRoomAccess();
    if (event.type === 'private-chat.changed') privateChatVersion.value++;
    if (event.type === 'characters.changed' || event.type.startsWith('map.')) {
        characterVersion.value++;
        refreshPersonasWithoutPanel();
    }

    if (event.type === 'message.created') {
        const message = payload as unknown as RoomMessage;
        if (message.id > initialMessageId) upsertMessage({ ...message, command_id: event.commandId });
    } else if (event.type === 'dice.rolled') {
        upsertMessage({
            ...(payload as unknown as RoomMessage),
            message_type: 'roll',
            command_id: event.commandId,
            body: '',
        });
    } else if (event.type === 'spell.cast') {
        upsertMessage({ ...(payload as unknown as RoomMessage), id: 0, body: '', message_type: 'spell' });
    } else if (event.type === 'room.active_map') {
        router.reload({ only: ['room'] });
    } else if (event.type === 'macro.updated') {
        const macro = payload as unknown as Macro;
        if (macro.scope === 'shared_room' || event.stream === 'user') {
            const index = macroList.value.findIndex((item) => item.id === macro.id);
            if (index < 0) macroList.value.push(macro);
            else if (macro.revision >= macroList.value[index].revision) macroList.value.splice(index, 1, macro);
        }
    } else if (event.type === 'macro.deleted') {
        macroList.value = macroList.value.filter((macro) => macro.id !== payload.id);
    }
}

const reconcileRoomAccess = useRoomAccessReconciliation(props.room.id, () => props.can_manage, ({ room, members }) => {
    const current = new Map(props.members.map(member => [member.id, member]));
    if (room.title !== props.room.title || room.system !== props.room.system || room.description !== props.room.description ||
        members.length !== current.size || members.some(member => member.role !== current.get(member.id)?.role || member.name !== current.get(member.id)?.name)) {
        router.reload({ only: ['room', 'members'] });
    }
});

const { receive: receiveEvent, recover: recoverEvents } = useRoomEventRecovery(props.room.id, applyEvent, (error) => {
    if (axios.isAxiosError(error) && error.response?.status === 403) void reconcileRoomAccess();
    console.error('Não foi possível recuperar os eventos da mesa.', error);
});

const presence = useEchoPresence<RoomSyncEnvelope>(
    `rooms.${props.room.id}`,
    '.room.state.changed',
    receiveEvent,
);
presence.channel()
    .here((users: PresenceUser[]) => {
        onlineMembers.value = users.map((user) => user.id);
        void recoverEvents();
    })
    .joining((user: PresenceUser) => {
        if (!onlineMembers.value.includes(user.id)) onlineMembers.value.push(user.id);
    })
    .leaving((user: PresenceUser) => {
        onlineMembers.value = onlineMembers.value.filter((id) => id !== user.id);
    });

useEcho<RoomSyncEnvelope>(`users.${props.user_id}`, '.room.state.changed', receiveEvent, [], 'private');
if (props.can_manage) {
    useEchoPresence<RoomSyncEnvelope>(`rooms.${props.room.id}.masters`, '.room.state.changed', receiveEvent);
}

const stopObservingConnection = echo().connector.onConnectionChange((status) => {
    if (status === 'connected') {
        void reconcileRoomAccess();
        characterVersion.value++;
        privateChatConnectionVersion.value++;
        refreshPersonasWithoutPanel();
        void recoverEvents();
    }
    else onlineMembers.value = [];
});
onUnmounted(() => {
    personaDisposed = true;
    stopObservingConnection();
});

const togglePanel = (key: string) => {
    panelState[key] = !panelState[key];
    router.patch(`/mesas/${props.room.id}/preferencias`, { panels: { ...panelState } }, {
        preserveScroll: true,
        preserveState: true,
    });
};

async function sendMessage(): Promise<void> {
    const body = messageBody.value.trim();
    const rolling = composingRoll.value;
    const audience = rollAudience.value;
    if (!body || (rolling && audience === 'recipient' && !rollRecipientId.value)) return;
    const idempotencyKey = crypto.randomUUID();
    const optimistic: RoomMessage | null = rolling
        ? null
        : {
            id: -Date.now(),
            command_id: idempotencyKey,
            author: props.members.find((member) => member.id === props.user_id)?.name ?? 'Você',
            author_id: props.user_id,
            recipient: messageType.value === 'private' ? props.members.find((member) => member.id === recipientId.value)?.name ?? null : null,
            message_type: messageType.value,
            persona_character_id: personaCharacterId.value,
            persona_name: personaCharacterId.value
                ? personaSnapshot.value.characters.find((character) => character.id === personaCharacterId.value)?.name ?? null
                : null,
            body,
            assets: props.library_assets.filter((asset) => selectedAssetIds.value.includes(asset.id)),
            created_at: new Date().toISOString(),
            pending: true,
        };
    if (optimistic) upsertMessage(optimistic);
    messageError.value = '';
    rollNotice.value = '';
    try {
        const response = await axios.post(`/mesas/${props.room.id}/mensagens`, {
            body,
            message_type: messageType.value,
            recipient_user_id: messageType.value === 'private' ? recipientId.value : null,
            persona_character_id: rolling ? null : personaCharacterId.value,
            asset_ids: rolling ? [] : selectedAssetIds.value,
            ...(rolling ? { roll_audience: audience } : {}),
            ...(rolling && audience === 'recipient' ? { roll_recipient_user_id: rollRecipientId.value } : {}),
            idempotency_key: idempotencyKey,
        }, { headers: { Accept: 'application/json' } });
        if (optimistic) {
            messageList.value = messageList.value.filter((message) => !message.pending || message.command_id !== idempotencyKey);
            if (typeof response.data.messageId === 'number') {
                const confirmed = { ...optimistic, id: response.data.messageId, pending: false };
                if (!messageList.value.some((message) => messageKey(message) === messageKey(confirmed))) {
                    upsertMessage(confirmed);
                }
            }
        }
        messageBody.value = '';
        selectedAssetIds.value = [];
        if (rolling && audience === 'masters') rollNotice.value = 'Rolagem enviada aos mestres.';
    } catch (error) {
        if (optimistic) messageList.value = messageList.value.filter((message) => !message.pending || message.command_id !== idempotencyKey);
        messageError.value = 'Não foi possível enviar. Verifique o destinatário, os anexos e a conexão.';
        console.error('Falha ao enviar mensagem.', error);
    }
}

async function loadOlderMessages(): Promise<void> {
    if (!historyBefore.value || historyLoading.value) return;
    historyLoading.value = true;
    try {
        const response = await axios.get(`/mesas/${props.room.id}/historico`, {
            params: { before: historyBefore.value, limit: 50 },
            headers: { Accept: 'application/json' },
        });
        const older = response.data.messages as RoomMessage[];
        const list = document.querySelector('.chat-history');
        const distanceFromBottom = list ? list.scrollHeight - list.scrollTop : 0;
        const currentKeys = new Set(messageList.value.map(messageKey));
        messageList.value = [...older.filter((item) => !currentKeys.has(messageKey(item))), ...messageList.value];
        historyBefore.value = response.data.nextBefore;
        await nextTick();
        if (list) list.scrollTop = list.scrollHeight - distanceFromBottom;
    } catch (error) {
        messageError.value = 'Não foi possível carregar o histórico anterior.';
        console.error('Falha ao carregar histórico.', error);
    } finally {
        historyLoading.value = false;
    }
}

async function loadDamageTargets() {
    const { data } = await axios.get<{ characters: DamageTarget[] }>(`/mesas/${props.room.id}/personagens`);
    damageTargets.value = data.characters.filter(character => character.sheet_rules);
}

async function openDamage(roll: RoomMessage) {
    damageRoll.value = roll;
    damageTargetId.value = null;
    damageTargets.value = [];
    damageError.value = '';
    damageNotice.value = '';
    damageBusy.value = true;
    try {
        await loadDamageTargets();
    } catch {
        damageError.value = 'Não foi possível carregar os alvos.';
    } finally {
        damageBusy.value = false;
    }
}

async function applyDamage() {
    const roll = damageRoll.value;
    const target = damageTargets.value.find(character => character.id === damageTargetId.value);
    if (!roll || !target || damageBusy.value) return;
    damageBusy.value = true;
    damageError.value = '';
    try {
        const effect = roll.spell_cast_id
            ? { action: 'apply-spell-effect', spell_cast_id: roll.spell_cast_id }
            : { action: 'apply-roll-damage', damage_roll_id: roll.id };
        const { data } = await axios.post(`/mesas/${props.room.id}/personagens/comandos`, {
            ...effect, character_id: target.id, expected_revision: target.revision, idempotency_key: crypto.randomUUID(),
        });
        characterVersion.value++;
        damageNotice.value = `${target.name}: ${data.summary.hp}/${target.hp_max} PV.`;
        if (data.spell) {
            damageNotice.value += ` ${data.spell.spell_name} · ${data.spell.roll.expression} = ${data.spell.roll.total}.`;
            if (data.spell.save) damageNotice.value += ` Resistência ${data.spell.save.total}/${data.spell.save.dc}.`;
        }
        damageRoll.value = null;
    } catch (error) {
        damageError.value = axios.isAxiosError(error) ? (error.response?.data.message ?? 'Não foi possível aplicar o dano.') : 'Não foi possível aplicar o dano.';
        if (axios.isAxiosError(error) && error.response?.status === 409) {
            await loadDamageTargets().catch(() => { damageTargets.value = []; });
        }
    } finally {
        damageBusy.value = false;
    }
}

async function createMacro(): Promise<void> {
    macroError.value = '';
    macroCreating.value = true;
    try {
        await axios.post(`/mesas/${props.room.id}/macros`, {
            scope: macroScope.value,
            name: macroName.value,
            ...(macroFormat.value === 'structured'
                ? { definition: { version: 1, steps: macroSteps.value } }
                : { body: macroBody.value }),
            idempotency_key: crypto.randomUUID(),
        }, { headers: { Accept: 'application/json' } });
        macroName.value = '';
        macroBody.value = '';
        macroSteps.value = [{ type: 'message', text: '' }];
    } catch (error) {
        macroError.value = 'Não foi possível salvar a macro. Confira o nome, o escopo e as ações.';
        console.error('Falha ao criar macro.', error);
    } finally {
        macroCreating.value = false;
    }
}

async function runMacro(macro: Macro): Promise<void> {
    messageError.value = '';
    const definition = macro.definition;
    if (definition?.steps.some(step => step.type === 'sheet-check')) {
        macroRun.value = macro;
        macroTargets.value = [];
        macroTargetId.value = null;
        macroRunError.value = '';
        macroRunning.value = true;
        try {
            const { data } = await axios.get<{ characters: (PersonaCharacter & { sheet_rules?: unknown })[] }>(
                `/mesas/${props.room.id}/personagens`, { headers: { Accept: 'application/json' } },
            );
            macroTargets.value = data.characters.filter(character => character.can_edit && character.sheet_rules && (props.can_manage || !character.is_npc));
        } catch {
            macroRunError.value = 'Não foi possível carregar as fichas autorizadas.';
        } finally {
            macroRunning.value = false;
        }
        return;
    }
    try {
        await axios.post(`/mesas/${props.room.id}/macros/${macro.id}/executar`, {
            ...(definition ? { expected_revision: macro.revision } : {}),
            idempotency_key: crypto.randomUUID(),
        }, { headers: { Accept: 'application/json' } });
    } catch (error) {
        messageError.value = `Não foi possível executar a macro “${macro.name}”.`;
        console.error('Falha ao executar macro.', error);
    }
}

async function runMacroWithCharacter(): Promise<void> {
    const macro = macroRun.value;
    if (!macro || macroTargetId.value === null) return;
    macroRunError.value = '';
    macroRunning.value = true;
    try {
        await axios.post(`/mesas/${props.room.id}/macros/${macro.id}/executar`, {
            character_id: macroTargetId.value,
            expected_revision: macro.revision,
            idempotency_key: crypto.randomUUID(),
        }, { headers: { Accept: 'application/json' } });
        macroRun.value = null;
    } catch (error) {
        macroRunError.value = axios.isAxiosError(error) && error.response?.status === 409
            ? 'A macro mudou. Feche e abra a execução novamente.'
            : 'Não foi possível executar a macro com esta ficha.';
    } finally {
        macroRunning.value = false;
    }
}

async function editMacro(macro: Macro): Promise<void> {
    macroError.value = '';
    if (macro.definition) {
        macroEditError.value = '';
        macroEdit.value = { macro, name: macro.name, steps: macro.definition.steps.map(step => ({ ...step })) };
        return;
    }
    const name = window.prompt('Nome da macro', macro.name);
    if (name === null) return;
    const body = window.prompt('Ações (uma mensagem ou /r por linha)', macro.body);
    if (body === null) return;
    try {
        await axios.patch(`/mesas/${props.room.id}/macros/${macro.id}`, {
            name,
            body,
            expected_revision: macro.revision,
            idempotency_key: crypto.randomUUID(),
        }, { headers: { Accept: 'application/json' } });
    } catch (error) {
        macroError.value = 'A macro mudou ou você não tem permissão para editá-la.';
        console.error('Falha ao editar macro.', error);
    }
}

async function saveStructuredMacro(): Promise<void> {
    const draft = macroEdit.value;
    if (!draft) return;
    macroEditError.value = '';
    macroEditing.value = true;
    try {
        await axios.patch(`/mesas/${props.room.id}/macros/${draft.macro.id}`, {
            name: draft.name,
            definition: { version: 1, steps: draft.steps },
            expected_revision: draft.macro.revision,
            idempotency_key: crypto.randomUUID(),
        }, { headers: { Accept: 'application/json' } });
        macroEdit.value = null;
    } catch (error) {
        macroEditError.value = axios.isAxiosError(error) && error.response?.status === 409
            ? 'A macro mudou. Feche e abra a edição novamente.'
            : 'Não foi possível salvar a macro. Confira as ações e suas permissões.';
    } finally {
        macroEditing.value = false;
    }
}

async function deleteMacro(macro: Macro): Promise<void> {
    if (!window.confirm(`Excluir a macro “${macro.name}”?`)) return;
    try {
        await axios.delete(`/mesas/${props.room.id}/macros/${macro.id}`, {
            data: { expected_revision: macro.revision, idempotency_key: crypto.randomUUID() },
            headers: { Accept: 'application/json' },
        });
    } catch (error) {
        macroError.value = 'Não foi possível excluir a macro.';
        console.error('Falha ao excluir macro.', error);
    }
}

const leaveRoom = () => router.post(`/mesas/${props.room.id}/sair`);
const authorClass = (author: string) => author === props.room.owner_name ? 'message-master' : 'message-player';
const timestamp = (value: string) => new Date(value).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
</script>

<template>
    <Head :title="room.title" />
    <AppLayout :room-title="room.title" :room-id="room.id">
        <template #tab-actions>
            <div class="panel-menu-wrap">
                <button class="icon-button room-menu-button" type="button" aria-label="Exibir painéis" @click="showPanelMenu = !showPanelMenu">
                    <PanelRight :size="15" /><span>Painéis</span><ChevronDown :size="12" />
                </button>
                <div v-if="showPanelMenu" class="panel-menu" role="menu">
                    <label v-for="panel in panels" :key="panel.key">
                        <input :checked="panelState[panel.key]" type="checkbox" @change="togglePanel(panel.key)" />
                        {{ panel.label }}
                    </label>
                    <span class="panel-menu-divider"></span>
                    <button type="button" @click="showPanelMenu = false"><Check :size="13" /> Concluído</button>
                </div>
            </div>
            <button v-if="!room.is_owner" class="icon-button leave-room-button" type="button" @click="leaveRoom">
                <span>Sair da mesa</span><X :size="14" />
            </button>
            <Link class="icon-button map-library-tab-link" :href="`/mesas/${room.id}/mapas`" aria-label="Mapas e biblioteca" title="Mapas e biblioteca">
                <MapPinned :size="14" /><span>Mapas</span>
            </Link>
            <Link v-if="room.active_map_id" class="icon-button map-library-tab-link" :href="`/mesas/${room.id}/mapas/${room.active_map_id}`">
                <MapPinned :size="14" /><span>Mapa ativo: {{ room.active_map_title }}</span>
            </Link>
        </template>
        <section class="room-page">
            <div
                class="room-workspace"
                :class="{
                    'room-no-left': !panelState.library && !panelState.macros && !panelState.combat,
                    'room-no-right': !panelState.participants,
                    'room-with-right': panelState.participants,
                }"
            >
                <aside v-if="panelState.library || panelState.macros || panelState.combat" class="room-left-column">
                    <section v-if="panelState.library" class="room-panel library-panel">
                        <header class="room-panel-heading">
                            <h2><BookOpen :size="14" /> Biblioteca</h2>
                            <Link class="tiny-icon-button" :href="`/mesas/${room.id}/mapas`" aria-label="Abrir biblioteca de imagens"><span>+</span></Link>
                        </header>
                        <div class="library-tree">
                            <Link :href="`/mesas/${room.id}/mapas`"><BookOpen :size="14" /> Mapas e imagens da mesa</Link>
                            <p class="tree-hint">Envie imagens e organize mapas na biblioteca.</p>
                        </div>
                    </section>

                    <section v-if="panelState.macros" class="room-panel macros-panel">
                        <header class="room-panel-heading">
                            <h2><Dices :size="14" /> Macros</h2>
                        </header>
                        <form class="macro-create-form" @submit.prevent="createMacro">
                            <input v-model="macroName" aria-label="Nome da nova macro" maxlength="40" placeholder="Nome" required />
                            <label>Formato
                                <select v-model="macroFormat" aria-label="Formato da nova macro">
                                    <option value="text">Texto</option>
                                    <option value="structured">Estruturada</option>
                                </select>
                            </label>
                            <textarea v-if="macroFormat === 'text'" v-model="macroBody" aria-label="Ações da nova macro" maxlength="3000" rows="2" placeholder="Mensagem ou /r por linha" required></textarea>
                            <MacroSteps v-else v-model="macroSteps" />
                            <select v-model="macroScope" aria-label="Escopo da nova macro">
                                <option value="personal_room">Pessoal nesta mesa</option>
                                <option value="personal_global">Pessoal global</option>
                                <option v-if="can_manage" value="shared_room">Compartilhada da mesa</option>
                            </select>
                            <button class="macro-manage" type="submit" :disabled="macroCreating"><Settings :size="12" /> Criar macro</button>
                        </form>
                        <p v-if="macroError" class="field-error" role="alert">{{ macroError }}</p>
                        <div v-for="macro in macroList" :key="macro.id" class="macro-row-wrap">
                            <button class="macro-row" type="button" :aria-label="`Executar macro ${macro.name}`" @click="runMacro(macro)">
                                <span>{{ macro.name }} <small>{{ macro.scope === 'shared_room' ? 'Mesa' : macro.scope === 'personal_global' ? 'Global' : 'Pessoal' }}</small></span><Dices :size="12" />
                            </button>
                            <button
                                v-if="macro.scope !== 'shared_room' || can_manage"
                                class="tiny-icon-button"
                                type="button"
                                :aria-label="`Editar macro ${macro.name}`"
                                @click="editMacro(macro)"
                            ><Settings :size="12" /></button>
                            <button
                                v-if="macro.scope !== 'shared_room' || can_manage"
                                class="tiny-icon-button"
                                type="button"
                                :aria-label="`Excluir macro ${macro.name}`"
                                @click="deleteMacro(macro)"
                            ><Trash2 :size="12" /></button>
                        </div>
                    </section>

                    <section v-if="panelState.combat" class="room-panel combat-panel"><CharacterPanel :room-id="room.id" :can-manage="can_manage" :members="members" :assets="library_assets" :version="characterVersion" @snapshot="syncPersonas" @persona-selected="selectConfirmedPersona" /></section>
                </aside>

                <section class="room-panel chat-panel" aria-label="Conversa da mesa">
                    <header class="room-panel-heading chat-heading">
                        <h2><MessageSquare :size="14" /> Conversa</h2>
                        <PrivateChatGroups :room-id="room.id" :user-id="user_id" :can-manage="can_manage" :members="members"
                            :assets="library_assets" :persona-id="personaCharacterId" :version="privateChatVersion"
                            :connection-version="privateChatConnectionVersion" />
                    </header>

                    <div class="chat-history" aria-live="polite">
                        <button v-if="historyBefore" class="chat-load-older" type="button" :disabled="historyLoading" @click="loadOlderMessages">
                            {{ historyLoading ? 'Carregando…' : 'Carregar mensagens anteriores' }}
                        </button>
                        <div class="chat-date-divider"><span>Hoje</span></div>
                        <article
                            v-for="item in messageList"
                            :key="messageKey(item)"
                            class="chat-message"
                            :class="[authorClass(item.author), `chat-message-${item.message_type ?? 'public'}`, { 'chat-message-pending': item.pending }]"
                        >
                            <span class="chat-avatar" :class="authorClass(item.author)">{{ item.author.slice(0, 1) }}</span>
                            <div class="chat-message-content">
                                <header>
                                    <strong>{{ item.persona_name ?? item.author }}</strong>
                                    <small v-if="item.message_type === 'private'">{{ item.author_id === user_id ? `Para ${item.recipient}` : 'Mensagem privada' }}</small>
                                    <time>{{ timestamp(item.created_at) }}</time>
                                </header>
                                <template v-if="item.message_type === 'roll'">
                                    <small v-if="item.roll_audience">{{ rollAudiences[item.roll_audience] }}</small>
                                    <p v-if="item.character_name"><strong>{{ item.character_name }} · {{ item.purpose }}<template v-if="item.weapon_name"> · {{ item.weapon_name }}</template></strong></p>
                                    <p><strong>/r {{ item.expression }} = {{ item.total }}</strong></p>
                                    <small v-if="item.sheet_modifier !== undefined">Ficha {{ item.sheet_modifier >= 0 ? '+' : '' }}{{ item.sheet_modifier }}<template v-if="item.manual_adjustment"> · Ajuste manual {{ item.manual_adjustment >= 0 ? '+' : '' }}{{ item.manual_adjustment }}</template></small>
                                    <small v-for="(component, index) in item.components" :key="index">
                                        {{ component.kind === 'dice' ? `${component.count}d${component.sides}: ${component.results?.join(', ')}` : `constante ${component.value}` }}
                                        <span v-if="component.kept_results"> · Mantidos: {{ component.kept_results.join(', ') }}</span>
                                        ({{ component.subtotal >= 0 ? '+' : '' }}{{ component.subtotal }})
                                    </small>
                                    <small v-if="item.roll_kind === 'damage' && item.damage_type">Dano {{ damageTypes[item.damage_type] }}<template v-if="item.critical"> · Crítico</template></small>
                                    <button v-if="can_manage && item.roll_kind === 'damage'" type="button" :disabled="damageBusy" @click="openDamage(item)">Aplicar dano do cartão</button>
                                </template>
                                <template v-else-if="item.message_type === 'spell' && item.effect">
                                    <p><strong>{{ item.character_name }} conjurou {{ item.spell_name }}</strong></p>
                                    <small>{{ item.ritual ? 'Ritual (+10 min)' : item.slot_level ? `Espaço de nível ${item.slot_level}` : (item.spell_level ? 'Sem consumo de espaço' : 'Truque') }} · {{ item.effect.type === 'heal' ? 'Cura' : item.effect.damage_type ? damageTypes[item.effect.damage_type] : 'Dano' }} {{ item.effect.dice }}<template v-if="item.save_dc"> · CD {{ item.save_dc }}</template><template v-if="item.effect.concentration"> · Concentração</template><template v-if="item.duration"> · {{ item.duration }}</template></small>
                                    <button v-if="can_manage" type="button" :disabled="damageBusy" @click="openDamage(item)">Aplicar efeito da magia</button>
                                </template>
                                <p v-else v-html="formatMessageBody(item.body)"></p>
                                <a v-for="asset in item.assets ?? []" :key="asset.id" class="chat-asset-link" :href="asset.url" target="_blank" rel="noreferrer">
                                    <Paperclip :size="11" /> {{ asset.name }}
                                </a>
                            </div>
                        </article>
                        <div v-if="!messageList.length" class="chat-empty">A conversa da mesa começa aqui.</div>
                    </div>

                    <form class="chat-composer" @submit.prevent="sendMessage">
                        <div class="chat-message-options">
                            <label>
                                <span class="sr-only">Tipo da mensagem</span>
                                <select v-model="messageType" aria-label="Tipo da mensagem" @change="recipientId = null">
                                    <option value="public">Pública</option>
                                    <option value="narration">Narração</option>
                                    <option value="action">Ação</option>
                                    <option value="thought">Pensamento</option>
                                    <option value="private">Privada</option>
                                </select>
                            </label>
                            <label v-if="personaSnapshot.characters.length && !composingRoll">
                                <span class="sr-only">Interpretar personagem ou NPC</span>
                                <select v-model.number="personaCharacterId" aria-label="Interpretar personagem ou NPC">
                                    <option :value="null">Sem persona</option>
                                    <option v-for="character in personaSnapshot.characters" :key="character.id" :value="character.id">
                                        {{ character.name }}{{ character.is_npc ? ' · NPC' : '' }}
                                    </option>
                                </select>
                            </label>
                            <label v-if="messageType === 'private'">
                                <span class="sr-only">Destinatário</span>
                                <select v-model.number="recipientId" aria-label="Destinatário da mensagem privada" required>
                                    <option :value="null" disabled>Escolher participante</option>
                                    <option v-for="member in members.filter((item) => item.id !== user_id)" :key="member.id" :value="member.id">{{ member.name }}</option>
                                </select>
                            </label>
                            <label v-if="composingRoll">
                                <span class="sr-only">Audiência da rolagem</span>
                                <select v-model="rollAudience" aria-label="Audiência da rolagem" @change="rollRecipientId = null">
                                    <option v-for="(label, audience) in rollAudiences" :key="audience" :value="audience">{{ label }}</option>
                                </select>
                            </label>
                            <label v-if="composingRoll && rollAudience === 'recipient'">
                                <span class="sr-only">Destinatário da rolagem</span>
                                <select v-model.number="rollRecipientId" aria-label="Destinatário da rolagem" required>
                                    <option :value="null" disabled>Escolher participante</option>
                                    <option v-for="member in members.filter((item) => item.id !== user_id)" :key="member.id" :value="member.id">{{ member.name }}</option>
                                </select>
                            </label>
                            <label v-if="library_assets.length && !composingRoll" class="chat-asset-select">
                                <span class="sr-only">Anexar imagem da biblioteca</span>
                                <select v-model="selectedAssetIds" multiple aria-label="Anexar imagens da biblioteca">
                                    <option v-for="asset in library_assets" :key="asset.id" :value="asset.id">{{ asset.name }}</option>
                                </select>
                            </label>
                        </div>
                        <textarea
                            ref="messageEditor"
                            v-model="messageBody"
                            aria-label="Digite uma mensagem"
                            placeholder="Digite uma mensagem..."
                            rows="2"
                            maxlength="2000"
                            @keydown.enter.exact.prevent="sendMessage"
                        ></textarea>
                        <div class="composer-toolbar">
                            <div class="formatting-tools">
                                <button type="button" aria-label="Negrito" @click="wrapMessageSelection('**')"><strong>B</strong></button>
                                <button class="italic-tool" type="button" aria-label="Itálico" @click="wrapMessageSelection('*')">I</button>
                                <button class="underline-tool" type="button" aria-label="Sublinhado" @click="wrapMessageSelection('__')">U</button>
                                <span class="toolbar-divider"></span>
                                <button type="button" aria-label="Inserir rolagem" @click="messageType = 'public'; messageBody = messageBody.trim() ? `${messageBody}\n/r 1d20` : '/r 1d20'"><Dices :size="15" /></button>
                            </div>
                            <button class="send-message" type="submit" aria-label="Enviar mensagem" :disabled="!messageBody.trim() || (messageType === 'private' && !recipientId) || (composingRoll && rollAudience === 'recipient' && !rollRecipientId)">
                                <Send :size="14" />
                            </button>
                        </div>
                        <p v-if="messageError" class="field-error" role="alert">{{ messageError }}</p>
                        <p v-if="rollNotice" role="status">{{ rollNotice }}</p>
                        <p v-if="damageNotice" role="status">{{ damageNotice }}</p>
                    </form>
                </section>

                <aside v-if="panelState.participants" class="room-panel participants-panel">
                    <header class="room-panel-heading participant-heading">
                        <h2><Users :size="14" /> Participantes <span>{{ members.length }}</span></h2>
                    </header>
                    <div class="participant-group-label"><span>Mestre</span><i></i></div>
                    <article v-for="member in members.filter((item) => item.role !== 'player')" :key="member.id" class="participant-card">
                        <span class="participant-avatar avatar-master">{{ member.name.slice(0, 1) }}</span>
                        <div class="participant-details">
                            <strong>{{ member.name }}</strong>
                            <span class="participant-role"><Shield :size="10" /> {{ member.role === 'owner' ? 'Proprietário · Mestre' : 'Co-mestre' }}</span>
                            <small>{{ onlineMembers.includes(member.id) ? 'Conectado agora' : 'Membro cadastrado' }}</small>
                        </div>
                    </article>

                    <div class="participant-group-label players-label"><span>Jogadores</span><i></i></div>
                    <p v-if="!members.some(member => member.role === 'player')" class="participant-note">Nenhum jogador cadastrado nesta mesa.</p>
                    <article v-for="member in members.filter((item) => item.role === 'player')" :key="member.id" class="participant-card">
                        <span class="participant-avatar">{{ member.name.slice(0, 1) }}</span>
                        <div class="participant-details">
                            <strong>{{ member.name }}</strong>
                            <span class="participant-role">Jogador</span>
                            <small>{{ onlineMembers.includes(member.id) ? 'Conectado agora' : 'Membro cadastrado' }}</small>
                        </div>
                    </article>

                    <Link v-if="can_manage" class="invite-player" :href="`/mesas/${room.id}/convites`">
                        <Users :size="13" /> Convidar jogadores
                    </Link>
                    <Link v-if="room.is_owner" class="invite-player" :href="`/mesas/${room.id}/configuracoes`">
                        <Settings :size="13" /> Configurações da mesa
                    </Link>
                    <div class="participant-note"><LockKeyhole :size="11" /> Apenas participantes veem esta mesa.</div>
                </aside>
            </div>
            <WorkspaceDialog :open="!!macroEdit" title="Editar macro estruturada" @close="!macroEditing && (macroEdit = null)">
                <form v-if="macroEdit" class="macro-create-form" @submit.prevent="saveStructuredMacro">
                    <label>Nome da macro<input v-model="macroEdit.name" maxlength="40" required /></label>
                    <MacroSteps v-model="macroEdit.steps" />
                    <p v-if="macroEditError" class="field-error" role="alert">{{ macroEditError }}</p>
                    <button class="macro-manage" type="submit" :disabled="macroEditing">Salvar macro</button>
                </form>
            </WorkspaceDialog>
            <WorkspaceDialog :open="!!macroRun" title="Executar macro estruturada" @close="!macroRunning && (macroRun = null)">
                <form v-if="macroRun" class="macro-create-form" @submit.prevent="runMacroWithCharacter">
                    <p>{{ macroRun.name }}</p>
                    <label>Personagem da macro
                        <select v-model="macroTargetId" aria-label="Personagem da macro" :disabled="macroRunning" required>
                            <option :value="null" disabled>Selecione</option>
                            <option v-for="target in macroTargets" :key="target.id" :value="target.id">{{ target.name }}</option>
                        </select>
                    </label>
                    <p v-if="!macroRunning && !macroTargets.length && !macroRunError">Nenhuma ficha D&D 2024 autorizada.</p>
                    <p v-if="macroRunError" class="field-error" role="alert">{{ macroRunError }}</p>
                    <button class="macro-manage" type="submit" :disabled="macroRunning || macroTargetId === null">Executar macro</button>
                </form>
            </WorkspaceDialog>
            <WorkspaceDialog :open="!!damageRoll" :title="damageRoll?.spell_cast_id ? 'Aplicar efeito de magia' : 'Aplicar dano da rolagem'" @close="!damageBusy && (damageRoll = null)">
                <form v-if="damageRoll" class="damage-roll-form" @submit.prevent="applyDamage">
                    <p v-if="damageRoll.spell_cast_id">{{ damageRoll.spell_name }} · {{ damageRoll.effect?.dice }}</p>
                    <p v-else>{{ damageRoll.weapon_name }} · {{ damageRoll.total }} de dano</p>
                    <label>{{ damageRoll.spell_cast_id ? 'Alvo da magia' : 'Alvo do dano' }} <select v-model="damageTargetId" :disabled="damageBusy" required>
                        <option :value="null" disabled>Selecione</option>
                        <option v-for="target in damageTargets" :key="target.id" :value="target.id">{{ target.name }} · {{ target.hp_current }}/{{ target.hp_max }} PV</option>
                    </select></label>
                    <p v-if="!damageBusy && !damageTargets.length && !damageError">Nenhuma ficha D&D 2024 disponível.</p>
                    <p v-if="damageError" class="field-error" role="alert">{{ damageError }}</p>
                    <button type="submit" :disabled="damageBusy || damageTargetId === null">{{ damageRoll.spell_cast_id ? 'Aplicar efeito' : 'Aplicar dano' }}</button>
                </form>
            </WorkspaceDialog>
        </section>
    </AppLayout>
</template>
