<script setup lang="ts">
import type { MapAsset } from '@/types/maps';
import { computed } from 'vue';

const props = defineProps<{ body: string; assets: MapAsset[] }>();
type Segment = { kind: 'text' | 'strong' | 'link' | 'image'; label: string; url?: string };

function safeLink(url: string): string | undefined {
    try {
        const parsed = new URL(url, window.location.origin);
        if (parsed.username || parsed.password) return;
        if (/^https?:\/\//i.test(url) && ['https:', 'http:'].includes(parsed.protocol)) return parsed.href;
        if (url.startsWith('/') && !url.startsWith('//') && parsed.origin === window.location.origin) return parsed.href;
    } catch {
        // Texto inválido é exibido literalmente.
    }
}

const images = computed(() => new Set(props.assets.map((asset) => safeLink(asset.url))));

function segments(text: string): Segment[] {
    const result: Segment[] = [];
    let start = 0;
    const syntax = /\*\*([^*\n]+)\*\*|(!?)\[([^\]\n]+)\]\(([^\s()]+)\)/g;
    for (const match of text.matchAll(syntax)) {
        if (match.index > start) result.push({ kind: 'text', label: text.slice(start, match.index) });
        if (match[1]) {
            result.push({ kind: 'strong', label: match[1] });
        } else {
            const url = safeLink(match[4]);
            if (match[2]) {
                result.push(url && images.value.has(url) ? { kind: 'image', label: match[3], url } : { kind: 'text', label: match[3] });
            } else {
                result.push(url ? { kind: 'link', label: match[3], url } : { kind: 'text', label: match[3] });
            }
        }
        start = match.index + match[0].length;
    }
    if (start < text.length) result.push({ kind: 'text', label: text.slice(start) });
    return result;
}

const blocks = computed(() => props.body.trim().split(/\r?\n[\t ]*\r?\n/).filter(Boolean).map((text) => {
    const heading = /^#{1,3}\s+([^\n]+)$/.exec(text);
    return { heading: heading !== null, segments: segments(heading ? heading[1] : text) };
}));
</script>

<template>
    <div class="document-text">
        <p v-if="!blocks.length">Este documento está vazio.</p>
        <component :is="block.heading ? 'h3' : 'p'" v-for="(block, blockIndex) in blocks" :key="blockIndex">
            <template v-for="(segment, index) in block.segments" :key="index">
                <strong v-if="segment.kind === 'strong'">{{ segment.label }}</strong>
                <a v-else-if="segment.kind === 'link'" :href="segment.url" target="_blank" rel="noopener noreferrer">{{ segment.label }}</a>
                <img v-else-if="segment.kind === 'image'" :src="segment.url" :alt="segment.label" loading="lazy" />
                <template v-else>{{ segment.label }}</template>
            </template>
        </component>
    </div>
</template>

<style scoped>
.document-text { overflow-wrap: anywhere; white-space: pre-wrap; line-height: 1.65; }
.document-text p + *, .document-text h3 + * { margin-top: .85rem; }
.document-text h3 { font-weight: 600; font-size: 1.08rem; }
.document-text a { color: #f3a6b8; text-decoration: underline; }
.document-text img { display: block; max-width: 100%; max-height: 60vh; margin: .5rem 0; object-fit: contain; }
</style>
