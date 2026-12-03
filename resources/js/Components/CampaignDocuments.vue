<script setup lang="ts">
import LibraryDocumentContent from '@/Components/LibraryDocumentContent.vue';
import WorkspaceDialog from '@/Components/WorkspaceDialog.vue';
import { libraryFolderPath, startLibraryDrag, type LibraryDocument, type LibraryDrop, type LibraryFolder, type LibraryProjection, type LibraryReference } from '@/types/library';
import type { MapAsset } from '@/types/maps';
import { echo, useEchoPresence } from '@laravel/echo-vue';
import axios from 'axios';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{ roomId: number; folder: number | null | 'all'; assets: MapAsset[] }>();
const base = `/mesas/${props.roomId}/biblioteca`;
const records = ref<LibraryProjection>();
const search = ref('');
const currentId = ref<number>();
const current = ref<LibraryDocument>();
interface DocumentDraft { title: string; body: string; folder_id: number | null; private_scope: boolean; revision?: number }
const draft = ref<DocumentDraft>();
const draftBase = ref<DocumentDraft>();
const previewOpen = ref(false);
const previewId = `document-preview-${props.roomId}`;
const recipients = ref<number[]>();
const folderDraft = ref<LibraryFolder>();
const error = ref('');
const status = ref('');
const loading = ref(true);
const busy = ref(false);
const draftChanged = computed(() => {
    const original = draftBase.value;
    const next = draft.value;
    return Boolean(original && next && (original.title !== next.title || original.body !== next.body
        || original.folder_id !== next.folder_id || original.private_scope !== next.private_scope));
});
type SourceKind = 'map' | 'character';
interface ReferenceSources { maps: Array<{ id: number; title: string }>; characters: Array<{ id: number; name: string; is_npc: boolean }> }
interface ReferenceDraft { id?: number; revision?: number; kind: SourceKind; target_id: number | null; label: string | null; folder_id: number | null; private_scope: boolean; sort_order: number }
interface LibraryCharacterPreview {
    id: number;
    name: string;
    portrait_url: string | null;
    hp_current: number;
    hp_max: number;
    can_edit: boolean;
    notes?: string;
    attributes?: Array<{ name: string; value: string }>;
    resources?: Array<{ name: string; current: number; max: number }>;
    conditions?: Array<{ id: number; name: string }>;
    sheet_data?: { template?: string; abilities?: Record<string, number>; spells?: Array<{ name: string; level: number }> };
}
const referenceLabels = { map: 'Mapa', character: 'Ficha', npc: 'NPC' };
const abilityLabels: Record<string, string> = { strength: 'Força', dexterity: 'Destreza', constitution: 'Constituição', intelligence: 'Inteligência', wisdom: 'Sabedoria', charisma: 'Carisma' };
const referenceType = ref<'all' | LibraryReference['kind']>('all');
const referenceDraft = ref<ReferenceDraft>();
const referenceSources = ref<ReferenceSources>();
const loadingSources = ref(false);
const referenceId = ref<number>();
const referencePreview = ref<LibraryCharacterPreview>();
let projectionRequest = 0;
let documentRequest = 0;
let referenceRequest = 0;
let sourcesRequest = 0;
let timer: ReturnType<typeof setTimeout> | undefined;

const folderMap = computed(() => new Map(records.value?.folders.map(folder => [folder.id, folder])));
const selected = computed(() => typeof props.folder === 'number' ? folderMap.value.get(props.folder) : undefined);
const documents = computed(() => (records.value?.documents ?? []).filter(document =>
    props.folder === 'all' || document.folder_id === props.folder,
));
const references = computed(() => (records.value?.references ?? []).filter(reference =>
    (props.folder === 'all' || reference.folder_id === props.folder)
        && (referenceType.value === 'all' || reference.kind === referenceType.value),
));
const availableSources = computed(() => referenceDraft.value?.kind === 'map'
    ? (referenceSources.value?.maps ?? []).map(map => ({ id: map.id, title: map.title }))
    : (referenceSources.value?.characters ?? []).map(character => ({ id: character.id, title: character.name + (character.is_npc ? ' · NPC' : '') })),
);

