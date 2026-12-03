<script setup lang="ts">
import type { MapAsset } from '@/types/maps';
import { computed, h } from 'vue';

const props = defineProps<{ body: string; assets: MapAsset[] }>();
type Segment =
    | { kind: 'text' | 'strong' | 'em'; label: string }
    | { kind: 'link' | 'image'; label: string; url: string };
const headingTags = ['h3', 'h4', 'h5'] as const;
type Block =
    | { kind: 'paragraph'; text: string }
    | { kind: 'heading'; tag: typeof headingTags[number]; text: string }
    | { kind: 'list'; start: number | null; items: string[] }
    | { kind: 'table'; headers: string[]; rows: string[][] };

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

function canLinkTo(url: string) {
    const parsed = new URL(url);
    const roomAsset = parsed.origin === window.location.origin && /^\/mesas\/\d+\/recursos\/\d+\/?$/.test(parsed.pathname);
    return !roomAsset || images.value.has(url);
}

function segments(text: string): Segment[] {
    const result: Segment[] = [];
    let start = 0;
    const syntax = /\*\*([^*\n]+)\*\*|\*([^*\n]+)\*|(!?)\[([^\]\n]+)\]\(([^\s()]+)\)/g;
    for (const match of text.matchAll(syntax)) {
        if (match.index > start) result.push({ kind: 'text', label: text.slice(start, match.index) });
        if (match[1] || match[2]) {
            result.push({ kind: match[1] ? 'strong' : 'em', label: match[1] ?? match[2] });
        } else {
            const url = safeLink(match[5]);
            const label = match[4];
            if (match[3]) {
                result.push(url && images.value.has(url) ? { kind: 'image', label, url } : { kind: 'text', label });
            } else {
                result.push(url && canLinkTo(url) ? { kind: 'link', label, url } : { kind: 'text', label });
            }
        }
        start = match.index + match[0].length;
    }
    if (start < text.length) result.push({ kind: 'text', label: text.slice(start) });
    return result;
}

function InlineContent({ text }: { text: string }) {
    return segments(text).map((segment) => {
        switch (segment.kind) {
            case 'text': return segment.label;
            case 'em':
            case 'strong': return h(segment.kind, segment.label);
            case 'link': return h('a', { href: segment.url, target: '_blank', rel: 'noopener noreferrer' }, segment.label);
            case 'image': return h('img', { src: segment.url, alt: segment.label, loading: 'lazy' });
        }
    });
}

function listItem(line: string) {
    const item = /^(?:[-*+]|(\d{1,9})[.)])[\t ]+(.+)$/.exec(line.trim());
    return item ? { start: item[1] === undefined ? null : Number(item[1]), text: item[2] } : null;
}

function tableCells(line: string): string[] | null {
    const text = line.trim();
    const cells: string[] = [];
    let cell = '';
    let hasSeparator = false;
    let endsWithSeparator = false;
    for (let index = 0; index < text.length; index++) {
        const character = text[index];
        if (character === '|') {
            if (index > 0) cells.push(cell.trim());
            cell = '';
            hasSeparator = true;
            endsWithSeparator = index === text.length - 1;
        } else if (character === '\\' && text[index + 1] === '|') {
            cell += '|';
            index++;
        } else {
            cell += character;
        }
    }
    if (!hasSeparator) return null;
    if (!endsWithSeparator) cells.push(cell.trim());
    return cells;
}

const blocks = computed(() => {
    const lines = props.body.split(/\r?\n/);
    const result: Block[] = [];
    const paragraph: string[] = [];
    const finishParagraph = () => {
        if (!paragraph.length) return;
        result.push({ kind: 'paragraph', text: paragraph.join('\n') });
        paragraph.length = 0;
    };

    for (let index = 0; index < lines.length; index++) {
        const line = lines[index];
        if (!line.trim()) {
            finishParagraph();
            continue;
        }
        const heading = /^(#{1,3})[\t ]+(.+)$/.exec(line);
        if (heading) {
            finishParagraph();
            result.push({ kind: 'heading', tag: headingTags[heading[1].length - 1], text: heading[2] });
            continue;
        }
        const item = listItem(line);
        if (item) {
            finishParagraph();
            const items = [item.text];
            let next = listItem(lines[index + 1] ?? '');
            while (next && (next.start === null) === (item.start === null)) {
                index++;
                items.push(next.text);
                next = listItem(lines[index + 1] ?? '');
            }
            result.push({ kind: 'list', start: item.start, items });
            continue;
        }
        const headers = tableCells(line);
        const divider = headers && tableCells(lines[index + 1] ?? '');
        if (headers && divider?.length === headers.length && divider.every(cell => /^:?-{3,}:?$/.test(cell))) {
            finishParagraph();
            index++;
            const rows: string[][] = [];
            let cells = tableCells(lines[index + 1] ?? '');
            while (cells && !/^(?:#{1,3})[\t ]/.test(lines[index + 1]) && !listItem(lines[index + 1])) {
                index++;
                const row = cells;
                rows.push(headers.map((_, column) => row[column] ?? ''));
                cells = tableCells(lines[index + 1] ?? '');
            }
            result.push({ kind: 'table', headers, rows });
            continue;
        }
        paragraph.push(line);
    }
    finishParagraph();
    return result;
});
</script>

<template>
    <div class="document-text">
        <p v-if="!blocks.length">Este documento está vazio.</p>
        <template v-for="(block, blockIndex) in blocks" :key="blockIndex">
            <component v-if="block.kind === 'heading'" :is="block.tag"><InlineContent :text="block.text" /></component>
            <p v-else-if="block.kind === 'paragraph'"><InlineContent :text="block.text" /></p>
            <component v-else-if="block.kind === 'list'" :is="block.start === null ? 'ul' : 'ol'" :start="block.start ?? undefined">
                <li v-for="(item, index) in block.items" :key="index"><InlineContent :text="item" /></li>
            </component>
            <div v-else class="document-table" tabindex="0" role="region" aria-label="Tabela do documento">
                <table>
                    <thead><tr><th v-for="(header, index) in block.headers" :key="index" scope="col"><InlineContent :text="header" /></th></tr></thead>
                    <tbody><tr v-for="(row, index) in block.rows" :key="index"><td v-for="(cell, column) in row" :key="column"><InlineContent :text="cell" /></td></tr></tbody>
                </table>
            </div>
        </template>
    </div>
</template>

<style scoped>
.document-text { overflow-wrap: anywhere; white-space: pre-wrap; line-height: 1.65; }
.document-text > * + * { margin-top: .85rem; }
.document-text h3, .document-text h4, .document-text h5 { font-weight: 600; }
.document-text h3 { font-size: 1.08rem; }
.document-text ul, .document-text ol { padding-inline-start: 1.55rem; }
.document-text ul { list-style: disc; }
.document-text ol { list-style: decimal; }
.document-text :deep(a) { color: #f3a6b8; text-decoration: underline; }
.document-text :deep(img) { display: block; max-width: 100%; max-height: 60vh; margin: .5rem 0; object-fit: contain; }
.document-table { max-width: 100%; overflow: auto; }
.document-table table { width: 100%; border-collapse: collapse; }
.document-table th, .document-table td { padding: .35rem .5rem; border: 1px solid #676067; text-align: start; vertical-align: top; }
.document-table th { background: #292529; }
</style>
