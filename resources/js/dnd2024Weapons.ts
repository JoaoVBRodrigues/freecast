export type Dnd2024WeaponUse = 'normal' | 'versatile' | 'thrown'
export type Dnd2024WeaponRollMode = 'normal' | 'advantage' | 'disadvantage'
export type Dnd2024WeaponCheck = 'weapon-attack' | 'weapon-damage' | 'weapon-critical' | 'weapon-extra'

export interface Dnd2024Weapon {
  name: string
  category: 'simple' | 'martial' | 'custom' | 'unarmed'
  attack_type: 'melee' | 'ranged'
  quantity: number
  equipped: boolean
  proficient: boolean
  finesse: boolean
  thrown: boolean
  ability: 'strength' | 'dexterity' | null
  damage_dice: string
  versatile_dice: string | null
  additional_dice: string | null
  damage_type: string
  attack_bonus: number
  damage_bonus: number
  attack_override: number | null
  damage_override: number | null
  range: string | null
  properties: string | null
  mastery: string | null
  notes: string | null
}

export interface Dnd2024WeaponCommand {
  action: 'roll'
  check_kind: Dnd2024WeaponCheck
  item_index: number
  weapon_use: Dnd2024WeaponUse
  roll_mode: Dnd2024WeaponRollMode
  manual_adjustment: number
}

export function emptyDnd2024Weapon(): Dnd2024Weapon {
  return {
    name: '',
    category: 'custom',
    attack_type: 'melee',
    quantity: 1,
    equipped: true,
    proficient: false,
    finesse: false,
    thrown: false,
    ability: null,
    damage_dice: '1d6',
    versatile_dice: null,
    additional_dice: null,
    damage_type: 'bludgeoning',
    attack_bonus: 0,
    damage_bonus: 0,
    attack_override: null,
    damage_override: null,
    range: null,
    properties: null,
    mastery: null,
    notes: null,
  }
}
