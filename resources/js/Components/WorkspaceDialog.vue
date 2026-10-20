<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from 'vue';
import { X } from '@lucide/vue';
const props = defineProps<{ open: boolean; title: string; wide?: boolean }>();
const emit = defineEmits<{ close: [] }>();
const dialog = ref<HTMLDialogElement>();
const sync = async () => {
    await nextTick();
    if (props.open && !dialog.value?.open) dialog.value?.showModal();
    else if (!props.open && dialog.value?.open) dialog.value.close();
};
watch(() => props.open, sync);
onMounted(sync);
</script>
<template>
    <dialog ref="dialog" class="workspace-dialog" :class="{'workspace-dialog-wide':wide}" :aria-label="title" @cancel.prevent="emit('close')" @click="event => { if (event.target === dialog) emit('close'); }">
        <header><h2>{{ title }}</h2><button type="button" :aria-label="`Fechar ${title}`" @click="emit('close')"><X :size="18" /></button></header>
        <div class="workspace-dialog-content"><slot /></div>
    </dialog>
</template>
