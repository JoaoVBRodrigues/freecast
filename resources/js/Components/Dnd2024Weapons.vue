<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { damageTypes } from '@/characterSheet'
import { emptyDnd2024Weapon } from '@/dnd2024Weapons'
import type {
  Dnd2024Weapon,
  Dnd2024WeaponCheck,
  Dnd2024WeaponCommand,
  Dnd2024WeaponRollMode,
  Dnd2024WeaponUse,
} from '@/dnd2024Weapons'

const props = defineProps<{ weapons: Dnd2024Weapon[]; saved: boolean; busy: boolean }>()
const emit = defineEmits<{ command: [Dnd2024WeaponCommand] }>()

const rollMode = ref<Dnd2024WeaponRollMode>('normal')
const adjustment = ref<number | string>(0)
const manualAdjustment = computed(() => Number(adjustment.value))
const adjustmentValid = computed(() => Number.isInteger(manualAdjustment.value) && Math.abs(manualAdjustment.value) <= 100)
const weaponUses = reactive(new WeakMap<Dnd2024Weapon, Dnd2024WeaponUse>())

function addWeapon() {
  props.weapons.push(emptyDnd2024Weapon())
}

function revealInvalidField(event: Event) {
  const section = event.currentTarget as HTMLDetailsElement
  section.open = true
}

function setCategory(weapon: Dnd2024Weapon, event: Event) {
  weapon.category = (event.target as HTMLSelectElement).value as Dnd2024Weapon['category']
  if (weapon.category === 'unarmed') {
    weapon.attack_type = 'melee'
    weapon.ability = 'strength'
    weapon.proficient = true
    weapon.finesse = false
    weapon.thrown = false
    weapon.damage_dice = '1'
    weapon.versatile_dice = null
    weapon.damage_type = 'bludgeoning'
  }
}

function setAttackType(weapon: Dnd2024Weapon, event: Event) {
  weapon.attack_type = (event.target as HTMLSelectElement).value as Dnd2024Weapon['attack_type']
  if (!weapon.finesse) weapon.ability = null
  if (weapon.attack_type === 'ranged') weapon.versatile_dice = null
}

function setFinesse(weapon: Dnd2024Weapon, event: Event) {
  weapon.finesse = (event.target as HTMLInputElement).checked
  if (!weapon.finesse) weapon.ability = null
}

function setOverride(weapon: Dnd2024Weapon, field: 'attack_override' | 'damage_override', event: Event) {
  const input = event.target as HTMLInputElement
  weapon[field] = input.value ? input.valueAsNumber : null
}

function useFor(weapon: Dnd2024Weapon): Dnd2024WeaponUse {
  const use = weaponUses.get(weapon)
  if (use === 'versatile' && weapon.versatile_dice) return use
  if (use === 'thrown' && weapon.thrown) return use
  return 'normal'
}

function setUse(weapon: Dnd2024Weapon, event: Event) {
  weaponUses.set(weapon, (event.target as HTMLSelectElement).value as Dnd2024WeaponUse)
}

function canRoll(weapon: Dnd2024Weapon) {
  return props.saved && !props.busy && weapon.equipped && weapon.quantity > 0
}

function roll(
  weapon: Dnd2024Weapon,
  itemIndex: number,
  check: Dnd2024WeaponCheck,
  mode: Dnd2024WeaponRollMode = 'normal',
  manual = 0,
) {
  if (!canRoll(weapon)) return

  emit('command', {
    action: 'roll',
    check_kind: check,
    item_index: itemIndex,
    weapon_use: useFor(weapon),
    roll_mode: mode,
    manual_adjustment: manual,
  })
}
</script>

