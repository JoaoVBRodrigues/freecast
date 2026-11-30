<script setup lang="ts">
import { abilities, damageTypes, skills2024, type Dnd2024Config, type SheetRules } from '@/characterSheet';
import { ref } from 'vue';

defineProps<{ config: Dnd2024Config; calculated?: SheetRules; busy: boolean }>();
const emit = defineEmits<{ command: [data: Record<string, unknown>] }>();
const kind = ref('skill');
const key = ref('arcana');
const mode = ref('normal');
const manual = ref(0);
const health = ref('damage');
const amount = ref(1);
const damageType = ref('');
const signed = (value: number) => value >= 0 ? `+${value}` : String(value);
</script>

<template>
    <fieldset class="automatic-rules">
        <legend>D&D 2024 · Regras da ficha</legend>
        <div class="rule-fields">
            <label>Nível <input v-model.number="config.level" type="number" min="1" max="20" required /></label>
            <label>Categoria da armadura
                <select v-model="config.armor"><option value="none">Sem armadura</option><option value="light">Leve</option><option value="medium">Média</option><option value="heavy">Pesada</option></select>
            </label>
            <label v-if="config.armor !== 'none'">CA base da armadura <input v-model.number="config.base_ac" type="number" min="1" max="100" required /></label>
            <label><input v-model="config.shield" type="checkbox" /> Escudo equipado</label>
            <label>CA manual <input v-model.number="config.ac_override" type="number" min="0" max="100" placeholder="Automática" /></label>
            <label>Iniciativa manual <input v-model.number="config.initiative_override" type="number" min="-100" max="100" placeholder="Automática" /></label>
        </div>
        <details>
            <summary>Proficiências e especializações</summary>
            <div class="rule-fields">
                <label v-for="(label, skill) in skills2024" :key="skill">{{ label }}
                    <select :aria-label="label" :value="config.skills[skill] ?? 'none'" @change="config.skills[skill] = ($event.target as HTMLSelectElement).value as NonNullable<Dnd2024Config['skills'][typeof skill]>">
                        <option value="none">Sem proficiência</option><option value="proficient">Proficiente</option><option value="expertise">Especialização</option>
                    </select>
                </label>
            </div>
        </details>
        <details>
            <summary>Defesas contra tipos de dano</summary>
            <div class="rule-fields">
                <label v-for="(label, type) in damageTypes" :key="type">{{ label }}
                    <select :aria-label="`Defesa contra ${label}`" :value="config.damage_traits[type] ?? 'normal'" @change="config.damage_traits[type] = ($event.target as HTMLSelectElement).value as NonNullable<Dnd2024Config['damage_traits'][typeof type]>">
                        <option value="normal">Normal</option><option value="resistance">Resistência</option><option value="immunity">Imunidade</option><option value="vulnerability">Vulnerabilidade</option>
                    </select>
                </label>
            </div>
        </details>
        <template v-if="calculated">
            <p>Valores salvos · Proficiência {{ signed(calculated.proficiency) }} · CA {{ calculated.armor_class }} · Percepção passiva {{ calculated.passive_perception }} · Iniciativa {{ signed(calculated.initiative) }}<template v-if="calculated.spell_dc !== null"> · CD mágica {{ calculated.spell_dc }}</template></p>
            <div class="rule-fields">
                <label>Tipo de rolagem <select v-model="kind" @change="key = kind === 'skill' ? 'arcana' : 'strength'"><option value="skill">Perícia</option><option value="ability">Atributo</option><option value="save">Teste de resistência</option><option value="initiative">Iniciativa</option><option v-if="calculated.spell_attack !== null" value="spell-attack">Ataque mágico</option></select></label>
                <label v-if="kind === 'skill'">Perícia para rolar <select v-model="key"><option v-for="(label, skill) in skills2024" :key="skill" :value="skill">{{ label }} {{ signed(calculated.skills[skill]) }}</option></select></label>
                <label v-if="kind === 'ability' || kind === 'save'">Atributo para rolar <select v-model="key"><option v-for="[ability, label] in abilities" :key="ability" :value="ability">{{ label }} {{ signed((kind === 'save' ? calculated.saves : calculated.abilities)[ability]) }}</option></select></label>
                <label>Modo da rolagem <select v-model="mode"><option value="normal">Normal</option><option value="advantage">Vantagem</option><option value="disadvantage">Desvantagem</option></select></label>
                <label>Ajuste manual da rolagem <input v-model.number="manual" type="number" min="-100" max="100" /></label>
                <button type="button" :disabled="busy" @click="emit('command', { action: 'roll', check_kind: kind, check_key: key, roll_mode: mode, manual_adjustment: Number(manual) || 0 })">Rolar pela ficha</button>
            </div>
            <div class="rule-fields">
                <label>Ação de pontos de vida <select v-model="health"><option value="damage">Dano</option><option value="heal">Cura</option><option value="temporary-hp">PV temporários</option></select></label>
                <label>Quantidade de PV <input v-model.number="amount" type="number" min="1" max="1000000" /></label>
                <label v-if="health === 'damage'">Tipo de dano <select v-model="damageType"><option value="">Sem tipo</option><option v-for="(label, type) in damageTypes" :key="type" :value="type">{{ label }}</option></select></label>
                <button type="button" :disabled="busy || !Number.isInteger(amount) || amount < 1" @click="emit('command', { action: health, amount, damage_type: health === 'damage' && damageType ? damageType : null })">Aplicar alteração de PV</button>
            </div>
        </template>
    </fieldset>
</template>

<style scoped>
.automatic-rules .rule-fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 145px), 1fr)); gap: 8px; margin-block: 10px; align-items: end; }
.automatic-rules details { margin-block: 6px; }
</style>