async function refresh() {
    const generation = ++projectionRequest;
    try {
        const { data } = await axios.get<LibraryProjection>(`${base}/projecao`, { params: { q: search.value || undefined } });
        if (generation === projectionRequest) records.value = data;
        return data;
    } catch {
        if (generation === projectionRequest) records.value = undefined;
        error.value = 'Não foi possível consultar a biblioteca.';
    } finally {
        if (generation === projectionRequest) loading.value = false;
    }
}

async function openDocument(id: number) {
    const generation = ++documentRequest;
    currentId.value = id;
    current.value = undefined;
    try {
        const { data } = await axios.get<LibraryDocument>(`${base}/documentos/${id}`);
        if (generation === documentRequest) current.value = data;
    } catch {
        if (generation !== documentRequest) return;
        closeDocument();
        error.value = 'O documento está indisponível para sua conta.';
    }
}

function closeDocument() {
    documentRequest++;
    currentId.value = undefined;
    current.value = undefined;
    draft.value = undefined;
    draftBase.value = undefined;
    previewOpen.value = false;
    recipients.value = undefined;
}

function invalidate() {
    // Revoked content is removed before making a fresh authorized request.
    if (currentId.value !== undefined && !records.value?.can_manage) void openDocument(currentId.value);
    if (referenceId.value !== undefined) void openReference(referenceId.value);
    void refresh();
}

const subscription = useEchoPresence<{ type: string; roomId: number }>(`rooms.${props.roomId}`, '.room.state.changed', event => {
    if (event.roomId !== props.roomId) return;
    if (event.type === 'library.changed') invalidate();
    else if (event.type === 'characters.changed' || event.type.startsWith('map.')) {
        if (referenceId.value !== undefined) void openReference(referenceId.value);
        // Character visibility can change when an assigned token enters fog.
        void refresh();
    }
});
subscription.channel().here(invalidate);
const stopConnection = echo().connector.onConnectionChange(state => {
    if (state === 'connected') invalidate();
});
onMounted(() => {
    void refresh();
    const id = new URLSearchParams(window.location.search).get('documento');
    if (id && /^[1-9]\d*$/.test(id) && Number.isSafeInteger(Number(id))) void openDocument(Number(id));
    const reference = new URLSearchParams(window.location.search).get('referencia');
    if (reference && /^[1-9]\d*$/.test(reference) && Number.isSafeInteger(Number(reference))) void openReference(Number(reference));
});
onBeforeUnmount(() => { stopConnection(); clearTimeout(timer); projectionRequest++; documentRequest++; referenceRequest++; sourcesRequest++; });
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(refresh, 180);
});
watch(() => props.folder, folder => {
    if (typeof folder === 'number' && !folderMap.value.has(folder)) void refresh();
});

async function command<T = { document_id: number }>(method: 'post' | 'patch' | 'put' | 'delete', url: string, data: object) {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    status.value = '';
    try {
        const response = await axios.request<T>({
            method, url, data: { ...data, idempotency_key: crypto.randomUUID() },
            headers: { Accept: 'application/json' },
        });
        await refresh();
        return response.data;
    } catch (failure) {
        const response = axios.isAxiosError(failure) ? failure.response : undefined;
        error.value = response?.data.message ?? 'Não foi possível salvar a alteração.';
    } finally {
        busy.value = false;
    }
}

function newDocument() {
    closeDocument();
    beginDraft({ title: '', body: '', folder_id: selected.value?.id ?? null, private_scope: false });
}

function beginDraft(document: DocumentDraft) {
    draft.value = document;
    draftBase.value = { ...document };
    previewOpen.value = false;
    error.value = '';
    status.value = '';
}

