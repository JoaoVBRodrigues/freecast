<script setup lang="ts">
import type { MapFolder } from '@/types/maps';
import { Folder } from '@lucide/vue';
withDefaults(defineProps<{ folders: MapFolder[]; parentId?: number | null; selected: number | null | 'all' }>(), { parentId: null });
const emit = defineEmits<{ select: [id: number] }>();
</script>
<template>
    <ul class="library-folders">
        <li v-for="folder in folders.filter(f => f.parent_id === parentId)" :key="folder.id">
            <details open>
                <summary><button type="button" :aria-pressed="selected === folder.id" @click.stop="emit('select', folder.id)"><Folder :size="16" />{{ folder.name }}<small v-if="folder.is_master_only">Mestre</small></button></summary>
                <LibraryFolders v-if="folders.some(f => f.parent_id === folder.id)" :folders="folders" :parent-id="folder.id" :selected="selected" @select="emit('select', $event)" />
            </details>
        </li>
    </ul>
</template>
