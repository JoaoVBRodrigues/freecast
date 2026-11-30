<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import axios from 'axios';
import { ref, watch } from 'vue';

interface Invite {
    id: number;
    expires_at: string;
}

const props = defineProps<{
    room: { id: number; title: string };
    invites: Invite[];
}>();

const invites = ref([...props.invites]);
const created = ref<{ id: number; url: string }>();
const busy = ref(false);
const status = ref('');
const error = ref('');
const expires = new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' });

watch(() => props.invites, (updated) => {
    invites.value = [...updated];
    if (created.value && !updated.some(({ id }) => id === created.value?.id)) created.value = undefined;
});

async function createInvite() {
    busy.value = true;
    error.value = '';
    status.value = '';
    try {
        const { data } = await axios.post<Invite & { path: string }>(`/mesas/${props.room.id}/convites`);
        invites.value.unshift({ id: data.id, expires_at: data.expires_at });
        created.value = { id: data.id, url: new URL(data.path, window.location.origin).href };
        status.value = 'Convite criado.';
    } catch {
        error.value = 'Não foi possível criar o convite. Tente novamente.';
    } finally {
        busy.value = false;
    }
}

async function revokeInvite(id: number) {
    busy.value = true;
    error.value = '';
    status.value = '';
    try {
        await axios.delete(`/mesas/${props.room.id}/convites/${id}`);
        invites.value = invites.value.filter(invite => invite.id !== id);
        if (created.value?.id === id) created.value = undefined;
        status.value = 'Link desativado.';
    } catch {
        error.value = 'Não foi possível desativar o link. Tente novamente.';
    } finally {
        busy.value = false;
    }
}

async function copyInvite(url: string) {
    error.value = '';
    status.value = '';
    try {
        await navigator.clipboard.writeText(url);
        status.value = 'Link copiado.';
    } catch {
        error.value = 'Selecione o link e copie manualmente.';
    }
}
</script>

<template>
    <Head :title="`Convites · ${room.title}`" />
    <AppLayout :room-title="room.title" :room-id="room.id">
        <div class="page-content create-page">
            <Link class="back-link" :href="`/mesas/${room.id}`"><ArrowLeft :size="15" /> Voltar à mesa</Link>
            <section class="form-panel">
                <div class="room-form">
                    <h1>Convidar jogadores</h1>
                    <p>Crie um link para cada jogador. Cada link vale por 24 horas e funciona uma vez.</p>
                    <div>
                        <button class="button-primary" type="button" :disabled="busy" @click="createInvite">Criar convite</button>
                    </div>
                    <div v-if="created" class="room-form">
                        <label class="field-label" for="invite-url">Link do convite {{ created.id }}</label>
                        <input id="invite-url" :value="created.url" readonly @focus="($event.target as HTMLInputElement).select()" />
                        <div>
                            <button class="button-secondary" type="button" @click="copyInvite(created.url)">Copiar link</button>
                        </div>
                    </div>
                    <p v-if="status" role="status">{{ status }}</p>
                    <p v-if="error" class="auth-error" role="alert">{{ error }}</p>
                    <h2>Convites ativos</h2>
                    <p v-if="invites.length === 0">Nenhum convite ativo.</p>
                    <ul v-else class="invite-list">
                        <li v-for="invite in invites" :key="invite.id">
                            <span>Convite {{ invite.id }} · válido até <time :datetime="invite.expires_at">{{ expires.format(new Date(invite.expires_at)) }}</time></span>
                            <button class="button-secondary" type="button" :disabled="busy" :aria-label="`Revogar convite ${invite.id}`" @click="revokeInvite(invite.id)">Revogar</button>
                        </li>
                    </ul>
                </div>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.invite-list {
    display: grid;
    gap: 0.5rem;
    padding: 0;
    list-style: none;
}

.invite-list li {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
</style>
