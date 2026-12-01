<script setup lang="ts">
import axios from 'axios';
import WorkspaceDialog from '@/Components/WorkspaceDialog.vue';
import DndCharacterSheet from '@/Components/DndCharacterSheet.vue';
import Dnd2024Rules from '@/Components/Dnd2024Rules.vue';
import Dnd2024Recovery from '@/Components/Dnd2024Recovery.vue';
import Dnd2024Weapons from '@/Components/Dnd2024Weapons.vue';
import ResourceCounters from '@/Components/ResourceCounters.vue';
import { dnd2024Template, newDndSheet, type DndSheet, type Resource, type SheetRules } from '@/characterSheet';
import { computed, onMounted, ref, watch } from 'vue';

interface Character {
    id: number; name: string; hp_current: number; hp_max: number; revision: number; can_edit: boolean;
    portrait_url: string | null; notes?: string; attributes?: Array<{ name: string; value: string }>;
    resources?: Resource[]; sheet_data?: DndSheet | Record<string, never>; sheet_rules?: SheetRules;
    assigned_user_id?: number | null; portrait_asset_id?: number | null; is_public?: boolean;
}
interface Participant { id: string; character_id: number; name: string; initiative: number }
interface Combat { revision: number; active: boolean; round: number; active_id: string | null; participants: Participant[] }
const props = defineProps<{
    roomId: number; canManage: boolean; version: number;
    members?: Array<{ id: number; name: string; role?: string }>;
    assets?: Array<{ id: number; name: string }>;
    token?: { id: number; revision: number; character_id?: number | null } | null;
}>();
const emit = defineEmits<{ changed: [] }>();
const characters = ref<Character[]>([]);
const combat = ref<Combat>({ revision: 1, active: false, round: 0, active_id: null, participants: [] });
const draft = ref<Character | null>(null);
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
const notice = ref('');
const busy = ref(false);
const combatCharacter = ref<number | null>(null);
const initiative = ref(0);
let generation = 0;
let refreshing: Promise<void> | null = null;
function refresh(): Promise<void> {
    generation++;
    // A command must await the latest invalidation too, before enabling another
    // command with this panel's revision. Superseded requests cannot release it.
    refreshing ??= refreshLatest().finally(() => { refreshing = null; });
    return refreshing;
}
async function refreshLatest() {
    while (true) {
        const current = generation;
        try {
            const response = await axios.get(`/mesas/${props.roomId}/personagens`);
            if (current !== generation) continue;
            characters.value = response.data.characters;
            combat.value = response.data.combat;
            // Reassignment revokes an open editor too; never keep an obsolete private draft.
            if (draft.value?.id && !characters.value.some(c => c.id === draft.value?.id && c.can_edit)) draft.value = null;
        } catch {
            if (current !== generation) continue;
            error.value = 'Não foi possível atualizar fichas e combate.';
        }
        return;
    }
}
onMounted(refresh);
watch(() => props.version, refresh);
function open(character?: Character) {
    draft.value = character ? JSON.parse(JSON.stringify(character)) : {
        id: 0, name: '', hp_current: 0, hp_max: 0, revision: 1, can_edit: true,
        portrait_url: null, notes: '', attributes: [], resources: [], assigned_user_id: null, portrait_asset_id: null, is_public: false, sheet_data: {},
    };
    error.value = '';
    notice.value = '';
}
async function send(path: string, data: Record<string, unknown>) {
    if (busy.value) return false;
    busy.value = true;
    error.value = '';
    try {
        const response = await axios.post(`/mesas/${props.roomId}/${path}`, { ...data, idempotency_key: crypto.randomUUID() });
        await refresh();
        emit('changed');
        return response.data;
    } catch (failure) {
        error.value = axios.isAxiosError(failure) ? (failure.response?.data.message ?? 'Falha ao salvar.') : 'Falha ao salvar.';
        if (axios.isAxiosError(failure) && failure.response?.status === 409) {
            await refresh();
            // Keep edits for comparison; reopening loads the current revision.
            if (data.action !== 'undo-health') error.value = 'Conflito: reabra a ficha antes de salvar novamente.';
        }
        return false;
    } finally { busy.value = false; }
}
async function save() {
    const c = draft.value;
    if (!c) return;
    const fields: Record<string, unknown> = { action: c.id ? 'update' : 'create', character_id: c.id || undefined, expected_revision: c.revision,
        name: c.name, notes: c.notes, attributes: c.attributes, resources: c.resources, hp_current: c.hp_current, hp_max: c.hp_max };
    if (c.sheet_data !== undefined) fields.sheet_data = c.sheet_data;
    if (props.canManage) Object.assign(fields, { assigned_user_id: c.assigned_user_id, portrait_asset_id: c.portrait_asset_id, is_public: c.is_public });
    if (await send('personagens/comandos', fields)) draft.value = null;
}
async function applySheetCommand(data: Record<string, unknown>) {
    const character = draft.value;
    if (!character?.id) return;
    const saved = characters.value.find(item => item.id === character.id);
    if (JSON.stringify(saved) !== JSON.stringify(character)) {
        error.value = 'Salve ou reabra a ficha antes de usar a ação.';
        return;
    }
    const result = await send('personagens/comandos', { ...data, character_id: character.id, expected_revision: character.revision });
    if (result) {
        if (data.action !== 'roll') {
            const updated = characters.value.find(item => item.id === character.id);
            if (updated) open(updated);
        }
        const summary = result.summary;
        if (data.action === 'roll') notice.value = 'Rolagem publicada para você e para o mestre.';
        else if (data.action === 'short-rest' || data.action === 'long-rest') {
            const rolls = summary.hit_dice_healing.map((die: { roll: { total: number } }) => die.roll.total);
            const dice = rolls.length ? ` Dados de vida rolados: ${rolls.join(', ')}.` : '';
            notice.value = `Descanso concluído. PV ${summary.hp_before} → ${summary.hp_after}. Dados recuperados: ${summary.hit_dice_restored}. Espaços recuperados: ${summary.spell_slots_restored}.${dice}`;
        } else if (data.action === 'spend-resource') notice.value = `${summary.resource_name}: ${summary.resource_before} → ${summary.resource_after}.`;
        else if (data.action === 'cast-spell') notice.value = summary.slot_level ? `${summary.spell_name} conjurada com espaço de nível ${summary.slot_level}.` : `${summary.spell_name} conjurada.`;
        else if (data.action === 'undo-health') notice.value = 'Alteração de PV revertida.';
        else notice.value = 'Pontos de vida atualizados.';
    }
}
async function remove(c: Character) {
    if (window.confirm(`Remover ${c.name}?`)) {
        if (await send('personagens/comandos', { action: 'delete', character_id: c.id, expected_revision: c.revision })) draft.value = null;
    }
}
function link(c: Character, unlink = false) {
    if (!props.token) return;
    return send('personagens/comandos', { action: 'link', character_id: c.id, expected_revision: c.revision, token_id: props.token.id, token_revision: props.token.revision, unlink });
}
function combatCommand(action: string, extra: Record<string, unknown> = {}) {
    return send('combate/comandos', { action, expected_revision: combat.value.revision, ...extra });
}
</script>

