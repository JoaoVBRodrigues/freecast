import type { Dnd2024Weapon } from '@/dnd2024Weapons';

export const abilities = [ ['strength','Força'], ['dexterity','Destreza'], ['constitution','Constituição'], ['intelligence','Inteligência'], ['wisdom','Sabedoria'], ['charisma','Carisma'] ] as const;
export type Ability = typeof abilities[number][0];
export interface Resource { name: string; current: number; max: number; color?: string | null; description?: string | null; roll?: string | null; rest?: string; reset?: string; reset_value?: number }
export interface SpellEffect {
    version: 1;
    type: 'damage' | 'heal';
    dice: string;
    damage_type?: keyof typeof damageTypes;
    concentration?: boolean;
    save_ability?: Ability;
}
export interface Spell { name: string; level: number; prepared: boolean; ritual?: boolean; casting_time: string; range: string; components: string; duration: string; attack: string; save: string; damage: string; description: string; effect?: SpellEffect }
export const emptySpell = (level = 0): Spell => ({ name:'',level,prepared:false,casting_time:'',range:'',components:'',duration:'',attack:'',save:'',damage:'',description:'' });
export const emptyEquipment = () => ({ name:'', weight:0, properties:'', range:'', attack:'', damage:'', type:'', ammunition:0, quantity:0 });
export const emptyDefense = () => ({ name:'', weight:0, type:'', active:false, armor_class:0, disadvantage:false, properties:'' });
export const dnd2024Template = 'dnd5e-2024';
export type SheetTemplate = 'dnd5' | typeof dnd2024Template;
export const skills2024 = {
    acrobatics: 'Acrobacia', 'animal-handling': 'Lidar com Animais', arcana: 'Arcanismo', athletics: 'Atletismo',
    deception: 'Enganação', history: 'História', insight: 'Intuição', intimidation: 'Intimidação',
    investigation: 'Investigação', medicine: 'Medicina', nature: 'Natureza', perception: 'Percepção',
    performance: 'Atuação', persuasion: 'Persuasão', religion: 'Religião', 'sleight-of-hand': 'Prestidigitação',
    stealth: 'Furtividade', survival: 'Sobrevivência',
} as const;
export const damageTypes = {
    acid: 'Ácido', bludgeoning: 'Contundente', cold: 'Frio', fire: 'Fogo', force: 'Força', lightning: 'Elétrico',
    necrotic: 'Necrótico', piercing: 'Perfurante', poison: 'Veneno', psychic: 'Psíquico',
    radiant: 'Radiante', slashing: 'Cortante', thunder: 'Trovejante',
} as const;
export interface HitDiePool { class_name: string; sides: number; total: number; spent: number }
export interface Dnd2024Config {
    level: number;
    skills: Partial<Record<keyof typeof skills2024, 'none' | 'proficient' | 'expertise'>>;
    armor: 'none' | 'light' | 'medium' | 'heavy';
    base_ac: number;
    shield: boolean;
    ac_override: number | null;
    initiative_override: number | null;
    damage_traits: Partial<Record<keyof typeof damageTypes, 'normal' | 'resistance' | 'immunity' | 'vulnerability'>>;
    weapons: Dnd2024Weapon[];
    hit_dice_pools: HitDiePool[];
    slot_recovery: 'short' | 'long' | 'manual';
}
export interface SheetRules {
    proficiency: number;
    abilities: Record<Ability, number>;
    saves: Record<Ability, number>;
    skills: Record<keyof typeof skills2024, number>;
    passive_perception: number;
    initiative: number;
    armor_class: number;
    spell_dc: number | null;
    spell_attack: number | null;
}
export function newDndSheet(template: SheetTemplate = 'dnd5') {
    const rules: Dnd2024Config | undefined = template === dnd2024Template
        ? { level: 1, skills: {}, armor: 'none', base_ac: 10, shield: false, ac_override: null, initiative_override: null, damage_traits: {}, weapons: [], hit_dice_pools: [], slot_recovery: 'long' }
        : undefined;
    return {
        template,
        ...(rules ? { rules_2024: rules } : {}),
        identity: { class_level:'', background:'', player_name:'', race:'', alignment:'', hit_dice:'', experience:0, proficiency:0, passive_perception:0, armor_class:0, speed:0, temp_hp:0, initiative:0, ability_bonus:0, save_bonus:0, death_successes:0, death_failures:0, inspiration:false },
        abilities: Object.fromEntries(abilities.map(([key]) => [key,10])) as Record<Ability,number>,
        saving_throws: Object.fromEntries(abilities.map(([key]) => [key,{modifier:0,proficient:false}])) as Record<Ability,{modifier:number;proficient:boolean}>,
        skills: [] as Array<{name:string;modifier:number;proficient:boolean}>,
        traits: {age:'',height:'',weight:'',eyes:'',skin:'',hair:'',appearance:'',personality:'',ideals:'',bonds:'',flaws:'',proficiencies:'',class_features:'',racial_traits:'',feats:'',allies:'',history:''},
        attack_options: {critical_range:20,critical_extra_dice:0,reroll_ones:false,reroll_twos:false},
        equipment: [] as ReturnType<typeof emptyEquipment>[], defenses: [] as ReturnType<typeof emptyDefense>[],
        inventory: {text:'',copper:0,silver:0,electrum:0,gold:0,platinum:0,load:0,capacity:0},
        spellcasting: {class:'',ability:'' as '' | Ability,dc:0,dc_bonus:0,attack_bonus:0,sp_ki:0,extra_attack:0},
        spell_slots: [] as Array<{level:number;total:number;spent:number}>, spells: [] as Spell[],
    };
}
export type DndSheet = ReturnType<typeof newDndSheet>;
