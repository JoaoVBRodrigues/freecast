<script setup lang="ts">
import LibraryDocumentContent from '@/Components/LibraryDocumentContent.vue';
import WorkspaceDialog from '@/Components/WorkspaceDialog.vue';
import { libraryFolderPath, startLibraryDrag, type LibraryDocument, type LibraryDrop, type LibraryFolder, type LibraryProjection } from '@/types/library';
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
const draft = ref<{ title: string; body: string; folder_id: number | null; private_scope: boolean; revision?: number }>();
const recipients = ref<number[]>();
const folderDraft = ref<LibraryFolder>();
const error = ref('');
const status = ref('');
const loading = ref(true);
const busy = ref(false);
let projectionRequest = 0;
let documentRequest = 0;
let timer: ReturnType<typeof setTimeout> | undefined;

const folderMap = computed(() => new Map(records.value?.folders.map(folder => [folder.id, folder])));
const selected = computed(() => typeof props.folder === 'number' ? folderMap.value.get(props.folder) : undefined);
const documents = computed(() => (records.value?.documents ?? []).filter(document =>
    props.folder === 'all' || document.folder_id === props.folder,
));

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
    recipients.value = undefined;
}

function invalidate() {
    // Revoked content is removed before making a fresh authorized request.
    if (currentId.value !== undefined && !records.value?.can_manage) void openDocument(currentId.value);
    void refresh();
}

const subscription = useEchoPresence<{ type: string }>(`rooms.${props.roomId}`, '.room.state.changed', event => {
    if (event.type === 'library.changed') invalidate();
});
subscription.channel().here(invalidate);
const stopConnection = echo().connector.onConnectionChange(state => {
    if (state === 'connected') invalidate();
});
onMounted(() => {
    void refresh();
    const id = new URLSearchParams(window.location.search).get('documento');
    if (id && /^[1-9]\d*$/.test(id) && Number.isSafeInteger(Number(id))) void openDocument(Number(id));
});
onBeforeUnmount(() => { stopConnection(); clearTimeout(timer); projectionRequest++; documentRequest++; });
watch(search, () => {
    clearTimeout(timer);
    timer = setTimeout(refresh, 180);
});

async function command(method: 'post' | 'patch' | 'put' | 'delete', url: string, data: object) {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    status.value = '';
    try {
        const response = await axios.request<{ document_id: number }>({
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
    draft.value = { title: '', body: '', folder_id: selected.value?.id ?? null, private_scope: false };
    error.value = '';
}

async function saveDocument() {
    if (!draft.value) return;
    const id = currentId.value;
    const result = await command(id ? 'patch' : 'post', `${base}/documentos${id ? '/' + id : ''}`, draft.value);
    if (!result) return;
    draft.value = undefined;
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
        || (item.kind === 'folder' && !projection.folders.some(folder => folder.id === item.id))) {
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
        <label>Buscar documentos <input v-model="search" type="search" maxlength="120" /></label>
        <p v-if="loading" role="status">Carregando documentos…</p>
        <p v-if="status" role="status">{{ status }}</p>
        <p v-if="error && !draft && !folderDraft && !current" role="alert">{{ error }}</p>
        <ul v-if="documents.length">
            <li v-for="document in documents" :key="document.id">
                <button type="button" class="document-list-action" :draggable="Boolean(records?.can_manage)" @dragstart="records?.can_manage && startLibraryDrag($event, { kind: 'document', id: document.id })" @click="openDocument(document.id)">{{ document.title }}</button>
                <small v-if="document.shared">Compartilhado com você</small>
                <small v-else-if="document.is_master_only">Acesso restrito</small>
            </li>
        </ul>
        <p v-else-if="!loading && records">Nenhum documento nesta seleção.</p>
        <WorkspaceDialog :open="Boolean(currentId !== undefined || draft)" :title="draft ? (currentId ? 'Editar documento' : 'Novo documento') : current?.title ?? 'Documento'" wide @close="closeDocument">
            <p v-if="error" role="alert">{{ error }}</p>
            <form v-if="draft" class="document-form" @submit.prevent="saveDocument">
                <label>Título do documento<input v-model="draft.title" maxlength="120" required /></label>
                <label>Pasta do documento<select v-model="draft.folder_id"><option :value="null">Raiz</option><option v-for="folder in records?.folders" :key="folder.id" :value="folder.id">{{ libraryFolderPath(folder, folderMap) }}</option></select></label>
                <label><input v-model="draft.private_scope" type="checkbox" /> Somente mestre</label>
                <label>Conteúdo do documento<textarea v-model="draft.body" rows="12" maxlength="30000" /></label>
                <small>Use **negrito**, # títulos, [nome](URL) e ![descrição](URL da imagem na biblioteca).</small>
                <button type="submit" class="button-primary" :disabled="busy">Salvar documento</button>
            </form>
            <template v-else-if="current">
                <p v-if="current.author_name"><small>{{ current.author_name }} · {{ new Date(current.updated_at).toLocaleDateString('pt-BR') }}</small></p>
                <LibraryDocumentContent :body="current.body" :assets="assets" />
                <div v-if="records?.can_manage" class="document-actions">
                    <button type="button" class="button-secondary button-small" @click="draft = { ...current, folder_id: current.folder_id }">Editar documento</button>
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
.document-form input:not([type="checkbox"]), .document-form textarea, .document-form select, input[type="search"] { width: 100%; max-width: 100%; padding: 6px; background: #232123; border: 1px solid #676067; border-radius: 3px; color: #eee; }
.campaign-documents input[type="search"] { width: min(100%, 360px); }
</style>