async function saveDocument() {
    if (!draft.value) return;
    const id = currentId.value;
    const result = await command(id ? 'patch' : 'post', `${base}/documentos${id ? '/' + id : ''}`, draft.value);
    if (!result) return;
    draft.value = undefined;
    draftBase.value = undefined;
    previewOpen.value = false;
    status.value = 'Documento salvo.';
    await openDocument(result.document_id);
}

async function saveShares() {
    if (!current.value || !recipients.value) return;
    const { id, revision } = current.value;
    const result = await command('put', `${base}/documentos/${id}/compartilhamento`, { revision, user_ids: recipients.value });
    if (!result) return;
    recipients.value = undefined;
    status.value = 'Compartilhamento atualizado.';
    await openDocument(id);
}

async function removeDocument() {
    if (!current.value || !window.confirm(`Excluir o documento “${current.value.title}”?`)) return;
    const { id, revision } = current.value;
    if (await command('delete', `${base}/documentos/${id}`, { revision })) closeDocument();
}

async function openReference(id: number) {
    const generation = ++referenceRequest;
    referenceId.value = id;
    referencePreview.value = undefined;
    error.value = '';
    try {
        const { data } = await axios.get<{ character?: LibraryCharacterPreview }>(`${base}/referencias/${id}`);
        if (generation !== referenceRequest) return;
        if (!data.character) return closeReference();
        referencePreview.value = data.character;
    } catch {
        if (generation !== referenceRequest) return;
        closeReference();
        error.value = 'A ficha está indisponível para sua conta.';
    }
}

function closeReference() {
    referenceRequest++;
    referenceId.value = undefined;
    referencePreview.value = undefined;
}

async function newReference() {
    error.value = '';
    status.value = '';
    const generation = ++sourcesRequest;
    referenceDraft.value = { kind: 'map', target_id: null, label: null, folder_id: selected.value?.id ?? null, private_scope: false, sort_order: 0 };
    loadingSources.value = true;
    referenceSources.value = undefined;
    try {
        const { data } = await axios.get<ReferenceSources>(`${base}/referencias/fontes`);
        if (generation === sourcesRequest) referenceSources.value = data;
    } catch {
        if (generation === sourcesRequest) error.value = 'Não foi possível carregar mapas e fichas.';
    } finally {
        if (generation === sourcesRequest) loadingSources.value = false;
    }
}

function editReference(entry: LibraryReference) {
    error.value = '';
    status.value = '';
    referenceDraft.value = {
        id: entry.id, revision: entry.revision, kind: entry.kind === 'map' ? 'map' : 'character', target_id: null,
        label: entry.label, folder_id: entry.folder_id, private_scope: entry.private_scope, sort_order: entry.sort_order,
    };
}

function closeReferenceDraft() {
    sourcesRequest++;
    loadingSources.value = false;
    referenceSources.value = undefined;
    referenceDraft.value = undefined;
}

async function saveReference() {
    if (!referenceDraft.value) return;
    const { id, revision, kind, target_id, ...fields } = referenceDraft.value;
    const result = await command<{ reference_id: number }>(
        id ? 'patch' : 'post', `${base}/referencias${id ? '/' + id : ''}`,
        id ? { ...fields, revision } : { ...fields, kind, target_id },
    );
    if (result) {
        closeReferenceDraft();
        status.value = 'Vínculo salvo.';
    }
}

async function removeReference() {
    const entry = referenceDraft.value;
    if (!entry?.id || !window.confirm('Remover este vínculo da biblioteca? O mapa ou a ficha original permanece.')) return;
    if (await command('delete', `${base}/referencias/${entry.id}`, { revision: entry.revision })) {
        closeReferenceDraft();
        status.value = 'Vínculo removido.';
    }
}

async function updateFolder(item: LibraryFolder) {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    status.value = '';
    try {
        await axios.patch(`${base}/pastas/${item.id}`, {
            name: item.name, parent_id: item.parent_id, is_master_only: item.private_scope, revision: item.revision,
        }, { headers: { Accept: 'application/json' } });
        folderDraft.value = undefined;
        // Update the image tree and folder selector from the same server projection.
        emit('folders-changed');
        await refresh();
        status.value = 'Pasta atualizada.';
    } catch (failure) {
        const response = axios.isAxiosError(failure) ? failure.response : undefined;
        if (response?.status === 409) {
            emit('folders-changed');
            await refresh();
        }
        error.value = response?.data.message ?? 'Não foi possível mover a pasta.';
    } finally { busy.value = false; }
}