<template>
    <section class="character-panel" aria-label="Personagens e combate">
        <header><strong>Personagens</strong><button v-if="canManage" :disabled="busy" @click="open()">Novo personagem</button></header>
        <p v-if="error" role="alert">{{ error }}</p>
        <div class="character-list">
            <article v-for="c in characters" :key="c.id" :data-character-id="c.id">
                <img v-if="c.portrait_url" :src="c.portrait_url" :alt="`Retrato de ${c.name}`" />
                <button @click="open(c)">{{ c.name }}</button><span>PV {{ c.hp_current }}/{{ c.hp_max }}</span>
                <meter :value="c.hp_current" :max="c.hp_max || 1" :aria-label="`PV de ${c.name}`" />
                <button v-if="canManage && token" :disabled="busy" @click="link(c, token.character_id === c.id)">{{ token.character_id === c.id ? 'Desvincular token' : 'Vincular token' }}</button>
            </article>
            <small v-if="!characters.length">Nenhum personagem visível.</small>
        </div>
        <WorkspaceDialog :open="Boolean(draft)" :wide="Boolean(dndSheet)" :title="draft?.id ? 'Ficha do personagem' : 'Novo personagem'" @close="draft = null">
        <form v-if="draft" class="character-form" @submit.prevent="save">
            <p v-if="error" role="alert">{{ error }}</p>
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
                <Dnd2024Rules v-if="dndSheet?.rules_2024" :config="dndSheet.rules_2024" :calculated="draft.sheet_rules" :busy="busy" @command="applySheetCommand" />
                <Dnd2024Weapons v-if="dndSheet?.rules_2024" :weapons="dndSheet.rules_2024.weapons" :saved="!!draft.sheet_rules" :busy="busy" @command="applySheetCommand({ ...$event })" />
                <Dnd2024Recovery v-if="dndSheet?.rules_2024" :sheet="dndSheet" :resources="draft.resources ?? []" :saved="!!draft.sheet_rules" :busy="busy" @command="applySheetCommand" />
                <button v-if="canManage && draft.sheet_rules" type="button" :disabled="busy" @click="applySheetCommand({ action: 'undo-health' })">Reverter última alteração de PV</button>
                <template v-if="canManage">
                    <label>Jogador responsável<select v-model="draft.assigned_user_id"><option :value="null">Sem atribuição</option><option v-for="m in members?.filter(m => !m.role || m.role === 'player')" :key="m.id" :value="m.id">{{ m.name }}</option></select></label>
                    <label>Retrato da biblioteca<select v-model="draft.portrait_asset_id"><option :value="null">Sem retrato</option><option v-for="a in assets" :key="a.id" :value="a.id">{{ a.name }}</option></select></label>
                    <label><input v-model="draft.is_public" type="checkbox" /> Nome e PV visíveis à mesa</label>
                </template>
                <fieldset v-if="!dndSheet || draft.attributes?.length"><legend>{{ dndSheet ? 'Atributos textuais da ficha básica' : 'Atributos' }}</legend><div v-for="(a, i) in draft.attributes" :key="i" class="character-pv"><input v-model="a.name" aria-label="Nome do atributo" required maxlength="60" /><input v-model="a.value" aria-label="Valor do atributo" required maxlength="200" /><button type="button" :aria-label="`Remover atributo ${i + 1}`" @click="draft.attributes?.splice(i, 1)">×</button></div><button type="button" @click="draft.attributes?.push({ name: '', value: '' })">Adicionar atributo</button></fieldset>
                <ResourceCounters v-if="!dndSheet" :resources="draft.resources ?? []" />
                <div class="character-form-actions"><button :disabled="busy">Salvar personagem</button><button v-if="canManage && draft.id" type="button" :disabled="busy" @click="remove(draft)">Remover personagem</button><button type="button" @click="draft = null">Fechar ficha</button></div>
            </template>
            <button v-if="!draft.can_edit" type="button" @click="draft = null">Fechar ficha</button>
        </form>
        </WorkspaceDialog>
        <hr />
        <header><strong>Combate · Rodada {{ combat.round }}</strong><span>{{ combat.active ? 'Em andamento' : 'Encerrado' }}</span></header>
        <ol class="combat-list"><li v-for="p in combat.participants" :key="p.id" :class="{ active: p.id === combat.active_id }"><strong v-if="p.id === combat.active_id">▶ </strong>{{ p.name }} · {{ p.initiative }}<template v-if="canManage"><input :value="p.initiative" type="number" :aria-label="`Iniciativa de ${p.name}`" @change="combatCommand('initiative', { participant_id: p.id, initiative: Number(($event.target as HTMLInputElement).value) })" /><button v-if="characters.some(c => c.id === p.character_id && c.sheet_rules)" :disabled="busy" @click="combatCommand('roll-initiative', { participant_id: p.id })">Rolar iniciativa de {{ p.name }}</button><button :disabled="busy" @click="combatCommand('remove', { participant_id: p.id })">Remover</button></template></li></ol>
        <div v-if="canManage" class="combat-actions">
            <select v-model="combatCharacter" aria-label="Personagem no combate"><option :value="null">Escolha personagem</option><option v-for="c in characters" :key="c.id" :value="c.id">{{ c.name }}</option></select>
            <input v-model.number="initiative" aria-label="Iniciativa" type="number" min="-1000000" max="1000000" />
            <button :disabled="busy || !combatCharacter" @click="combatCommand('add', { character_id: combatCharacter, initiative, ...(token?.character_id === combatCharacter ? { token_id: token.id } : {}) })">Adicionar ao combate</button>
            <button :disabled="busy" @click="combatCommand(combat.active ? 'end' : 'start')">{{ combat.active ? 'Encerrar combate' : 'Iniciar combate' }}</button>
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
.character-pv > * { min-width: 0; flex: 1; } button { padding: 3px 5px; border: 1px solid #555; background: #3b3b3b; margin: 2px; } button:disabled { opacity: .5; } fieldset { border: 1px solid #444; padding: 4px; margin: 4px 0; } .active { color: #f5bc62; } .combat-list input { display: inline-block; width: 48px; } .combat-actions { display: flex; flex-wrap: wrap; gap: 3px; } .combat-actions select { flex: 1; } .combat-actions input { width: 58px; } [role=alert] { color: #ffb8a3; }
</style>