<template>
  <details class="weapons" @invalid.capture="revealInvalidField">
    <summary>Armas e ataques</summary>
    <div class="weapon-controls">
      <button type="button" :disabled="busy || weapons.length >= 40" @click="addWeapon">Adicionar arma</button>
      <p v-if="weapons.length >= 40">Limite de 40 armas por ficha.</p>
      <p v-if="!saved && weapons.length">Salve a ficha para rolar.</p>
      <div v-if="saved && weapons.length" class="weapon-fields">
        <label>
          Modo do ataque personalizado
          <select v-model="rollMode" aria-label="Modo do ataque personalizado" :disabled="busy">
            <option value="normal">Normal</option>
            <option value="advantage">Vantagem</option>
            <option value="disadvantage">Desvantagem</option>
          </select>
        </label>
        <label>
          Ajuste manual do ataque personalizado
          <input v-model.number="adjustment" type="number" min="-100" max="100" aria-label="Ajuste manual do ataque personalizado" :disabled="busy" :aria-invalid="!adjustmentValid">
          <span v-if="!adjustmentValid">Use um número inteiro entre −100 e 100.</span>
        </label>
      </div>
    </div>

    <fieldset v-for="(weapon, index) in weapons" :key="index" class="weapon-entry" :disabled="busy">
      <legend>Arma {{ index + 1 }}</legend>
      <div class="weapon-fields">
        <label>
          Nome da arma
          <input v-model.trim="weapon.name" maxlength="80" required>
        </label>
        <label>
          Categoria da arma
          <select :value="weapon.category" aria-label="Categoria da arma" @change="setCategory(weapon, $event)">
            <option value="simple">Simples</option>
            <option value="martial">Marcial</option>
            <option value="custom">Personalizada</option>
            <option value="unarmed">Ataque desarmado</option>
          </select>
        </label>
        <label>
          Tipo de ataque
          <select :value="weapon.attack_type" aria-label="Tipo de ataque" :disabled="weapon.category === 'unarmed'" @change="setAttackType(weapon, $event)">
            <option value="melee">Corpo a corpo</option>
            <option value="ranged">À distância</option>
          </select>
        </label>
        <label>
          Quantidade
          <input v-model.number="weapon.quantity" type="number" min="0" max="999" required>
        </label>
        <label>
          Atributo do ataque e dano
          <select v-model="weapon.ability" aria-label="Atributo do ataque e dano" :disabled="weapon.category === 'unarmed'">
            <option :value="null">Automático</option>
            <option value="strength" :disabled="weapon.attack_type === 'ranged' && !weapon.finesse">Força</option>
            <option value="dexterity" :disabled="weapon.attack_type === 'melee' && !weapon.finesse">Destreza</option>
          </select>
        </label>
        <label>
          Dados de dano
          <input v-model.trim="weapon.damage_dice" maxlength="64" required :disabled="weapon.category === 'unarmed'">
        </label>
        <label>
          Tipo de dano da arma
          <select v-model="weapon.damage_type" aria-label="Tipo de dano da arma" :disabled="weapon.category === 'unarmed'">
            <option v-for="(label, value) in damageTypes" :key="value" :value="value">{{ label }}</option>
          </select>
        </label>
        <label>
          Dados de dano versátil
          <input v-model.trim="weapon.versatile_dice" maxlength="64" :disabled="weapon.category === 'unarmed' || weapon.attack_type === 'ranged'">
        </label>
        <label>
          Dados de dano adicional
          <input v-model.trim="weapon.additional_dice" maxlength="64">
        </label>
        <label>
          Bônus de ataque
          <input v-model.number="weapon.attack_bonus" type="number" min="-100" max="100" required>
        </label>
        <label>
          Bônus de dano
          <input v-model.number="weapon.damage_bonus" type="number" min="-100" max="100" required>
        </label>
        <label>
          Modificador de ataque fixo
          <input :value="weapon.attack_override ?? ''" type="number" min="-100" max="100" @input="setOverride(weapon, 'attack_override', $event)">
        </label>
        <label>
          Modificador de dano fixo
          <input :value="weapon.damage_override ?? ''" type="number" min="-100" max="100" @input="setOverride(weapon, 'damage_override', $event)">
        </label>
        <label>
          Alcance
          <input v-model.trim="weapon.range" maxlength="80">
        </label>
        <label>
          Propriedades
          <input v-model.trim="weapon.properties" maxlength="250">
        </label>
        <label>
          Maestria
          <input v-model.trim="weapon.mastery" maxlength="80">
        </label>
        <label class="weapon-notes">
          Notas da arma
          <textarea v-model.trim="weapon.notes" maxlength="500" rows="2" />
        </label>
      </div>

      <div class="weapon-options">
        <label><input v-model="weapon.equipped" type="checkbox"> Equipada</label>
        <label><input v-model="weapon.proficient" type="checkbox" :disabled="weapon.category === 'unarmed'"> Proficiente com a arma</label>
        <label><input :checked="weapon.finesse" type="checkbox" :disabled="weapon.category === 'unarmed'" @change="setFinesse(weapon, $event)"> Acuidade</label>
        <label><input v-model="weapon.thrown" type="checkbox" :disabled="weapon.category === 'unarmed'"> Arremesso</label>
      </div>

      <div v-if="saved" class="weapon-controls">
        <label v-if="weapon.versatile_dice || weapon.thrown">
          Uso da arma
          <select :value="useFor(weapon)" aria-label="Uso da arma" @change="setUse(weapon, $event)">
            <option value="normal">Normal</option>
            <option v-if="weapon.versatile_dice" value="versatile">Versátil</option>
            <option v-if="weapon.thrown" value="thrown">Arremessada</option>
          </select>
        </label>
        <div class="weapon-actions">
          <button type="button" :disabled="!canRoll(weapon)" @click="roll(weapon, index, 'weapon-attack')">Rolar ataque com arma</button>
          <button type="button" :disabled="!canRoll(weapon)" @click="roll(weapon, index, 'weapon-attack', 'advantage')">Rolar ataque com vantagem</button>
          <button type="button" :disabled="!canRoll(weapon)" @click="roll(weapon, index, 'weapon-attack', 'disadvantage')">Rolar ataque com desvantagem</button>
          <button type="button" :disabled="!canRoll(weapon) || !adjustmentValid" @click="roll(weapon, index, 'weapon-attack', rollMode, manualAdjustment)">Rolar ataque personalizado</button>
          <button type="button" :disabled="!canRoll(weapon)" @click="roll(weapon, index, 'weapon-damage')">Rolar dano da arma</button>
          <button type="button" :disabled="!canRoll(weapon)" @click="roll(weapon, index, 'weapon-critical')">Rolar dano crítico</button>
          <button v-if="weapon.additional_dice" type="button" :disabled="!canRoll(weapon)" @click="roll(weapon, index, 'weapon-extra')">Rolar dano adicional</button>
        </div>
      </div>
      <button type="button" :aria-label="`Remover arma ${index + 1}`" @click="weapons.splice(index, 1)">Remover arma</button>
    </fieldset>
  </details>
