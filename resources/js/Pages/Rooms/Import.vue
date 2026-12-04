<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Upload } from '@lucide/vue';
import axios from 'axios';
import { computed, nextTick, ref } from 'vue';

interface ArchivePreview {
    title: string;
    system: string;
    fingerprint: string;
    counts: Record<string, number>;
    reassign: string[];
}

interface ImportReport {
    url: string;
    counts: Record<string, number>;
    reassign: string[];
}

const countLabels: Record<string, string> = {
    folders: 'Pastas',
    assets: 'Arquivos de mídia',
    maps: 'Mapas',
    tokens: 'Tokens',
    characters: 'Personagens',
    npcs: 'NPCs',
    documents: 'Documentos',
    macros: 'Macros',
    effects: 'Efeitos',
    resources: 'Recursos',
    conditions: 'Condições',
    concentrations: 'Concentrações',
    drawings: 'Desenhos',
    layers: 'Camadas',
    references: 'Vínculos da biblioteca',
    handouts: 'Handouts',
    combat: 'Combates',
    encounters: 'Encontros',
    participants: 'Referências de participantes',
};
const archive = ref<File>();
const title = ref('');
const preview = ref<ArchivePreview>();
const report = ref<ImportReport>();
const reportHeading = ref<HTMLElement>();
const previewHeading = ref<HTMLElement>();
const busy = ref<'preview' | 'import'>();
const errors = ref<string[]>([]);

const counts = computed(() => Object.entries(report.value?.counts ?? preview.value?.counts ?? {})
    .map(([key, count]) => ({ key, label: countLabels[key] ?? key, count })));

function selectArchive(event: Event) {
    archive.value = (event.target as HTMLInputElement).files?.[0];
    preview.value = undefined;
    report.value = undefined;
    title.value = '';
    errors.value = [];
}

function showErrors(failure: unknown, fallback: string) {
    if (axios.isAxiosError<{ errors?: Record<string, string[]> }>(failure)) {
        const response = failure.response;
        const details = Object.values(response?.data?.errors ?? {}).flat();
        if (details.length) {
            errors.value = details;
            return;
        }
        if (response?.status === 413) {
            errors.value = ['O pacote excede o limite de tamanho para envio.'];
            return;
        }
        if (response?.status === 401 || response?.status === 419) {
            errors.value = ['A sessão expirou. Entre novamente para importar a campanha.'];
            return;
        }
    }
    errors.value = [fallback];
}

async function previewArchive() {
    if (!archive.value || busy.value) return;

    busy.value = 'preview';
    errors.value = [];
    preview.value = undefined;
    const body = new FormData();
    body.append('archive', archive.value);

    try {
        const { data } = await axios.post<ArchivePreview>('/mesas/importar/previa', body, {
            headers: { Accept: 'application/json' },
        });
        preview.value = data;
        title.value = data.title;
        await nextTick();
        previewHeading.value?.focus();
    } catch (failure) {
        showErrors(failure, 'Não foi possível verificar o pacote. Tente novamente.');
    } finally {
        busy.value = undefined;
    }
}

async function importArchive() {
    if (!archive.value || !preview.value || !title.value.trim() || busy.value || report.value) return;

    busy.value = 'import';
    errors.value = [];
    const body = new FormData();
    body.append('archive', archive.value);
    body.append('title', title.value.trim());
    body.append('fingerprint', preview.value.fingerprint);

    try {
        const { data } = await axios.post<ImportReport>('/mesas/importar', body, {
            headers: { Accept: 'application/json' },
        });
        report.value = data;
        await nextTick();
        reportHeading.value?.focus();
    } catch (failure) {
        showErrors(failure, 'Não foi possível concluir a importação. Confira Minhas mesas antes de tentar novamente.');
    } finally {
        busy.value = undefined;
    }
}
</script>

