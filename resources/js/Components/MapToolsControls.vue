<script setup lang="ts">
import type { MapTool } from '@/composables/useMapTools';
import { Circle, Minus, MousePointer2, Pencil, Ruler, Settings2, Square, X } from '@lucide/vue';
defineProps<{ tool: MapTool; color: string; width: number; measurement: string; canManage: boolean; fogEnabled: boolean; busy: boolean; selected: number | null; canDelete: boolean; scale: number; unit: string; error: string }>();
defineEmits(['update:tool', 'update:color', 'update:width', 'update:scale', 'update:unit', 'fog', 'remove', 'scale', 'cancel']);
const tools: Array<[MapTool, string]> = [['select','Selecionar'], ['ruler','Régua'], ['line','Linha'], ['rectangle','Retângulo'], ['ellipse','Elipse'], ['freehand','Livre']];
const icons = { select: MousePointer2, ruler: Ruler, line: Minus, rectangle: Square, ellipse: Circle, freehand: Pencil };
</script>
<template>
    <section class="map-tools" aria-label="Ferramentas do mapa">
        <div class="map-tools-row" role="group" aria-label="Ferramenta ativa">
            <button v-for="[key,label] in tools" :key="key" type="button" :title="label" :aria-label="label" :aria-pressed="tool === key" :disabled="busy" @click="$emit('update:tool',key)"><component :is="icons[key as keyof typeof icons]" :size="21" /></button>
            <button type="button" title="Cancelar (Esc)" aria-label="Cancelar (Esc)" @click="$emit('cancel')"><X :size="20" /></button>
        </div>
        <details class="map-tool-settings"><summary title="Opções de desenho, escala e névoa"><Settings2 :size="19" /><span>Opções</span></summary><div class="map-tool-settings-panel">
        <div class="map-tools-row">
            <label>Cor <select :value="color" aria-label="Cor do desenho" @change="$emit('update:color',($event.target as HTMLSelectElement).value)"><option v-for="[c,label] in [['#eb3449','Vermelho'],['#ffffff','Branco'],['#ffd166','Amarelo'],['#55c1ff','Azul'],['#67d391','Verde'],['#b692ff','Violeta']]" :key="c" :value="c">{{ label }}</option></select></label>
            <label>Traço <select :value="width" aria-label="Espessura do desenho" @change="$emit('update:width',Number(($event.target as HTMLSelectElement).value))"><option v-for="w in [2,4,8,12]" :key="w" :value="w">{{ w }}</option></select></label>
            <button v-if="selected !== null" type="button" :disabled="!canDelete || busy" @click="$emit('remove')">Remover desenho</button>
        </div>
        <details v-if="canManage"><summary>Escala e névoa manual</summary>
            <p class="map-tools-privacy">A névoa oculta entidades na projeção dos jogadores. A imagem de fundo é carregada inteira por quem tem acesso ao mapa. Guarde detalhes secretos em tokens e camadas restritos ao mestre.</p>
            <form class="map-tools-row" @submit.prevent="$emit('scale')">
                <label>1 célula = <input :value="scale" aria-label="Escala da régua" type="number" min="0.001" max="1000000" step="0.001" required @input="$emit('update:scale',Number(($event.target as HTMLInputElement).value))" /></label>
                <label>Unidade <input :value="unit" aria-label="Unidade da régua" maxlength="20" required @input="$emit('update:unit',($event.target as HTMLInputElement).value)" /></label>
                <button :disabled="busy">Salvar escala</button>
            </form>
            <div class="map-tools-row">
                <button type="button" :disabled="busy" @click="$emit('fog',fogEnabled ? 'disable' : 'enable')">{{ fogEnabled ? 'Desativar névoa' : 'Ativar névoa' }}</button>
                <button v-for="[key,label] in [['reveal','Revelar região'],['cover','Ocultar região']]" :key="key" type="button" :aria-pressed="tool === key" :disabled="!fogEnabled || busy" @click="$emit('update:tool',key)">{{ label }}</button>
                <button type="button" :disabled="busy" @click="$emit('fog','reveal_all')">Revelar tudo</button>
                <button type="button" :disabled="busy" @click="$emit('fog','cover_all')">Ocultar tudo</button>
            </div>
            <small>Máscara de 64 unidades. Tokens: visibilidade pelo centro. Fundo completo e recursos públicos podem ser inspecionados.</small>
        </details>
        <p v-if="error" role="alert">{{ error }}</p>
        </div></details>
        <output data-testid="ruler-measurement" aria-live="polite">{{ measurement || (tool === 'ruler' ? 'Arraste entre dois pontos · distância euclidiana' : '') }}</output>
    </section>
</template>
<style scoped>
.map-tools { position: absolute; top: 36px; left: 9px; z-index: 4; width: 42px; padding: 3px; background: #303030; border: 1px solid #666; border-radius: 3px; font-size: 11px; }
.map-tools > .map-tools-row { flex-direction: column; gap: 2px; }
.map-tools > .map-tools-row button { width: 34px; height: 35px; display: grid; place-items: center; }
.map-tool-settings > summary { display: grid; place-items: center; min-height: 35px; list-style: none; }
.map-tool-settings > summary span { font-size: 7px; }
.map-tool-settings-panel { position: absolute; left: 45px; top: 0; width: min(290px, 55vw); max-height: 55vh; overflow: auto; padding: 10px; border: 1px solid #555; background: #292929; box-shadow: 0 5px 20px #0008; }
.map-tools > output:not(:empty) { position: absolute; left: 47px; top: 0; width: max-content; max-width: 45vw; padding: 6px 9px; border-radius: 3px; background: #222d; pointer-events: none; }
.map-tools-row { display: flex; flex-wrap: wrap; gap: 4px; align-items: center; margin: 3px 0; }
button, select, input { background: #333; color: #eee; border: 1px solid #555; padding: 3px 5px; border-radius: 3px; font: inherit; }
button[aria-pressed=true] { background: #9b2634; border-color: #eb3449; }
button:disabled { opacity: .4; } input { width: 70px; } output { color: #ffd166; } summary { cursor: pointer; } small { color: #bbb; }
</style>