async function handleDrop({ item, folderId }: LibraryDrop) {
    if (busy.value) return;
    let projection = records.value;
    // Inertia can render a newly created folder before this panel receives its library event.
    if (!projection?.can_manage
        || (folderId !== null && !projection.folders.some(folder => folder.id === folderId))
        || (item.kind === 'folder' && !projection.folders.some(folder => folder.id === item.id))
        || (item.kind === 'reference' && !projection.references?.some(reference => reference.id === item.id))) {
        projection = await refresh();
    }
    if (!projection?.can_manage || busy.value) return;
    const target = folderId === null ? 'Raiz' : projection.folders.find(folder => folder.id === folderId)?.name;
    if (!target) {
        error.value = 'A pasta de destino não está mais disponível.';
        return;
    }
    if (item.kind === 'folder') {
        const folder = projection.folders.find(folder => folder.id === item.id);
        if (!folder) {
            error.value = 'A pasta de origem não está mais disponível.';
            return;
        }
        if (folder.parent_id !== folderId && window.confirm(`Mover “${folder.name}” para “${target}”?`)) {
            await updateFolder({ ...folder, private_scope: folder.private_scope ?? folder.is_master_only, parent_id: folderId });
        }
    } else if (item.kind === 'reference') {
        const reference = projection.references?.find(entry => entry.id === item.id);
        if (reference && reference.folder_id !== folderId && window.confirm(`Mover “${reference.title}” para “${target}”?`)) {
            const result = await command('patch', `${base}/referencias/${reference.id}`, { folder_id: folderId, revision: reference.revision });
            if (result) status.value = 'Vínculo movido.';
        }
    } else {
        const document = projection.documents.find(entry => entry.id === item.id);
        if (document && document.folder_id !== folderId && window.confirm(`Mover “${document.title}” para “${target}”?`)) {
            const result = await command('patch', `${base}/documentos/${document.id}`, { folder_id: folderId, revision: document.revision });
            if (result) status.value = 'Documento movido.';
        }
    }
}

defineExpose({ handleDrop });
const emit = defineEmits<{ 'folders-changed': [] }>();
</script>

