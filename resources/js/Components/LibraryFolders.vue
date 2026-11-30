<script setup lang="ts">
import type { MapFolder } from '@/types/maps';
import { allowLibraryDrop, readLibraryDrop, startLibraryDrag, type LibraryDrop } from '@/types/library';
import { Folder } from '@lucide/vue';
const props = withDefaults(defineProps<{ folders: MapFolder[]; parentId?: number | null; selected: number | null | 'all'; canMove?: boolean }>(), { parentId: null });
const emit = defineEmits<{ select: [id: number]; 'drop-item': [drop: LibraryDrop] }>();

function drop(event: DragEvent, folderId: number) {
    const payload = props.canMove ? readLibraryDrop(event, folderId) : undefined;
    if (payload) emit('drop-item', payload);
}
</script>
<template>
    <ul class="library-folders">
        <li v-for="folder in folders.filter(f => f.parent_id === parentId)" :key="folder.id">
            <details open>
                <summary><button type="button" :aria-pressed="selected === folder.id" :draggable="Boolean(canMove)"
                    @click.stop="emit('select', folder.id)"
                    @dragstart.stop="canMove && startLibraryDrag($event, { kind: 'folder', id: folder.id })"
                    @dragover="canMove && allowLibraryDrop($event)" @drop="drop($event, folder.id)"><Folder :size="16" />{{ folder.name }}<small v-if="folder.is_master_only">Mestre</small></button></summary>
                <LibraryFolders v-if="folders.some(f => f.parent_id === folder.id)" :folders="folders" :parent-id="folder.id" :selected="selected" :can-move="canMove" @select="emit('select', $event)" @drop-item="emit('drop-item', $event)" />
            </details>
        </li>
    </ul>
</template>
