<script lang="ts">
export type MacroStep =
    | { type: 'message'; text: string }
    | { type: 'roll'; expression: string }
    | { type: 'sheet-check'; kind: 'ability' | 'skill' | 'save'; key: string };

export interface MacroDefinition {
    version: 1;
    steps: MacroStep[];
}
</script>

<script setup lang="ts">
import { abilities, skills2024 } from '@/characterSheet';

const steps = defineModel<MacroStep[]>({ required: true });
const skillOptions = Object.entries(skills2024);
const limit = 20;

function changeType(index: number, event: Event): void {
    const type = (event.target as HTMLSelectElement).value;
    if (type === 'roll') {
        steps.value[index] = { type, expression: '1d20' };
    } else if (type === 'sheet-check') {
        steps.value[index] = { type, kind: 'ability', key: abilities[0][0] };
    } else {
        steps.value[index] = { type: 'message', text: '' };
    }
}

function move(index: number, next: number): void {
    const [step] = steps.value.splice(index, 1);
    steps.value.splice(next, 0, step);
}
</script>

<template>
    <fieldset class="macro-steps">
        <legend>Passos da macro</legend>
        <fieldset v-for="(step, index) in steps" :key="index" class="macro-step">
            <legend>Passo {{ index + 1 }}</legend>
            <label>Tipo de ação
                <select :value="step.type" @change="changeType(index, $event)">
                    <option value="message">Mensagem</option>
                    <option value="roll">Rolagem</option>
                    <option value="sheet-check">Teste de ficha</option>
                </select>
            </label>
            <label v-if="step.type === 'message'">Texto da mensagem
                <textarea v-model="step.text" maxlength="2000" rows="2" required></textarea>
            </label>
            <label v-else-if="step.type === 'roll'">Expressão de dados
                <input v-model="step.expression" maxlength="120" placeholder="1d20+2" required />
            </label>
            <template v-else>
                <label>Tipo de teste
                    <select v-model="step.kind" @change="step.key = step.kind === 'skill' ? skillOptions[0][0] : abilities[0][0]">
                        <option value="ability">Atributo</option>
                        <option value="skill">Perícia</option>
                        <option value="save">Salvaguarda</option>
                    </select>
                </label>
                <label>{{ step.kind === 'skill' ? 'Perícia' : 'Atributo' }}
                    <select v-model="step.key">
                        <option v-for="[key, label] in step.kind === 'skill' ? skillOptions : abilities" :key="key" :value="key">{{ label }}</option>
                    </select>
                </label>
            </template>
            <div class="macro-step-actions">
                <button type="button" class="macro-manage" :aria-label="`Subir passo ${index + 1}`" :disabled="index === 0" @click="move(index, index - 1)">Subir</button>
                <button type="button" class="macro-manage" :aria-label="`Descer passo ${index + 1}`" :disabled="index === steps.length - 1" @click="move(index, index + 1)">Descer</button>
                <button type="button" class="macro-manage" :aria-label="`Remover passo ${index + 1}`" :disabled="steps.length === 1" @click="steps.splice(index, 1)">Remover</button>
            </div>
        </fieldset>
        <button type="button" class="macro-manage" :disabled="steps.length >= limit" @click="steps.push({ type: 'message', text: '' })">Adicionar passo</button>
    </fieldset>
</template>

<style scoped>
.macro-steps, .macro-step {
    display: grid;
    min-width: 0;
    gap: 6px;
    padding: 6px;
    border: 1px solid #555;
    border-radius: 3px;
}

.macro-steps legend, .macro-step legend {
    padding: 0 4px;
}

.macro-step-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}

.macro-step-actions button:disabled,
.macro-steps > button:disabled {
    opacity: .45;
}
</style>