<template>
    <section class="campaign-documents" aria-label="Documentos da biblioteca">
        <header>
            <h3>Documentos</h3>
            <button v-if="records?.can_manage" type="button" class="button-secondary button-small" @click="newDocument">Novo documento</button>
            <button v-if="records?.can_manage && selected" type="button" class="button-secondary button-small" @click="folderDraft = { ...selected, private_scope: selected.private_scope ?? selected.is_master_only }; error = ''">Configurar pasta</button>
        </header>
        <label>Buscar na biblioteca <input v-model="search" type="search" maxlength="120" /></label>
        <p v-if="loading" role="status">Carregando documentos…</p>
        <p v-if="status && currentId === undefined && !draft" role="status">{{ status }}</p>
        <p v-if="error && !draft && !folderDraft && !current && !referenceDraft && referenceId === undefined" role="alert">{{ error }}</p>
        <ul v-if="documents.length">
            <li v-for="document in documents" :key="document.id">
                <button type="button" class="document-list-action" :draggable="Boolean(records?.can_manage)" @dragstart="records?.can_manage && startLibraryDrag($event, { kind: 'document', id: document.id })" @click="openDocument(document.id)">{{ document.title }}</button>
                <small v-if="document.shared">Compartilhado com você</small>
                <small v-else-if="document.is_master_only">Acesso restrito</small>
            </li>
        </ul>
        <p v-else-if="!loading && records">Nenhum documento nesta seleção.</p>
        <section v-if="records?.can_manage || references.length" class="library-references" aria-label="Mapas e fichas vinculados">
            <header>
                <h3>Mapas e fichas vinculados</h3>
                <button v-if="records?.can_manage" type="button" class="button-secondary button-small" @click="newReference">Organizar mapa ou ficha</button>
            </header>
            <label class="reference-filter">Tipo de vínculo
                <select v-model="referenceType">
                    <option value="all">Todos</option><option value="map">Mapas</option><option value="character">Fichas</option><option value="npc">NPCs</option>
                </select>
            </label>
            <ul v-if="references.length">
                <li v-for="entry in references" :key="entry.id">
                    <a v-if="entry.kind === 'map'" :href="entry.open_url" class="document-list-action" :draggable="Boolean(records?.can_manage)" @dragstart="records?.can_manage && startLibraryDrag($event, { kind: 'reference', id: entry.id })">{{ entry.title }}</a>
                    <button v-else type="button" class="document-list-action" :draggable="Boolean(records?.can_manage)" @dragstart="records?.can_manage && startLibraryDrag($event, { kind: 'reference', id: entry.id })" @click="openReference(entry.id)">{{ entry.title }}</button>
                    <small>{{ referenceLabels[entry.kind] }}</small>
                    <small v-if="entry.is_master_only">Somente mestre</small>
                    <small v-else-if="entry.restricted_source">Acesso da ficha</small>
                    <button v-if="records?.can_manage" type="button" class="button-secondary button-small" :aria-label="`Editar vínculo de ${entry.title}`" :disabled="busy" @click="editReference(entry)">Editar vínculo</button>
                </li>
            </ul>
            <p v-else-if="!loading">Nenhum vínculo nesta seleção.</p>
        </section>
        <WorkspaceDialog :open="Boolean(currentId !== undefined || draft)" :title="draft ? (currentId ? 'Editar documento' : 'Novo documento') : current?.title ?? 'Documento'" wide @close="closeDocument">
            <p v-if="error" role="alert">{{ error }}</p>
            <p v-if="status" role="status">{{ status }}</p>
            <form v-if="draft" class="document-form" @submit.prevent="saveDocument">
                <label>Título do documento<input v-model="draft.title" maxlength="120" required /></label>
                <label>Pasta do documento<select v-model="draft.folder_id"><option :value="null">Raiz</option><option v-for="folder in records?.folders" :key="folder.id" :value="folder.id">{{ libraryFolderPath(folder, folderMap) }}</option></select></label>
                <label><input v-model="draft.private_scope" type="checkbox" /> Somente mestre</label>
                <label>Conteúdo do documento<textarea v-model="draft.body" rows="12" maxlength="30000" :aria-describedby="`${previewId}-help`" /></label>
                <small :id="`${previewId}-help`">Use # para títulos, **negrito**, *itálico* e - para listas. Nas tabelas, separe colunas com | e o cabeçalho com uma linha como | --- | --- |. Use [nome](URL) para links e ![descrição](URL) para imagens da biblioteca.</small>
                <div class="document-actions">
                    <button type="button" class="button-secondary button-small" :aria-controls="previewId" :aria-expanded="previewOpen" @click="previewOpen = !previewOpen">{{ previewOpen ? 'Ocultar prévia' : 'Mostrar prévia' }}</button>
                    <button type="submit" class="button-primary" :disabled="busy">Salvar documento</button>
                    <small role="status">{{ busy ? 'Salvando documento…' : draftChanged ? 'Alterações ainda não salvas.' : '' }}</small>
                </div>
                <section v-show="previewOpen" :id="previewId" class="document-preview" aria-label="Prévia do documento">
                    <LibraryDocumentContent v-if="previewOpen" :body="draft.body" :assets="assets" />
                </section>
            </form>
            <template v-else-if="current">
                <p v-if="current.author_name"><small>{{ current.author_name }} · {{ new Date(current.updated_at).toLocaleDateString('pt-BR') }}</small></p>
                <LibraryDocumentContent :body="current.body" :assets="assets" />
                <div v-if="records?.can_manage" class="document-actions">
                    <button type="button" class="button-secondary button-small" @click="beginDraft({ ...current, folder_id: current.folder_id })">Editar documento</button>
                    <button type="button" class="button-secondary button-small" @click="recipients = [...(current.shared_with ?? [])]">Compartilhar handout</button>
                    <button type="button" class="button-secondary button-small danger-text" :disabled="busy" @click="removeDocument">Excluir documento</button>
                </div>
                <form v-if="recipients" class="document-form" @submit.prevent="saveShares">
                    <fieldset>
                        <legend>Jogadores com acesso direto</legend>
                        <label v-for="member in records?.members" :key="member.id"><input v-model="recipients" type="checkbox" :value="member.id" /> {{ member.name }}</label>
                    </fieldset>
                    <button type="submit" class="button-primary" :disabled="busy">Salvar compartilhamento</button>
                </form>
            </template>
            <p v-else role="status">Carregando documento…</p>
        </WorkspaceDialog>
        <WorkspaceDialog :open="Boolean(folderDraft)" title="Configurar pasta" @close="folderDraft = undefined">
            <form v-if="folderDraft" class="document-form" @submit.prevent="updateFolder(folderDraft)">
                <p v-if="error" role="alert">{{ error }}</p>
                <label>Nome da pasta<input v-model="folderDraft.name" required maxlength="80" /></label>
                <label>Mover pasta para<select v-model="folderDraft.parent_id"><option :value="null">Raiz</option><option v-for="folder in records?.folders.filter(item => item.id !== folderDraft?.id)" :key="folder.id" :value="folder.id">{{ libraryFolderPath(folder, folderMap) }}</option></select></label>
                <label><input v-model="folderDraft.private_scope" type="checkbox" /> Somente mestre</label>
                <button type="submit" class="button-primary" :disabled="busy">Salvar pasta</button>
            </form>
        </WorkspaceDialog>
        <WorkspaceDialog :open="Boolean(referenceDraft)" :title="referenceDraft?.id ? 'Editar vínculo' : 'Organizar mapa ou ficha'" @close="closeReferenceDraft">
            <form v-if="referenceDraft" class="document-form" @submit.prevent="saveReference">
                <p v-if="error" role="alert">{{ error }}</p>
                <template v-if="!referenceDraft.id">
                    <label>Tipo de recurso<select v-model="referenceDraft.kind" @change="referenceDraft.target_id = null"><option value="map">Mapa</option><option value="character">Ficha ou NPC</option></select></label>
                    <label>Recurso original<select v-model="referenceDraft.target_id" required :disabled="loadingSources"><option :value="null" disabled>Escolha</option><option v-for="source in availableSources" :key="source.id" :value="source.id">{{ source.title }}</option></select></label>
                    <p v-if="loadingSources" role="status">Carregando recursos…</p>
                    <p v-else-if="!availableSources.length && !error">Nenhum recurso disponível desse tipo.</p>
                </template>
                <label>Nome do vínculo (opcional)<input v-model="referenceDraft.label" maxlength="120" /></label>
                <label>Pasta do vínculo<select v-model="referenceDraft.folder_id"><option :value="null">Raiz</option><option v-for="folder in records?.folders" :key="folder.id" :value="folder.id">{{ libraryFolderPath(folder, folderMap) }}</option></select></label>
                <label>Ordem na pasta<input v-model.number="referenceDraft.sort_order" type="number" min="0" max="999999" required /></label>
                <label><input v-model="referenceDraft.private_scope" type="checkbox" /> Somente mestre</label>
                <p>O vínculo organiza o recurso e respeita as permissões do mapa ou ficha original.</p>
                <div class="document-actions">
                    <button type="submit" class="button-primary" :disabled="busy || (!referenceDraft.id && referenceDraft.target_id === null)">Salvar vínculo</button>
                    <button v-if="referenceDraft.id" type="button" class="button-secondary" :disabled="busy" @click="removeReference">Remover vínculo</button>
                </div>
            </form>
        </WorkspaceDialog>
        <WorkspaceDialog :open="referenceId !== undefined" :title="referencePreview ? `Ficha de ${referencePreview.name}` : 'Ficha vinculada'" @close="closeReference">
            <div v-if="referencePreview" class="linked-sheet">
                <img v-if="referencePreview.portrait_url" :src="referencePreview.portrait_url" alt="" class="linked-portrait" />
                <p><strong>Pontos de vida</strong> {{ referencePreview.hp_current }} / {{ referencePreview.hp_max }}</p>
                <template v-if="referencePreview.sheet_data?.abilities || referencePreview.attributes?.length">
                    <h3>Atributos</h3>
                    <dl>
                        <template v-for="(value, key) in referencePreview.sheet_data?.abilities ?? {}" :key="key"><dt>{{ abilityLabels[key] ?? key }}</dt><dd>{{ value }}</dd></template>
                        <template v-for="(attribute, index) in referencePreview.attributes" :key="`atributo-${index}`"><dt>{{ attribute.name }}</dt><dd>{{ attribute.value }}</dd></template>
                    </dl>
                </template>
                <template v-if="referencePreview.resources?.length">
                    <h3>Recursos</h3>
                    <dl><template v-for="(resource, index) in referencePreview.resources" :key="index"><dt>{{ resource.name }}</dt><dd>{{ resource.current }} / {{ resource.max }}</dd></template></dl>
                </template>
                <template v-if="referencePreview.sheet_data?.spells?.length">
                    <h3>Magias</h3>
                    <ul><li v-for="(spell, index) in referencePreview.sheet_data.spells" :key="index">{{ spell.name }} · {{ spell.level === 0 ? 'Truque' : `Círculo ${spell.level}` }}</li></ul>
                </template>
                <template v-if="referencePreview.conditions?.length">
                    <h3>Condições</h3>
                    <ul><li v-for="condition in referencePreview.conditions" :key="condition.id">{{ condition.name }}</li></ul>
                </template>
                <template v-if="referencePreview.notes"><h3>Anotações</h3><p class="linked-notes">{{ referencePreview.notes }}</p></template>
                <a v-if="referencePreview.can_edit" class="document-list-action" :href="`/mesas/${roomId}`">Ir à mesa para editar a ficha</a>
            </div>
            <p v-else role="status">Carregando ficha…</p>
        </WorkspaceDialog>
    </section>
