<script setup lang="ts">
import axios from 'axios';
import WorkspaceDialog from '@/Components/WorkspaceDialog.vue';
import DndCharacterSheet from '@/Components/DndCharacterSheet.vue';
import Dnd2024Rules from '@/Components/Dnd2024Rules.vue';
import Dnd2024Recovery from '@/Components/Dnd2024Recovery.vue';
import Dnd2024Weapons from '@/Components/Dnd2024Weapons.vue';
import ResourceCounters from '@/Components/ResourceCounters.vue';
import { dnd2024Template, newDndSheet, type DndSheet, type Resource, type SheetRules } from '@/characterSheet';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

interface Character {
    id: number; name: string; hp_current: number; hp_max: number; revision: number; can_edit: boolean;
    portrait_url: string | null; notes?: string; attributes?: Array<{ name: string; value: string }>;
    resources?: Resource[]; sheet_data?: DndSheet | Record<string, never>; sheet_rules?: SheetRules;
    assigned_user_id?: number | null; portrait_asset_id?: number | null; is_public?: boolean;
    is_npc?: boolean;
    conditions?: Array<{id:number; key:string; name:string; intensity:number; visibility:string}>;
    concentration?: {id:number; source_name:string; spell_name?:string|null; status:string; visibility:string; pending_dc?:number|null; pending_count?:number}|null;
}
interface Participant { id: string; character_id: number; name: string; initiative: number }
interface Combat { revision: number; active: boolean; round: number; active_id: string | null; participants: Participant[] }
interface Snapshot { characters: Character[]; combat: Combat; active_persona_id: number | null }
const props = defineProps<{
    roomId: number; canManage: boolean; version: number;
    members?: Array<{ id: number; name: string; role?: string }>;
    assets?: Array<{ id: number; name: string }>;
    token?: { id: number; revision: number; character_id?: number | null } | null;
}>();
const emit = defineEmits<{ changed: []; snapshot: [data: Pick<Snapshot, 'characters' | 'active_persona_id'>]; 'persona-selected': [id: number] }>();
const characters = ref<Character[]>([]);
const combat = ref<Combat>({ revision: 1, active: false, round: 0, active_id: null, participants: [] });
const draft = ref<Character | null>(null);
const savedCharacter = computed(() => characters.value.find(character => character.id === draft.value?.id));
const draftConflict = computed(() => !!savedCharacter.value && draft.value?.revision !== savedCharacter.value.revision);
const dndSheet = computed(() => {
    const sheet = draft.value?.sheet_data;
    return sheet?.template === 'dnd5' || sheet?.template === dnd2024Template ? sheet as DndSheet : null;
});
function selectTemplate(event: Event) {
    if (!draft.value || !draft.value.can_edit) return;
    const template = (event.target as HTMLSelectElement).value;
    draft.value.sheet_data = template === 'dnd5' || template === dnd2024Template ? newDndSheet(template) : {};
}
const error = ref('');
const syncError = ref('');
const notice = ref('');
const submitting = ref(false);
const opening = ref(false);
const snapshotReady = ref(false);
const busy = computed(() => submitting.value || opening.value || !snapshotReady.value);
const combatCharacter = ref<number | null>(null);
const initiative = ref(0);
let generation = 0;
let draftBaseline = '';
let acknowledged: { revision: number; characterId?: number } | null = null;
let refreshing: Promise<void> | null = null;
let refreshTimer: number | null = null;
const snapshotRequests = new AbortController();

function refresh(): Promise<void> {
    if (snapshotRequests.signal.aborted) return Promise.resolve();
    generation++;
    refreshing ??= refreshLatest().finally(() => { refreshing = null; });
    return refreshing;
}

