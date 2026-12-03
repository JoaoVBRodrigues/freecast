<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { abilities, damageTypes, type DndSheet, type Resource } from '@/characterSheet';

const props = defineProps<{ sheet: DndSheet; resources: Resource[]; saved: boolean; busy: boolean }>();
const emit = defineEmits<{ command: [data: Record<string, unknown>] }>();
const diceCounts = ref<number[]>([]);
const resourceIndex = ref<number | null>(null);
const resourceCost = ref(1);
const spellIndex = ref<number | null>(null);
const slotLevel = ref<number | null>(null);
const config = computed(() => props.sheet.rules_2024);
const selectedSpell = computed(() => spellIndex.value === null ? undefined : props.sheet.spells[spellIndex.value]);
const effectSummary = computed(() => {
    const effect = selectedSpell.value?.effect;
    if (!effect) return '';
    const damageType = effect.damage_type && damageTypes[effect.damage_type]?.toLowerCase();
    const type = effect.type === 'heal' ? 'Cura' : damageType ? `Dano de ${damageType}` : 'Dano';
    const save = abilities.find(([key]) => key === effect.save_ability)?.[1];
    return [`${type} · ${effect.dice}`, save && `Resistência de ${save}`, effect.concentration && 'Concentração'].filter(Boolean).join(' · ');
});
const slots = computed(() => props.sheet.spell_slots.filter(slot =>
    selectedSpell.value && selectedSpell.value.level > 0 && slot.level >= selectedSpell.value.level && slot.spent < slot.total));
const currentResource = computed(() => resourceIndex.value === null ? 0 : props.resources[resourceIndex.value]?.current ?? 0);
const validDice = computed(() => (config.value?.hit_dice_pools ?? []).every((pool, index) => {
    const count = diceCounts.value[index] ?? 0;
    return Number.isInteger(count) && count >= 0 && count <= pool.total - pool.spent;
}));

watch(() => props.sheet, () => {
    diceCounts.value = [];
    resourceIndex.value = null;
    spellIndex.value = null;
    slotLevel.value = null;
});
watch(spellIndex, () => { slotLevel.value = null; });

function rest(action: 'short-rest' | 'long-rest') {
    const short = action === 'short-rest';
    if (!window.confirm(short ? 'Fazer descanso curto com os dados selecionados?' : 'Fazer descanso longo?')) return;
    const hit_die_indices = short ? (config.value?.hit_dice_pools ?? []).flatMap((_, index) =>
        Array.from({ length: diceCounts.value[index] ?? 0 }, () => index)) : [];
    emit('command', { action, hit_die_indices });
}
</script>

<template>
    <details v-if="config" @invalid.capture="($event.currentTarget as HTMLDetailsElement).open = true">
        <summary>Dados de vida, descansos e recursos</summary>
        <div v-for="(pool, index) in config.hit_dice_pools" :key="index" class="recovery-grid">
            <label>Classe do dado de vida <input v-model="pool.class_name" maxlength="80" required /></label>
            <label>Faces do dado de vida <select v-model.number="pool.sides"><option v-for="sides in [6, 8, 10, 12]" :key="sides" :value="sides">d{{ sides }}</option></select></label>
            <label>Total de dados de vida <input v-model.number="pool.total" type="number" min="1" max="20" required /></label>
            <label>Dados de vida gastos <input v-model.number="pool.spent" type="number" min="0" :max="pool.total" required /></label>
            <label v-if="saved">Dados a gastar no descanso <input :value="diceCounts[index] ?? 0" type="number" min="0" :max="pool.total - pool.spent" :disabled="busy" @input="diceCounts[index] = ($event.target as HTMLInputElement).valueAsNumber" /></label>
            <button type="button" @click="config.hit_dice_pools.splice(index, 1)">Remover dado de vida</button>
        </div>
        <div class="recovery-grid">
            <button type="button" :disabled="config.hit_dice_pools.length >= 20" @click="config.hit_dice_pools.push({ class_name: '', sides: 8, total: 1, spent: 0 })">Adicionar dado de vida</button>
            <label>Reposição de espaços de magia
                <select v-model="config.slot_recovery"><option value="long">Descanso longo</option><option value="short">Descanso curto ou longo</option><option value="manual">Manual</option></select>
            </label>
        </div>
        <template v-if="saved">
            <div class="recovery-grid">
                <button type="button" :disabled="busy || !validDice" @click="rest('short-rest')">Fazer descanso curto</button>
                <button type="button" :disabled="busy" @click="rest('long-rest')">Fazer descanso longo</button>
            </div>
            <div v-if="resources.length" class="recovery-grid">
                <label>Recurso para gastar <select v-model="resourceIndex" aria-label="Recurso para gastar" :disabled="busy"><option :value="null">Selecione</option><option v-for="(resource, index) in resources" :key="index" :value="index">{{ resource.name }} ({{ resource.current }}/{{ resource.max }})</option></select></label>
                <label>Custo do recurso <input v-model.number="resourceCost" type="number" min="1" :disabled="busy" /></label>
                <button type="button" :disabled="busy || !Number.isInteger(resourceCost) || resourceCost < 1 || resourceCost > currentResource" @click="emit('command', { action: 'spend-resource', resource_index: resourceIndex, resource_cost: resourceCost })">Gastar recurso</button>
            </div>
            <div v-if="sheet.spells.length" class="recovery-grid">
                <label>Magia para conjurar
                    <select v-model="spellIndex" aria-label="Magia para conjurar" :disabled="busy"><option :value="null">Selecione</option><option v-for="(spell, index) in sheet.spells" :key="index" :value="index" :disabled="spell.level > 0 && !spell.prepared">{{ spell.name }} · {{ spell.level ? `Nível ${spell.level}` : 'Truque' }}</option></select>
                </label>
                <label v-if="selectedSpell && selectedSpell.level > 0">Espaço para gastar
                    <select v-model="slotLevel" aria-label="Espaço para gastar" :disabled="busy"><option :value="null" disabled>Selecione</option><option v-for="slot in slots" :key="slot.level" :value="slot.level">Nível {{ slot.level }} · {{ slot.total - slot.spent }} disponível(is)</option></select>
                </label>
                <button type="button" :disabled="busy || !selectedSpell || (selectedSpell.level > 0 && slotLevel === null)" @click="emit('command', { action: 'cast-spell', spell_index: spellIndex, slot_level: slotLevel })">Conjurar magia salva</button>
                <button v-if="selectedSpell?.ritual && selectedSpell.level > 0 && selectedSpell.prepared" type="button" :disabled="busy" @click="emit('command', { action: 'cast-spell', spell_index: spellIndex, ritual: true })">Conjurar como ritual (+10 min)</button>
                <p v-if="effectSummary" class="spell-effect-summary">{{ effectSummary }}</p>
            </div>
        </template>
    </details>
</template>

<style scoped>
.recovery-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 145px), 1fr)); gap: 8px; margin-block: 10px; align-items: end; }
.spell-effect-summary { grid-column: 1 / -1; margin: 0; }
</style>