</template>

<style scoped>
.campaign-documents { min-width: 0; margin-block: 12px; padding: 12px; border: 1px solid #494449; border-radius: 5px; }
.campaign-documents header, .document-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-block-end: 10px; }
.campaign-documents ul { margin-block-start: 10px; padding: 0; list-style: none; }
.campaign-documents li { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.document-list-action { padding: 7px; text-align: start; color: #f3a6b8; }
.document-actions { margin-block: 14px; }
.document-form, .document-form label:not(:has([type="checkbox"])) { display: grid; gap: 7px; }
.document-form fieldset label { display: block; }
.document-form textarea { min-height: 12rem; resize: vertical; }
.document-form .document-actions { margin-block: 4px; }
.document-preview { min-width: 0; padding: 12px; border: 1px solid #676067; border-radius: 3px; }
.document-form input:not([type="checkbox"]), .document-form textarea, .document-form select, input[type="search"] { width: 100%; max-width: 100%; padding: 6px; background: #232123; border: 1px solid #676067; border-radius: 3px; color: #eee; }
.campaign-documents input[type="search"] { width: min(100%, 360px); }
.library-references { border-block-start: 1px solid #494449; padding-block-start: 12px; margin-block-start: 14px; }
.reference-filter select { padding: 5px; background: #232123; border: 1px solid #676067; border-radius: 3px; color: #eee; }
.linked-sheet dl { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 6px 16px; }
.linked-sheet dd { margin: 0; }
.linked-portrait { width: 72px; height: 72px; object-fit: contain; }
.linked-notes { white-space: pre-wrap; overflow-wrap: anywhere; }
</style>
