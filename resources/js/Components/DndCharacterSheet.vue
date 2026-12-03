<script setup lang="ts">
import { ref, useId } from 'vue';
import { abilities, damageTypes, dnd2024Template, emptyDefense, emptyEquipment, emptySpell, type Ability, type DndSheet, type Resource, type Spell } from '@/characterSheet';
import SheetFields, { type SheetField } from '@/Components/SheetFields.vue';
import ResourceCounters from '@/Components/ResourceCounters.vue';
import WorkspaceDialog from '@/Components/WorkspaceDialog.vue';
const props = defineProps<{ sheet: DndSheet; character: { name:string; hp_current:number; hp_max:number; notes?:string; resources?:Resource[] } }>();
const tabs = ['Atributos','Características','Equipamentos','Magias','Contadores','Anotações','Outros'];
const active = ref(0);
const id = useId();
const tabRefs = ref<HTMLButtonElement[]>([]);
function navigateTabs(event: KeyboardEvent) {
    let target = active.value;
    if(event.key === 'ArrowRight') target = (target + 1) % tabs.length;
    else if(event.key === 'ArrowLeft') target = (target + tabs.length - 1) % tabs.length;
    else if(event.key === 'Home') target = 0;
    else if(event.key === 'End') target = tabs.length - 1;
    else return;
    event.preventDefault(); active.value = target; tabRefs.value[target]?.focus();
}
const text = (key:string,label:string,maxlength=200):SheetField => ({key,label,maxlength});
const number = (key:string,label:string,min=0,max=1000000):SheetField => ({key,label,type:'number',min,max});
const area = (key:string,label:string,maxlength=12000):SheetField => ({key,label,type:'textarea',maxlength});
const check = (key:string,label:string):SheetField => ({key,label,type:'checkbox'});
const identityFields = [text('class_level','Classe e nível'),text('background','Antecedentes'),text('player_name','Jogador'),text('race','Raça'),text('alignment','Tendência'),number('experience','Pontos de experiência')];
const equipmentFields = [text('name','Nome'),number('weight','Peso'),text('range','Alcance'),text('attack','Ataque'),text('damage','Dano'),text('type','Tipo'),number('ammunition','Munição'),number('quantity','Quantidade'),area('properties','Propriedades',2000)];
const defenseFields = [text('name','Nome'),number('weight','Peso'),text('type','Tipo'),number('armor_class','Classe de armadura'),check('active','Em uso'),check('disadvantage','Desvantagem'),area('properties','Propriedades',2000)];
const spellFields = [text('name','Nome da magia'),number('level','Nível da magia',0,9),check('prepared','Preparada'),text('casting_time','Tempo de formulação'),text('range','Alcance'),text('components','Componentes'),text('duration','Duração'),text('attack','Ataque'),text('save','Teste de resistência'),text('damage','Dano'),area('description','Descrição da magia',8000)];
const editingSpell = ref<Spell | null>(null);
function updateEffectType(event: Event) {
    const spell = editingSpell.value;
    if (!spell) return;
    const type = (event.target as HTMLSelectElement).value;
    if (type !== 'damage' && type !== 'heal') {
        delete spell.effect;
        return;
    }
    const previous = spell.effect;
    spell.effect = {
        version: 1,
        type,
        dice: previous?.dice ?? '1d6',
        concentration: previous?.concentration ?? false,
        ...(type === 'damage' ? { damage_type: previous?.damage_type ?? 'force', save_ability: previous?.save_ability } : {}),
    };
}

function updateEffectSave(event: Event) {
    const effect = editingSpell.value?.effect;
    if (!effect) return;
    const ability = (event.target as HTMLSelectElement).value as Ability | '';
    if (ability) effect.save_ability = ability;
    else delete effect.save_ability;
}

