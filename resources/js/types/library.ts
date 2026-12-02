import type { MapFolder } from './maps';

export interface LibraryFolder extends MapFolder {
    private_scope: boolean;
    revision: number;
}

export interface LibraryDocumentSummary {
    id: number;
    folder_id: number | null;
    title: string;
    is_master_only: boolean;
    private_scope: boolean;
    revision: number;
    author_id: number;
    author_name: string | null;
    updated_at: string;
    shared: boolean;
    shared_with?: number[];
}

export interface LibraryDocument extends LibraryDocumentSummary {
    body: string;
}

export interface LibraryReference {
    id: number;
    kind: 'map' | 'character' | 'npc';
    folder_id: number | null;
    title: string;
    label: string | null;
    source_title: string;
    private_scope: boolean;
    is_master_only: boolean;
    restricted_source: boolean;
    sort_order: number;
    revision: number;
    author_name: string | null;
    open_url: string;
}

export interface LibraryProjection {
    folders: LibraryFolder[];
    documents: LibraryDocumentSummary[];
    references: LibraryReference[];
    can_manage: boolean;
    members?: Array<{ id: number; name: string }>;
}

export type LibraryDragItem = { kind: 'folder' | 'document' | 'reference'; id: number };
export type LibraryDrop = { item: LibraryDragItem; folderId: number | null };
const libraryDragType = 'application/x-freecast-library-entry';

export function startLibraryDrag(event: DragEvent, item: LibraryDragItem) {
    if (!event.dataTransfer) return;
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData(libraryDragType, JSON.stringify(item));
}

export function allowLibraryDrop(event: DragEvent) {
    if (!event.dataTransfer) return;
    const types = Array.from(event.dataTransfer.types);
    if (!types.includes(libraryDragType)) return;
    event.preventDefault();
    event.dataTransfer.dropEffect = 'move';
}

export function readLibraryDrop(event: DragEvent, folderId: number | null): LibraryDrop | undefined {
    const source = event.dataTransfer?.getData(libraryDragType);
    if (!source) return;
    event.preventDefault();
    event.stopPropagation();
    try {
        const item: LibraryDragItem = JSON.parse(source);
        if ((item.kind === 'document' || item.kind === 'folder' || item.kind === 'reference') && Number.isSafeInteger(item.id) && item.id > 0) {
            if (item.kind !== 'folder' || item.id !== folderId) return { item, folderId };
        }
    } catch {
        // Ignore drop payloads from outside the library.
    }
}

export function libraryFolderPath(folder: MapFolder, folders: Map<number, MapFolder>): string {
    const names = [folder.name];
    const visited = new Set([folder.id]);
    let parentId = folder.parent_id;
    while (parentId !== null && !visited.has(parentId)) {
        const parent = folders.get(parentId);
        if (!parent) break;
        visited.add(parentId);
        names.unshift(parent.name);
        parentId = parent.parent_id;
    }
    return names.join(' / ');
}
