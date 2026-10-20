<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import RoomCard from '@/Components/RoomCard.vue';
import type { RoomSummary } from '@/types/rooms';
import { Head, Link, router } from '@inertiajs/vue3';
import { Compass, House, Plus, Search, Star, Users } from '@lucide/vue';
import { computed, ref } from 'vue';

const props = defineProps<{
    rooms: RoomSummary[];
    section: string;
    filters: { section: string; q: string };
    counts: Record<string, number>;
    pagination: { current_page: number; last_page: number; total: number; from: number | null; to: number | null; links: Array<{ url: string | null; label: string; active: boolean; page: number | null }> };
}>();

const search = ref(props.filters.q);
const sections = [
    { key: 'online', label: 'Online', icon: Users },
    { key: 'recentes', label: 'Recentes', icon: Compass },
    { key: 'favoritas', label: 'Favoritas', icon: Star },
    { key: 'minhas', label: 'Minhas mesas', icon: House },
    { key: 'participo', label: 'Participo', icon: Users },
];

const currentTitle = computed(() => sections.find(item => item.key === props.section)?.label ?? 'Online');
const sectionUrl = (section: string) => `/mesas?${new URLSearchParams({ section, ...(props.filters.q ? { q: props.filters.q } : {}) })}`;
const submitSearch = () => router.get('/mesas', { section: props.section, q: search.value.trim() }, { preserveState: true, replace: true });
</script>

<template>
    <Head :title="currentTitle" />
    <AppLayout>
        <div class="page-content discovery-page">
            <header class="page-heading">
                <div><h1>{{ currentTitle }}</h1><p>Encontre uma história ou reúna seus amigos.</p></div>
                <Link class="button-primary" href="/mesas/nova"><Plus :size="15" /> Criar mesa</Link>
            </header>

            <div class="discovery-layout">
                <aside class="discovery-sidebar">
                    <div class="subnav-title">MESAS</div>
                    <Link
                        v-for="section in sections"
                        :key="section.key"
                        :href="sectionUrl(section.key)"
                        class="discovery-nav-item"
                        :class="{ 'is-active': props.section === section.key }"
                    >
                        <component :is="section.icon" :size="15" />
                        {{ section.label }}
                        <small>{{ counts[section.key] }}</small>
                    </Link>
                    <Link class="discovery-nav-item discovery-create" href="/mesas/nova"><Plus :size="15" /> Nova mesa</Link>
                </aside>

                <section class="discovery-results">
                    <div class="discovery-toolbar">
                        <div>
                            <h2>{{ currentTitle }}</h2>
                            <span>{{ pagination.total }} {{ pagination.total === 1 ? 'mesa disponível' : 'mesas disponíveis' }}</span>
                            <small v-if="section === 'online'">Catálogo público · presença não informada nesta lista</small>
                        </div>
                        <form class="search-box" role="search" @submit.prevent="submitSearch">
                            <Search :size="15" />
                            <input v-model="search" aria-label="Procurar mesas" placeholder="Procurar mesas..." maxlength="100" />
                            <button type="submit" aria-label="Buscar mesas">Buscar</button>
                        </form>
                    </div>
                    <div v-if="rooms.length" class="discovery-grid">
                        <RoomCard v-for="room in rooms" :key="room.id" :room="room" />
                    </div>
                    <nav v-if="pagination.last_page > 1" class="catalog-pagination" aria-label="Páginas das mesas">
                        <template v-for="(link, index) in pagination.links" :key="index">
                            <Link v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined">{{ index === 0 ? 'Anterior' : index === pagination.links.length - 1 ? 'Próximo' : link.label }}</Link>
                            <span v-else aria-disabled="true">{{ index === 0 ? 'Anterior' : index === pagination.links.length - 1 ? 'Próximo' : link.label }}</span>
                        </template>
                    </nav>
                    <div v-if="!rooms.length" class="empty-panel">
                        <Users :size="29" />
                        <strong>Nenhuma mesa nesta lista.</strong>
                        <span>Crie uma aventura ou escolha outra seção.</span>
                        <Link href="/mesas/nova">Criar mesa</Link>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
