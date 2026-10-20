<script setup lang="ts">
export interface SheetField { key: string; label: string; type?: 'number' | 'textarea' | 'checkbox'; min?: number; max?: number; maxlength?: number }
// Fields are an explicit bounded schema; data is never interpreted as markup or code.
defineProps<{ model: Record<string, any>; fields: SheetField[]; prefix?: string }>();
</script>
<template>
    <div class="sheet-field-grid">
        <label v-for="field in fields" :key="field.key" :class="{'sheet-textarea':field.type === 'textarea','sheet-check':field.type === 'checkbox'}">
            <span>{{ field.label }}</span>
            <input v-if="field.type === 'number'" v-model.number="model[field.key]" type="number" :min="field.min ?? 0" :max="field.max ?? 1000000" step="1" :aria-label="prefix ? `${prefix}: ${field.label}` : field.label" />
            <textarea v-else-if="field.type === 'textarea'" v-model="model[field.key]" :maxlength="field.maxlength ?? 12000" :aria-label="prefix ? `${prefix}: ${field.label}` : field.label" rows="5" />
            <input v-else-if="field.type === 'checkbox'" v-model="model[field.key]" type="checkbox" :aria-label="prefix ? `${prefix}: ${field.label}` : field.label" />
            <input v-else v-model="model[field.key]" :maxlength="field.maxlength ?? 200" :aria-label="prefix ? `${prefix}: ${field.label}` : field.label" />
        </label>
    </div>
</template>