</template>

<style scoped>
.weapons,
.weapon-entry,
.weapon-controls {
  min-inline-size: 0;
}

summary {
  cursor: pointer;
  font-weight: 600;
}

.weapon-controls,
.weapon-entry {
  margin-block-start: .65rem;
}

.weapon-entry {
  display: grid;
  gap: .65rem;
  border: 1px solid rgb(148 163 184 / .35);
  border-radius: .4rem;
  padding: .65rem;
}

.weapon-fields {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 9rem), 1fr));
  gap: .5rem;
}

.weapon-fields label,
.weapon-controls > label {
  display: grid;
  gap: .25rem;
  min-inline-size: 0;
}

.weapon-fields input,
.weapon-fields textarea,
select {
  inline-size: 100%;
  min-inline-size: 0;
  padding: 3px;
  background: #222;
  color: #ddd;
  border: 1px solid #555;
}

.weapon-notes {
  grid-column: 1 / -1;
}

.weapon-options,
.weapon-actions {
  display: flex;
  flex-wrap: wrap;
  gap: .5rem .75rem;
  align-items: center;
}

.weapon-controls > :not(:first-child) {
  margin-block-start: .5rem;
}

button {
  justify-self: start;
  padding: 3px 5px;
  border: 1px solid #555;
  background: #3b3b3b;
}

button:disabled {
  opacity: .5;
}
</style>