async function refreshLatest() {
    while (!snapshotRequests.signal.aborted) {
        const current = generation;
        try {
            const { data } = await axios.get<Snapshot>(`/mesas/${props.roomId}/personagens`, {
                signal: snapshotRequests.signal, timeout: 15000,
            });
            if (snapshotRequests.signal.aborted) return;
            if (current !== generation) continue;

            if (acknowledged) {
                const { characterId, revision } = acknowledged;
                const latest = characterId === undefined ? data.combat : data.characters.find(character => character.id === characterId);
                if (latest && latest.revision < revision) {
                    syncError.value = 'O comando foi salvo. Aguardando a versão atualizada da ficha ou do combate.';
                    return;
                }
                acknowledged = null;
            }
            characters.value = data.characters;
            combat.value = data.combat;
            reconcileDraft();
            snapshotReady.value = true;
            syncError.value = '';
            emit('snapshot', { characters: data.characters, active_persona_id: data.active_persona_id ?? null });
        } catch (failure) {
            if (snapshotRequests.signal.aborted) return;
            if (current !== generation) continue;
            if (axios.isAxiosError(failure) && [401, 403, 404].includes(failure.response?.status ?? 0)) {
                characters.value = [];
                closeDraft();
                snapshotReady.value = false;
                emit('snapshot', { characters: [], active_persona_id: null });
            }
            syncError.value = 'Não foi possível atualizar fichas e combate.';
        }
        return;
    }
}

function refreshVisiblePanel() {
    if (document.visibilityState === 'visible' && !refreshing && !submitting.value) void refresh();
}
onMounted(() => {
    void refresh();
    refreshTimer = window.setInterval(refreshVisiblePanel, 5000);
    document.addEventListener('visibilitychange', refreshVisiblePanel);
});
onUnmounted(() => {
    snapshotRequests.abort();
    if (refreshTimer !== null) window.clearInterval(refreshTimer);
    document.removeEventListener('visibilitychange', refreshVisiblePanel);
});
watch(() => props.version, () => { void refresh(); });

function replaceDraft(character: Character) {
    draftBaseline = JSON.stringify(character);
    draft.value = JSON.parse(draftBaseline);
}

function closeDraft() {
    draft.value = null;
    draftBaseline = '';
}

function reconcileDraft() {
    const current = draft.value;
    if (!current?.id) return;
    const latest = savedCharacter.value;
    // Reassignment and visibility changes can revoke previously authorized fields.
    if (!latest || (current.can_edit && !latest.can_edit)) {
        closeDraft();
    } else if (JSON.stringify(current) === draftBaseline && JSON.stringify(latest) !== draftBaseline) {
        replaceDraft(latest);
    }
}

