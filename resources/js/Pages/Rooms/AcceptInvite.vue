<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

defineProps<{
    title: string;
    expires_at: string;
}>();

const page = usePage();
const form = useForm({});
const expires = new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
</script>

<template>
    <Head title="Convite para uma mesa" />
    <AppLayout>
        <div class="page-content create-page">
            <section class="form-panel">
                <form class="room-form" @submit.prevent="form.post(page.url.split('?')[0])">
                    <h1>Convite para {{ title }}</h1>
                    <p>Entre na mesa como jogador. Este convite vale até <time :datetime="expires_at">{{ expires.format(new Date(expires_at)) }}</time>.</p>
                    <div class="form-actions">
                        <Link class="button-secondary" href="/mesas">Voltar às mesas</Link>
                        <button class="button-primary" type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Entrando…' : 'Aceitar convite' }}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </AppLayout>
</template>