function addSpell(level:number) { if(props.sheet.spells.length >= 200) return; const spell = emptySpell(level); props.sheet.spells.push(spell); editingSpell.value = spell; }
function addSlot(level:number) { if(!props.sheet.spell_slots.some(slot => slot.level === level)) props.sheet.spell_slots.push({level,total:0,spent:0}); }
const modifier = (score:number) => { const value = Math.floor((score - 10)/2); return value >= 0 ? `+${value}` : String(value); };
</script>
<template>
    <section class="dnd-sheet" aria-label="Ficha D&D 5e">
        <nav role="tablist" aria-label="Abas da ficha" class="sheet-tabs" @keydown="navigateTabs">
            <button v-for="(tab,index) in tabs" :id="`${id}-tab-${index}`" :key="tab" :ref="element => { if(element) tabRefs[index] = element as HTMLButtonElement; }" type="button" role="tab" :aria-selected="active === index" :aria-controls="`${id}-panel-${index}`" :tabindex="active === index ? 0 : -1" @click="active = index">{{ tab }}</button>
        </nav>
        <div :id="`${id}-panel-${active}`" role="tabpanel" :aria-labelledby="`${id}-tab-${active}`" tabindex="0" class="sheet-tab-content">
            <template v-if="active === 0">
                <div class="sheet-identity">
                    <section class="sheet-frame sheet-name"><label>Nome do personagem<input v-model="character.name" maxlength="100" required /></label><span>{{ sheet.template === 'dnd5e-2024' ? 'D&D 2024 · SRD 5.2.1' : 'D&D 5e · registro manual' }}</span></section>
                    <section class="sheet-frame"><SheetFields :model="sheet.identity" :fields="identityFields" /></section>
                </div>
                <section class="sheet-frame"><SheetFields :model="sheet.identity" :fields="[number('proficiency','Bônus de proficiência'),number('ability_bonus','Bônus de habilidades',-1000000),number('save_bonus','Bônus de resistência',-1000000),check('inspiration','Inspiração'),number('passive_perception','Sabedoria passiva (percepção)')]" /></section>
                <div class="sheet-attributes-layout">
                    <div>
                        <div class="ability-grid">
                            <article v-for="[key,label] in abilities" :key="key" class="sheet-frame ability-card">
                                <label>{{ label }}<input v-model.number="sheet.abilities[key]" type="number" min="1" max="30" :aria-label="label" /></label>
                                <output :aria-label="`Modificador de referência de ${label}`">{{ modifier(sheet.abilities[key]) }}</output>
                                <label class="sheet-check"><input v-model="sheet.saving_throws[key].proficient" type="checkbox" :aria-label="`Proficiência em resistência de ${label}`" /> Resistência proficiente</label>
                                <label v-if="sheet.template === 'dnd5'">Teste de resistência<input v-model.number="sheet.saving_throws[key].modifier" :aria-label="`Resistência de ${label}`" type="number" min="-1000000" max="1000000" /></label>
                            </article>
                        </div>
                        <p class="sheet-hint">Modificador de referência = piso((atributo − 10) / 2). Exibição própria; não altera os bônus manuais de testes ou ataques.</p>
                        <section class="sheet-frame"><header><h3>Perícias</h3><button type="button" :disabled="sheet.skills.length >= 40" @click="sheet.skills.push({name:'',modifier:0,proficient:false})">Adicionar perícia</button></header>
                            <div v-for="(skill,index) in sheet.skills" :key="index" class="sheet-list-row"><SheetFields :model="skill" :prefix="`Perícia ${index + 1}`" :fields="[text('name','Nome'),number('modifier','Modificador',-1000000),check('proficient','Proficiente')]" /><button type="button" :aria-label="`Remover perícia ${index + 1}`" @click="sheet.skills.splice(index,1)">Remover</button></div>
                            <p v-if="!sheet.skills.length" class="sheet-hint">Nenhuma perícia registrada.</p>
                        </section>
                    </div>
                    <div class="sheet-combat-stats">
                        <section class="sheet-frame"><SheetFields :model="sheet.identity" :fields="[number('armor_class','Classe de armadura'),number('initiative','Iniciativa da ficha',-1000000),number('speed','Deslocamento')]" /></section>
                        <section class="sheet-frame sheet-hit-points"><h3>Pontos de vida</h3><div class="sheet-field-grid"><label>PV máximo<input v-model.number="character.hp_max" type="number" min="0" max="1000000" /></label><label>PV atual<input v-model.number="character.hp_current" type="number" min="0" :max="character.hp_max" /></label></div><SheetFields :model="sheet.identity" :fields="[number('temp_hp','PV temporário'),text('hit_dice','Dados de vida'),number('death_successes','Sucessos contra a morte',0,3),number('death_failures','Falhas contra a morte',0,3)]" /></section>
                    </div>
                </div>
            </template>
            <div v-else-if="active === 1" class="sheet-traits-layout">
                <section class="sheet-frame"><h3>Aparência</h3><SheetFields :model="sheet.traits" :fields="[text('age','Idade'),text('height','Altura'),text('weight','Peso'),text('eyes','Olhos'),text('skin','Pele'),text('hair','Cabelo'),area('appearance','Descrição da aparência')]" /></section>
                <section class="sheet-frame"><h3>Características pessoais</h3><SheetFields :model="sheet.traits" :fields="[area('personality','Traços de personalidade'),area('ideals','Ideais'),area('bonds','Vínculos'),area('flaws','Defeitos')]" /></section>
                <section class="sheet-frame"><h3>Talentos e história</h3><SheetFields :model="sheet.traits" :fields="[area('proficiencies','Outras proficiências e idiomas'),area('class_features','Características de classe'),area('racial_traits','Traços raciais'),area('feats','Talentos'),area('allies','Aliados e organizações'),area('history','História do personagem')]" /></section>
            </div>
            <template v-else-if="active === 2">
                <section class="sheet-frame"><SheetFields :model="sheet.attack_options" :fields="[number('critical_range','Margem de crítico',2,20),number('critical_extra_dice','Dados adicionais de crítico',0,100),check('reroll_ones','Rerrolar resultados 1'),check('reroll_twos','Rerrolar resultados 2')]" /><p class="sheet-hint">Configurações registradas; ataques, dano e rerrolagens não são executados automaticamente.</p></section>
                <section class="sheet-frame"><header><h3>Equipamentos e ataques</h3><button type="button" :disabled="sheet.equipment.length >= 100" @click="sheet.equipment.push(emptyEquipment())">Adicionar equipamento</button></header>
                    <details v-for="(item,index) in sheet.equipment" :key="index" open class="sheet-item"><summary>{{ item.name || `Equipamento ${index + 1}` }}</summary><SheetFields :model="item" :fields="equipmentFields" :prefix="`Equipamento ${index + 1}`" /><button type="button" @click="sheet.equipment.splice(index,1)">Remover equipamento {{ index + 1 }}</button></details><p v-if="!sheet.equipment.length" class="sheet-hint">Nenhum equipamento registrado.</p>
                </section>
                <section class="sheet-frame"><header><h3>Defesa</h3><button type="button" :disabled="sheet.defenses.length >= 40" @click="sheet.defenses.push(emptyDefense())">Adicionar defesa</button></header><details v-for="(item,index) in sheet.defenses" :key="index" open class="sheet-item"><summary>{{ item.name || `Defesa ${index + 1}` }}</summary><SheetFields :model="item" :fields="defenseFields" :prefix="`Defesa ${index + 1}`" /><button type="button" @click="sheet.defenses.splice(index,1)">Remover defesa {{ index + 1 }}</button></details></section>
                <section class="sheet-frame"><h3>Inventário e moedas</h3><SheetFields :model="sheet.inventory" :fields="[number('copper','Peças de cobre'),number('silver','Peças de prata'),number('electrum','Peças de electro'),number('gold','Peças de ouro'),number('platinum','Peças de platina'),number('load','Carga'),number('capacity','Capacidade'),area('text','Inventário')]" /></section>
            </template>
            <template v-else-if="active === 3">
                <section class="sheet-frame"><h3>Conjuração</h3><SheetFields :model="sheet.spellcasting" :fields="[text('class','Classe conjuradora'),number('dc','CD para evitar magia'),number('dc_bonus','Bônus de CD',-1000000),number('attack_bonus','Bônus de ataque mágico',-1000000),number('sp_ki','Pontos de feitiçaria / Ki'),number('extra_attack','Ataques adicionais')]" /><label>Habilidade de conjuração<select v-model="sheet.spellcasting.ability" aria-label="Habilidade de conjuração"><option value="">Não definida</option><option v-for="[key,label] in abilities" :key="key" :value="key">{{ label }}</option></select></label></section>
                <div class="sheet-spell-levels"><section v-for="level in [0,1,2,3,4,5,6,7,8,9]" :key="level" class="sheet-frame"><header><h3>{{ level ? `Nível ${level}` : 'Preces e truques' }}</h3><button type="button" :disabled="sheet.spells.length >= 200" @click="addSpell(level)">Nova magia {{ level }}</button></header>
                    <template v-if="level"><div v-for="slot in sheet.spell_slots.filter(slot => slot.level === level)" :key="slot.level" class="sheet-field-grid"><label>Total<input v-model.number="slot.total" :aria-label="`Espaços totais nível ${level}`" type="number" min="0" max="1000000" /></label><label>Gasto<input v-model.number="slot.spent" :aria-label="`Espaços gastos nível ${level}`" type="number" min="0" :max="slot.total" /></label><button type="button" @click="sheet.spell_slots.splice(sheet.spell_slots.indexOf(slot),1)">Remover espaços nível {{ level }}</button></div><button v-if="!sheet.spell_slots.some(slot => slot.level === level)" type="button" @click="addSlot(level)">Configurar espaços nível {{ level }}</button></template>
                    <div v-for="spell in sheet.spells.filter(spell => spell.level === level)" :key="sheet.spells.indexOf(spell)" class="sheet-spell-row"><label class="sheet-check"><input v-model="spell.prepared" type="checkbox" :aria-label="`Preparar ${spell.name || 'magia'}`" /></label><button type="button" :aria-label="`Informações da magia ${spell.name || 'sem nome'}`" @click="editingSpell = spell">{{ spell.name || 'Magia sem nome' }}</button><button type="button" :aria-label="`Remover magia ${spell.name || 'sem nome'}`" @click="sheet.spells.splice(sheet.spells.indexOf(spell),1)">Remover</button></div>
                </section></div>
            </template>
            <ResourceCounters v-else-if="active === 4" :resources="character.resources ?? []" :automatic-rest="sheet.template === 'dnd5e-2024'" />
            <label v-else-if="active === 5" class="sheet-notes">Anotações privadas<textarea v-model="character.notes" aria-label="Anotações privadas" maxlength="20000" rows="16" /></label>
            <section v-else class="sheet-frame"><h3>Outros</h3><p>Importação e exportação XML ainda não estão disponíveis.</p><p>As abas preservam os dados ao navegar. Use Salvar personagem para persistir. Nome, PV, anotações e contadores são compartilhados com o registro deste personagem na mesa.</p></section>
        </div>
        <WorkspaceDialog :open="Boolean(editingSpell)" title="Informações da magia" @close="editingSpell = null">
            <div v-if="editingSpell" class="spell-information">
                <SheetFields :model="editingSpell" :fields="spellFields" />
                <label v-if="sheet.template === dnd2024Template && editingSpell.level > 0" class="sheet-check"><input v-model="editingSpell.ritual" type="checkbox" /> Pode ser conjurada como ritual</label>
                <fieldset v-if="sheet.template === dnd2024Template" class="spell-effect">
                    <legend>Efeito da magia</legend>
                    <div class="sheet-field-grid">
                        <label>Tipo de efeito
                            <select :value="editingSpell.effect?.type ?? ''" aria-label="Tipo de efeito" @change="updateEffectType">
                                <option value="">Sem efeito</option>
                                <option value="damage">Dano</option>
                                <option value="heal">Cura</option>
                            </select>
                        </label>
                        <template v-if="editingSpell.effect">
                            <label>Dados do efeito
                                <input v-model.trim="editingSpell.effect.dice" maxlength="120" placeholder="Ex. 2d6+3" required />
                            </label>
                            <template v-if="editingSpell.effect.type === 'damage'">
                                <label>Tipo de dano do efeito
                                    <select v-model="editingSpell.effect.damage_type" aria-label="Tipo de dano do efeito">
                                        <option v-for="(label, key) in damageTypes" :key="key" :value="key">{{ label }}</option>
                                    </select>
                                </label>
                                <label>Resistência do alvo
                                    <select :value="editingSpell.effect.save_ability ?? ''" aria-label="Resistência do alvo" @change="updateEffectSave">
                                        <option value="">Sem teste</option>
                                        <option v-for="[key, label] in abilities" :key="key" :value="key">{{ label }}</option>
                                    </select>
                                </label>
                            </template>
                            <label class="sheet-check"><input v-model="editingSpell.effect.concentration" type="checkbox" /> Exige concentração</label>
                        </template>
                    </div>
                </fieldset>
                <button type="button" @click="editingSpell = null">Concluir edição da magia</button>
                <p class="sheet-hint">Salve a ficha para persistir a magia. Em D&D 2024, use Conjurar magia salva para consumir o espaço.</p>
            </div>
        </WorkspaceDialog>
    </section>
</template>

<style scoped>
.spell-effect { margin-block: 12px; padding: 8px; border: 1px solid #707070; border-radius: 3px; }
.spell-effect legend { padding-inline: 4px; }
</style>