function open(character?: Character) {
    replaceDraft(character ?? {
        id: 0, name: '', hp_current: 0, hp_max: 0, revision: 1, can_edit: true,
        portrait_url: null, notes: '', attributes: [], resources: [], assigned_user_id: null, portrait_asset_id: null, is_public: false, is_npc: false, sheet_data: {},
    });
    error.value = '';
    notice.value = '';
    if (character?.id) {
        opening.value = true;
        void refresh().finally(() => { opening.value = false; });
    }
}
async function send(path: string, data: Record<string, unknown>) {
    if (busy.value) return false;
    submitting.value = true;
    error.value = '';
    try {
        const response = await axios.post(`/mesas/${props.roomId}/${path}`, { ...data, idempotency_key: crypto.randomUUID() });
        const { revision, characterId } = response.data;
        if (typeof revision === 'number') {
            acknowledged = { revision, characterId };
            snapshotReady.value = false;
        }
        await refresh();
        emit('changed');
        return response.data;
    } catch (failure) {
        error.value = axios.isAxiosError(failure) ? (failure.response?.data.message ?? 'Falha ao salvar.') : 'Falha ao salvar.';
        if (axios.isAxiosError(failure) && failure.response?.status === 409) {
            snapshotReady.value = false;
            await refresh();
            if (data.action !== 'undo-health') {
                error.value = draftConflict.value ? 'Conflito: reabra a ficha antes de salvar novamente.' :
                    'O estado salvo mudou. Confira os valores e confirme a ação novamente.';
            }
        }
        return false;
    } finally { submitting.value = false; }
}
async function save() {
    const c = draft.value;
    if (!c || draftConflict.value) return;
    const submitted = JSON.stringify(c);
    const fields: Record<string, unknown> = { action: c.id ? 'update' : 'create', character_id: c.id || undefined, expected_revision: c.revision,
        name: c.name, notes: c.notes, attributes: c.attributes, resources: c.resources, hp_current: c.hp_current, hp_max: c.hp_max };
    if (c.sheet_data !== undefined) fields.sheet_data = c.sheet_data;
    if (props.canManage) Object.assign(fields, { assigned_user_id: c.assigned_user_id, portrait_asset_id: c.portrait_asset_id, is_public: c.is_public, is_npc: c.is_npc });
    if (await send('personagens/comandos', fields) && draft.value?.id === c.id &&
        (draft.value !== c || JSON.stringify(c) === submitted)) closeDraft();
}
async function applySheetCommand(data: Record<string, unknown>) {
    const character = draft.value;
    if (!character?.id || draftConflict.value) return;
    if (JSON.stringify(character) !== draftBaseline) {
        error.value = 'Salve ou reabra a ficha antes de usar a ação.';
        return;
    }
    const result = await send('personagens/comandos', { ...data, character_id: character.id, expected_revision: character.revision });
    if (result && draft.value?.id === character.id) {
        const summary = result.summary;
        if (data.action === 'roll') notice.value = 'Rolagem publicada para você e para o mestre.';
        else if (data.action === 'short-rest' || data.action === 'long-rest') {
            const rolls = summary.hit_dice_healing.map((die: { roll: { total: number } }) => die.roll.total);
            const dice = rolls.length ? ` Dados de vida rolados: ${rolls.join(', ')}.` : '';
            notice.value = `Descanso concluído. PV ${summary.hp_before} → ${summary.hp_after}. Dados recuperados: ${summary.hit_dice_restored}. Espaços recuperados: ${summary.spell_slots_restored}.${dice}`;
        } else if (data.action === 'spend-resource') notice.value = `${summary.resource_name}: ${summary.resource_before} → ${summary.resource_after}.`;
        else if (data.action === 'cast-spell') notice.value = summary.ritual
            ? `${summary.spell_name} conjurada como ritual. Acrescente 10 minutos ao tempo normal.`
            : summary.slot_level ? `${summary.spell_name} conjurada com espaço de nível ${summary.slot_level}.` : `${summary.spell_name} conjurada.`;
        else if (data.action === 'undo-health') notice.value = 'Alteração de PV revertida.';
        else if (data.action === 'apply-condition') notice.value = 'Condição aplicada.';
        else if (data.action === 'remove-condition') notice.value = 'Condição removida.';
        else if (data.action === 'concentration-save') notice.value = result.maintained ? 'Concentração mantida.' : 'Concentração encerrada.';
        else if (['start-concentration', 'end-concentration', 'concentration-intervene'].includes(String(data.action))) notice.value = 'Concentração atualizada.';
        else notice.value = 'Pontos de vida atualizados.';
    }
}
async function remove(c: Character) {
    if (window.confirm(`Remover ${c.name}?`)) {
        if (await send('personagens/comandos', { action: 'delete', character_id: c.id, expected_revision: c.revision }) &&
            draft.value?.id === c.id) closeDraft();
    }
}
function link(c: Character, unlink = false) {
    if (!props.token) return;
    return send('personagens/comandos', { action: 'link', character_id: c.id, expected_revision: c.revision, token_id: props.token.id, token_revision: props.token.revision, unlink });
}
function combatCommand(action: string, extra: Record<string, unknown> = {}) {
    return send('combate/comandos', { action, expected_revision: combat.value.revision, ...extra });
}
const selectedInitiatives = ref<string[]>([]);
const initiativeCandidates = computed(() => combat.value.participants.filter(p => characters.value.some(c => c.id === p.character_id && c.sheet_rules)));
const initiativeCandidateIds = computed(() => new Set(initiativeCandidates.value.map(p => p.id)));
watch(initiativeCandidateIds, eligible => {
    selectedInitiatives.value = selectedInitiatives.value.filter(id => eligible.has(id));
});
const firstTurn = computed(() => combat.value.round <= 1 && combat.value.active_id === combat.value.participants[0]?.id);
function rollCollectiveInitiative() {
    const participantIds = selectedInitiatives.value.filter(id => initiativeCandidateIds.value.has(id));
    if (selectedInitiatives.value.length && !participantIds.length) return;
    return combatCommand('roll-initiative-group', participantIds.length ? { participant_ids: participantIds } : {});
}
async function interpret(character: Character) {
    const result = await send('personagens/comandos', {
        action: 'set-active-persona', character_id: character.id, expected_revision: character.revision,
    });
    if (result) emit('persona-selected', character.id);
}
</script>

