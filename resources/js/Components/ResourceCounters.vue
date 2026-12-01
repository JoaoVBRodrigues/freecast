<script setup lang="ts">
import type { Resource } from '@/characterSheet';
defineProps<{ resources: Resource[]; automaticRest?: boolean }>();
const resetPolicy = (resource: Resource) => {
    if (resource.reset === 'fixed') resource.reset_value ??= 0;
    else delete resource.reset_value;
};
</script>
<template>
    <section class="resource-counters" aria-label="Contadores do personagem">
        <article v-for="(resource, index) in resources" :key="index" class="sheet-frame" :style="{borderTopColor:resource.color || '#999'}">
            <header><h3>Contador {{ index + 1 }}</h3><button type="button" :aria-label="`Remover contador ${index + 1}`" @click="resources.splice(index,1)">Remover</button></header>
            <label>Nome do recurso<input v-model="resource.name" aria-label="Nome do recurso" maxlength="60" required /></label>
            <div class="sheet-field-grid">
                <label>Atual<input v-model.number="resource.current" aria-label="Recurso atual" type="number" min="0" :max="resource.max" /></label>
                <label>Máximo<input v-model.number="resource.max" aria-label="Recurso máximo" type="number" min="0" max="1000000" /></label>
                <label>Cor<input :value="resource.color || '#999999'" aria-label="Cor do contador" type="color" @input="resource.color = ($event.target as HTMLInputElement).value" /></label>
            </div>
            <div class="sheet-actions"><button type="button" :aria-label="`Diminuir contador ${index + 1}`" :disabled="resource.current <= 0" @click="resource.current--">− 1</button><meter :value="resource.current" :max="resource.max || 1" :aria-label="`Valor de ${resource.name || 'contador'}`" /><button type="button" :aria-label="`Aumentar contador ${index + 1}`" :disabled="resource.current >= resource.max" @click="resource.current++">+ 1</button></div>
            <label>Descrição<textarea v-model="resource.description" aria-label="Descrição do contador" maxlength="2000" /></label>
            <label>Rolagem (somente texto)<input v-model="resource.roll" aria-label="Rolagem do contador" maxlength="120" /></label>
            <div class="sheet-field-grid">
                <label>Descanso configurado<select v-model="resource.rest" aria-label="Descanso do contador"><option :value="undefined">Não configurado</option><option value="none">Nenhum</option><option value="short">Curto</option><option value="long">Longo</option></select></label>
                <label>Reposição configurada<select v-model="resource.reset" aria-label="Reposição do contador" @change="resetPolicy(resource)"><option :value="undefined">Não configurada</option><option value="none">Nenhuma</option><option value="full">Completa</option><option value="half_up">Metade para cima</option><option value="half_down">Metade para baixo</option><option value="fixed">Valor fixo</option></select></label>
                <label v-if="resource.reset === 'fixed'">Valor fixo<input v-model.number="resource.reset_value" aria-label="Reposição fixa do contador" type="number" min="0" max="1000000" required /></label>
            </div>
        </article>
        <button type="button" :disabled="resources.length >= 20" @click="resources.push({name:'',current:0,max:0})">Adicionar recurso</button>
        <p v-if="automaticRest" class="sheet-hint">Salve a ficha. Use Dados de vida, descansos e recursos para gastar e repor os contadores.</p>
        <p v-else class="sheet-hint">Salve a ficha para registrar as alterações dos contadores e suas configurações de descanso.</p>
    </section>
</template>
