<script setup lang="ts">
import { abilities, damageTypes, skills2024, type Dnd2024Config, type SheetRules } from '@/characterSheet';
import { ref } from 'vue';

const props = defineProps<{
    config: Dnd2024Config;
    calculated?: SheetRules;
    busy: boolean;
    canManage: boolean;
    conditions?: Array<{id:number; key:string; name:string; intensity:number; visibility:string}>;
    concentration?: {id:number; source_name:string; spell_name?:string|null; status:string; visibility:string; pending_dc?:number|null; pending_count?:number}|null;
}>();
const emit = defineEmits<{ command: [data: Record<string, unknown>] }>();
const kind = ref('skill');
const key = ref('arcana');
const mode = ref('normal');
const manual = ref(0);
const health = ref('damage');
const amount = ref(1);
const damageType = ref('');
const extraDamage = ref<Array<{ amount: number; type: string }>>([]);
const conditionKey = ref('grappled');
const customName = ref('');
const conditionIntensity = ref(1);
const conditionDuration = ref<number | null>(null);
const conditionVisibility = ref<'public'|'masters'>('public');
const concentrationSource = ref('');
const concentrationSpell = ref('');
const concentrationVisibility = ref<'public'|'masters'>('public');
const concentrationDc = ref(10);
const validAmount = (value: number) => Number.isInteger(value) && value >= 1 && value <= 1000000;
function applyHealth() {
    if (health.value === 'damage' && extraDamage.value.length) {
        emit('command', { action: 'damage', damage_parts: [
            { amount: amount.value, type: damageType.value || null },
            ...extraDamage.value.map(part => ({ amount: part.amount, type: part.type || null })),
        ] });
        return;
    }
    emit('command', { action: health.value, amount: amount.value, damage_type: health.value === 'damage' && damageType.value ? damageType.value : null });
}
const signed = (value: number) => value >= 0 ? `+${value}` : String(value);
const nativeConditions = [
    ['grappled','Agarrado'], ['frightened','Amedrontado'], ['stunned','Atordoado'], ['prone','Caído'],
    ['blinded','Cego'], ['charmed','Enfeitiçado'], ['poisoned','Envenenado'], ['exhaustion','Exaustão'],
    ['incapacitated','Incapacitado'], ['unconscious','Inconsciente'], ['invisible','Invisível'],
    ['paralyzed','Paralisado'], ['petrified','Petrificado'], ['restrained','Restringido'], ['deafened','Surdo'],
];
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
                <button type="button" :disabled="busy || !validAmount(amount) || (health === 'damage' && extraDamage.some(part => !validAmount(part.amount)))" @click="applyHealth">Aplicar alteração de PV</button>
            </div>
            <template v-if="health === 'damage'">
                <div v-for="(part, index) in extraDamage" :key="index" class="rule-fields">
                    <label>Dano adicional {{ index + 1 }} <input v-model.number="part.amount" type="number" min="1" max="1000000" /></label>
                    <label>Tipo do dano adicional {{ index + 1 }} <select v-model="part.type"><option value="">Sem tipo</option><option v-for="(label, type) in damageTypes" :key="type" :value="type">{{ label }}</option></select></label>
                    <button type="button" @click="extraDamage.splice(index, 1)">Remover dano adicional {{ index + 1 }}</button>
                </div>
                <button type="button" :disabled="extraDamage.length >= 9" @click="extraDamage.push({ amount: 1, type: '' })">Adicionar parte de dano</button>
            </template>
            <details>
                <summary>Condições e concentração</summary>
                <div class="rule-fields">
                    <label>Condição <select v-model="conditionKey"><option v-for="[key,label] in nativeConditions" :key="key" :value="key">{{ label }}</option><option value="custom">Personalizada</option></select></label>
                    <label v-if="conditionKey === 'custom'">Nome personalizado <input v-model="customName" maxlength="100" /></label>
                    <label>Intensidade <input v-model.number="conditionIntensity" type="number" min="1" max="10" /></label>
                    <label>Duração em rodadas <input v-model.number="conditionDuration" type="number" min="1" max="1000" :placeholder="conditionDuration === null ? 'Sem expiração' : ''" /></label>
                    <label v-if="props.canManage">Visibilidade <select v-model="conditionVisibility"><option value="public">Mesa</option><option value="masters">Somente mestre</option></select></label>
                    <button type="button" :disabled="busy || (conditionKey === 'custom' && !customName.trim())" @click="emit('command', { action: 'apply-condition', condition_key: conditionKey, custom_name: customName, intensity: conditionIntensity, duration_rounds: conditionDuration, visibility: conditionVisibility })">Aplicar condição</button>
                </div>
                <div v-if="props.conditions?.length" class="condition-list">
                    <article v-for="condition in props.conditions" :key="condition.id">
                        <strong>{{ condition.name }}</strong>
                        <span> · intensidade {{ condition.intensity }} · {{ condition.visibility === 'masters' ? 'mestre' : 'mesa' }}</span>
                        <button type="button" :disabled="busy" @click="emit('command', { action: 'remove-condition', condition_id: condition.id })">Remover</button>
                    </article>
                </div>
                <div class="rule-fields">
                    <label>Fonte da concentração <input v-model="concentrationSource" maxlength="100" placeholder="Nome da magia ou efeito" /></label>
                    <label>Magia <input v-model="concentrationSpell" maxlength="100" /></label>
                    <label v-if="props.canManage">Visibilidade <select v-model="concentrationVisibility"><option value="public">Mesa</option><option value="masters">Somente mestre</option></select></label>
                    <button type="button" :disabled="busy || !concentrationSource.trim()" @click="emit('command', { action: 'start-concentration', source_name: concentrationSource, spell_name: concentrationSpell || null, visibility: concentrationVisibility })">Ativar concentração</button>
                    <button v-if="props.concentration?.status === 'active'" type="button" :disabled="busy" @click="emit('command', { action: 'end-concentration' })">Encerrar concentração</button>
                </div>
                <p v-if="props.concentration?.status === 'active'">Concentrando em <strong>{{ props.concentration.source_name }}</strong><span v-if="props.concentration.spell_name"> ({{ props.concentration.spell_name }})</span>.</p>
                <div v-if="props.concentration?.status === 'active'" class="rule-fields">
                    <p v-if="props.concentration.pending_dc" role="status">Testes pendentes: {{ props.concentration.pending_count ?? 1 }}. Próximo teste de concentração com CD {{ props.concentration.pending_dc }}.</p>
                    <label v-else>CD do teste de concentração <input v-model.number="concentrationDc" type="number" min="1" max="100" /></label>
                    <button type="button" :disabled="busy" @click="emit('command', { action: 'concentration-save', concentration_dc: props.concentration.pending_dc ?? concentrationDc })">Solicitar teste de concentração</button>
                    <template v-if="props.canManage">
                        <button type="button" :disabled="busy" @click="emit('command', { action: 'concentration-intervene', intervention: 'maintain' })">Mestre mantém</button>
                        <button type="button" :disabled="busy" @click="emit('command', { action: 'concentration-intervene', intervention: 'end' })">Mestre encerra</button>
                    </template>
                </div>
            </details>
        </template>
    </fieldset>
</template>

<style scoped>
.automatic-rules .rule-fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 145px), 1fr)); gap: 8px; margin-block: 10px; align-items: end; }
.automatic-rules details { margin-block: 6px; }
</style>