<template>
    <section class="character-panel" aria-label="Personagens e combate">
        <header><strong>Personagens</strong><button v-if="canManage" :disabled="busy" @click="open()">Novo personagem</button></header>
        <p v-if="error" role="alert">{{ error }}</p>
        <p v-if="syncError && !draft" role="status">{{ syncError }}</p>
        <div class="character-list">
            <article v-for="c in characters" :key="c.id" :data-character-id="c.id">
                <img v-if="c.portrait_url" :src="c.portrait_url" :alt="`Retrato de ${c.name}`" />
                <button @click="open(c)">{{ c.name }}</button><span>PV {{ c.hp_current }}/{{ c.hp_max }}</span>
                <meter :value="c.hp_current" :max="c.hp_max || 1" :aria-label="`PV de ${c.name}`" />
                <button v-if="canManage && token" :disabled="busy" @click="link(c, token.character_id === c.id)">{{ token.character_id === c.id ? 'Desvincular token' : 'Vincular token' }}</button>
                <button v-if="canManage || (c.can_edit && !c.is_npc)" :disabled="busy" @click="interpret(c)">Interpretar</button>
            </article>
            <small v-if="!characters.length">Nenhum personagem visível.</small>
        </div>
        <WorkspaceDialog :open="Boolean(draft)" :wide="Boolean(dndSheet)" :title="draft?.id ? 'Ficha do personagem' : 'Novo personagem'" @close="closeDraft">
        <form v-if="draft" class="character-form" :inert="opening" @submit.prevent="save">
            <p v-if="error" role="alert">{{ error }}</p>
            <p v-if="draftConflict" role="alert">A ficha salva mudou. Revise suas edições e reabra a ficha para usar a versão atual.</p>
            <p v-if="syncError" role="status">{{ syncError }}</p>
            <p v-if="notice" role="status">{{ notice }}</p>
            <label v-if="draft.can_edit && (!draft.id || !dndSheet)">Modelo da ficha<select :value="dndSheet?.template ?? 'basic'" aria-label="Modelo da ficha" @change="selectTemplate"><option value="basic">Ficha básica</option><option value="dnd5">D&D 5e</option><option :value="dnd2024Template">D&D 2024</option></select></label>
            <p v-if="draft.id && draft.can_edit && !dndSheet" class="sheet-hint">O modelo escolhido acrescenta seções vazias. Nome, PV, anotações, atributos e recursos existentes são preservados.</p>
            <template v-if="!dndSheet || !draft.can_edit">
            <label>Nome do personagem<input v-model="draft.name" :disabled="!draft.can_edit" required maxlength="100" /></label>
            <div class="character-pv"><label>PV atual<input v-model.number="draft.hp_current" :disabled="!draft.can_edit" type="number" min="0" :max="draft.hp_max" /></label><label>PV máximo<input v-model.number="draft.hp_max" :disabled="!draft.can_edit" type="number" min="0" max="1000000" /></label></div>
            </template>
            <p v-if="!draft.can_edit" class="sheet-hint">Resumo público. Apenas mestre e jogador autorizado podem abrir os dados da ficha.</p>
            <template v-if="draft.can_edit">
                <DndCharacterSheet v-if="dndSheet" :sheet="dndSheet" :character="draft" />
                <label v-else>Anotações privadas<textarea v-model="draft.notes" maxlength="20000" /></label>
                <Dnd2024Rules v-if="dndSheet?.rules_2024" :config="dndSheet.rules_2024" :calculated="draft.sheet_rules" :busy="busy || draftConflict" :can-manage="canManage" :conditions="draft.conditions" :concentration="draft.concentration" @command="applySheetCommand" />
                <Dnd2024Weapons v-if="dndSheet?.rules_2024" :weapons="dndSheet.rules_2024.weapons" :saved="!!draft.sheet_rules" :busy="busy || draftConflict" @command="applySheetCommand({ ...$event })" />
                <Dnd2024Recovery v-if="dndSheet?.rules_2024" :sheet="dndSheet" :resources="draft.resources ?? []" :saved="!!draft.sheet_rules" :busy="busy || draftConflict" @command="applySheetCommand" />
                <button v-if="canManage && draft.sheet_rules" type="button" :disabled="busy || draftConflict" @click="applySheetCommand({ action: 'undo-health' })">Reverter última alteração de PV</button>
                <template v-if="canManage">
                    <label>Jogador responsável<select v-model="draft.assigned_user_id"><option :value="null">Sem atribuição</option><option v-for="m in members?.filter(m => !m.role || m.role === 'player')" :key="m.id" :value="m.id">{{ m.name }}</option></select></label>
                    <label>Retrato da biblioteca<select v-model="draft.portrait_asset_id"><option :value="null">Sem retrato</option><option v-for="a in assets" :key="a.id" :value="a.id">{{ a.name }}</option></select></label>
                    <label><input v-model="draft.is_public" type="checkbox" /> Nome e PV visíveis à mesa</label>
                    <label><input v-model="draft.is_npc" type="checkbox" /> NPC controlado pelo mestre</label>
                </template>
                <fieldset v-if="!dndSheet || draft.attributes?.length"><legend>{{ dndSheet ? 'Atributos textuais da ficha básica' : 'Atributos' }}</legend><div v-for="(a, i) in draft.attributes" :key="i" class="character-pv"><input v-model="a.name" aria-label="Nome do atributo" required maxlength="60" /><input v-model="a.value" aria-label="Valor do atributo" required maxlength="200" /><button type="button" :aria-label="`Remover atributo ${i + 1}`" @click="draft.attributes?.splice(i, 1)">×</button></div><button type="button" @click="draft.attributes?.push({ name: '', value: '' })">Adicionar atributo</button></fieldset>
                <ResourceCounters v-if="!dndSheet" :resources="draft.resources ?? []" />
                <div class="character-form-actions"><button :disabled="busy || draftConflict">Salvar personagem</button><button v-if="canManage && draft.id" type="button" :disabled="busy || draftConflict" @click="remove(draft)">Remover personagem</button><button type="button" @click="closeDraft">Fechar ficha</button></div>
            </template>
            <button v-if="!draft.can_edit" type="button" @click="closeDraft">Fechar ficha</button>
        </form>
        </WorkspaceDialog>
        <hr />
        <header><strong>Combate · Rodada {{ combat.round }}</strong><span>{{ combat.active ? 'Em andamento' : 'Encerrado' }}</span></header>
        <ol class="combat-list">
            <li v-for="(p, index) in combat.participants" :key="p.id" :class="{ active: p.id === combat.active_id }">
                <strong v-if="p.id === combat.active_id" aria-label="Turno ativo">▶ </strong>{{ p.name }} · {{ p.initiative }}
                <template v-if="canManage">
                    <input :value="p.initiative" :disabled="busy" type="number" :aria-label="`Iniciativa de ${p.name}`" @change="combatCommand('initiative', { participant_id: p.id, initiative: Number(($event.target as HTMLInputElement).value) })" />
                    <template v-if="initiativeCandidateIds.has(p.id)">
                        <input v-model="selectedInitiatives" :disabled="busy" :value="p.id" type="checkbox" :aria-label="`Selecionar ${p.name} para rolagem coletiva`" />
                        <button :disabled="busy" @click="combatCommand('roll-initiative', { participant_id: p.id })">Rolar iniciativa de {{ p.name }}</button>
                    </template>
                    <button v-if="Number(combat.participants[index - 1]?.initiative) === Number(p.initiative)" :disabled="busy"
                        :aria-label="`Antecipar ${p.name} no empate`" @click="combatCommand('tie-break', { participant_id: p.id, direction: 'earlier' })">Subir</button>
                    <button v-if="Number(combat.participants[index + 1]?.initiative) === Number(p.initiative)" :disabled="busy"
                        :aria-label="`Adiar ${p.name} no empate`" @click="combatCommand('tie-break', { participant_id: p.id, direction: 'later' })">Descer</button>
                    <button :disabled="busy" @click="combatCommand('remove', { participant_id: p.id })">Remover</button>
                </template>
            </li>
        </ol>
        <div v-if="canManage" class="combat-actions">
            <select v-model="combatCharacter" aria-label="Personagem no combate"><option :value="null">Escolha personagem</option><option v-for="c in characters" :key="c.id" :value="c.id">{{ c.name }}</option></select>
            <input v-model.number="initiative" aria-label="Iniciativa" type="number" min="-1000000" max="1000000" />
            <button :disabled="busy || !combatCharacter" @click="combatCommand('add', { character_id: combatCharacter, initiative, ...(token?.character_id === combatCharacter ? { token_id: token.id } : {}) })">Adicionar ao combate</button>
            <button :disabled="busy || !initiativeCandidates.length" @click="rollCollectiveInitiative">Rolar iniciativa coletiva</button>
            <small v-if="initiativeCandidates.length">Sem seleção, rola para todos os participantes com ficha D&D 2024.</small>
            <button :disabled="busy" @click="combatCommand(combat.active ? 'end' : 'start')">{{ combat.active ? 'Encerrar combate' : 'Iniciar combate' }}</button>
            <button :disabled="busy || !combat.active || !combat.participants.length || firstTurn" @click="combatCommand('previous')">Turno anterior</button>
            <button :disabled="busy || !combat.active || !combat.participants.length" @click="combatCommand('next')">Próximo turno</button>
        </div>
    </section>