<template>
    <Head title="Importar campanha Freecast" />
    <AppLayout>
        <div class="page-content create-page">
            <Link class="back-link" href="/mesas"><ArrowLeft :size="15" /> Voltar às mesas</Link>
            <section class="form-panel" aria-labelledby="import-title">
                <div class="form-panel-heading">
                    <span class="form-heading-icon"><Upload :size="22" aria-hidden="true" /></span>
                    <div>
                        <h1 id="import-title">Importar campanha Freecast</h1>
                        <p>Use um pacote ZIP exportado pelo Freecast para criar uma nova mesa.</p>
                    </div>
                </div>

                <div v-if="errors.length" class="auth-error archive-errors" role="alert">
                    <p v-for="(message, index) in errors" :key="index">{{ message }}</p>
                </div>
                <p v-if="busy" class="archive-status" role="status">
                    {{ busy === 'preview' ? 'Verificando o pacote…' : 'Importando a campanha…' }}
                </p>

                <form v-if="!report" class="room-form" :aria-busy="busy === 'preview'" @submit.prevent="previewArchive">
                    <label class="field-label" for="campaign-archive">Pacote da campanha</label>
                    <input id="campaign-archive" type="file" accept=".zip,application/zip" required
                        :disabled="Boolean(busy)" @change="selectArchive" />
                    <div class="form-actions">
                        <button class="button-secondary" type="submit" :disabled="!archive || Boolean(busy)">Verificar pacote</button>
                    </div>
                </form>

                <section v-if="preview || report" class="archive-summary room-form"
                    :aria-labelledby="report ? 'report-title' : 'preview-title'">
                    <h2 v-if="report" id="report-title" ref="reportHeading" tabindex="-1">Campanha importada</h2>
                    <template v-else-if="preview">
                        <h2 id="preview-title" ref="previewHeading" tabindex="-1">Prévia da campanha</h2>
                        <p>{{ preview.title }} · {{ preview.system }}</p>
                    </template>
                    <dl class="archive-counts">
                        <div v-for="{ key, label, count } in counts" :key="key">
                            <dt>{{ label }}</dt>
                            <dd>{{ count }}</dd>
                        </div>
                    </dl>
                    <p v-if="report ? report.reassign.length : preview?.reassign.length">
                        Fichas para reassociar após enviar novos convites
                        <strong>{{ (report?.reassign ?? preview?.reassign ?? []).join(', ') }}</strong>
                    </p>

                    <div v-if="report" class="form-actions">
                        <Link class="button-primary" :href="report.url">Abrir mesa importada</Link>
                    </div>
                    <form v-else class="archive-confirm" :aria-busy="busy === 'import'" @submit.prevent="importArchive">
                        <label class="field-label" for="imported-title">Nome da nova mesa</label>
                        <input id="imported-title" v-model="title" required maxlength="80"
                            :disabled="Boolean(busy)" aria-describedby="import-confirm-help" />
                        <p id="import-confirm-help">A mesa é criada como privada. Envie novos convites para compartilhar o acesso.</p>
                        <div class="form-actions">
                            <button class="button-primary" type="submit" :disabled="!title.trim() || Boolean(busy)">
                                Confirmar importação
                            </button>
                        </div>
                    </form>
                </section>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.archive-errors,
.archive-status { margin: 16px 17px 0; }
.archive-summary { border-top: 1px solid #3d3d3d; }
.archive-summary h2 { margin: 0 0 4px; font-size: 1rem; }
.archive-summary p { margin: 0; }
.archive-counts { display: grid; gap: 8px; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); margin: 12px 0; }
.archive-counts div { display: flex; gap: 8px; justify-content: space-between; padding: 6px 8px; background: #333; }
.archive-counts dd { margin: 0; font-weight: 600; }
.archive-confirm { display: grid; }
.archive-confirm input { border: 1px solid #4a4a4a; border-radius: 4px; padding: 9px 10px; background: #222; }
.archive-confirm p { margin-top: 8px; }
</style>