</template>

<style scoped>
.character-panel { padding: 7px; font-size: 11px; overflow: auto; max-height: 70vh; color: var(--text-primary, #ddd); }
header, .character-pv { display: flex; align-items: center; gap: 5px; justify-content: space-between; }
.character-list article { display: flex; flex-wrap: wrap; gap: 4px; align-items: center; padding: 5px 0; border-bottom: 1px solid #444; }
.character-list img { width: 24px; height: 24px; object-fit: cover; }
.character-list meter { width: 100%; height: 6px; }
.character-form { margin: 6px 0; padding: 6px; background: #282828; }
.character-form-actions { position: sticky; bottom: -16px; z-index: 2; display: flex; flex-wrap: wrap; gap: 5px; padding: 9px 0; background: #303030; border-top: 1px solid #666; }
label { display: block; margin: 4px 0; }
input:not([type=checkbox]), textarea, select { display: block; width: 100%; min-width: 0; padding: 3px; font-size: 11px; background: #222; color: #ddd; border: 1px solid #555; }
.character-pv > * { min-width: 0; flex: 1; } button { padding: 3px 5px; border: 1px solid #555; background: #3b3b3b; margin: 2px; } button:disabled { opacity: .5; } fieldset { border: 1px solid #444; padding: 4px; margin: 4px 0; } .active { color: #f5bc62; } .combat-list input[type=number] { display: inline-block; width: 48px; } .combat-actions { display: flex; flex-wrap: wrap; gap: 3px; } .combat-actions select { flex: 1; } .combat-actions input { width: 58px; } [role=alert] { color: #ffb8a3; }
</style>
