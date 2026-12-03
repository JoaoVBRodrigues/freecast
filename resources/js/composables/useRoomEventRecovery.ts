import axios from 'axios';
import { onBeforeUnmount, onMounted } from 'vue';

const streams = ['room', 'masters', 'user'] as const;
type Stream = typeof streams[number];
type Cursor = Record<Stream, number>;

export interface RoomSyncEnvelope {
    eventId: string;
    roomId: number;
    stream: Stream;
    sequence: number;
    type: string;
    commandId: string;
    payload: Record<string, unknown>;
}

interface ReplayPage {
    events: RoomSyncEnvelope[];
    cursor: Partial<Cursor>;
    hasMore: boolean;
}

export function useRoomEventRecovery(
    roomId: number,
    apply: (event: RoomSyncEnvelope) => void,
    onError: (error: unknown) => void,
) {
    const cursor: Cursor = { room: 0, masters: 0, user: 0 };
    const request = new AbortController();
    let recovering: Promise<void> | null = null;
    let anotherPass = false;
    let timer: number | undefined;

    async function fetchMissing() {
        try {
            do {
                anotherPass = false;
                let hasMore: boolean;
                do {
                    const { data } = await axios.get<ReplayPage>(`/mesas/${roomId}/eventos`, {
                        params: { after: { ...cursor } },
                        headers: { Accept: 'application/json' },
                        signal: request.signal,
                    });
                    if (request.signal.aborted) return;

                    // The endpoint supplies a complete prefix for each authorized stream.
                    // Live messages received during the request may already be in that prefix.
                    for (const event of data.events) {
                        if (event.roomId === roomId && event.sequence > cursor[event.stream]) apply(event);
                    }
                    for (const stream of streams) {
                        cursor[stream] = Math.max(cursor[stream], data.cursor[stream] ?? 0);
                    }
                    hasMore = data.hasMore;
                } while (hasMore && !request.signal.aborted);
            } while (anotherPass && !request.signal.aborted);
        } catch (error) {
            if (!request.signal.aborted) onError(error);
        }
    }

    function recover() {
        if (request.signal.aborted) return;
        recovering ??= fetchMissing().finally(() => { recovering = null; });
        return recovering;
    }

    function receive(event: RoomSyncEnvelope) {
        if (request.signal.aborted || event.roomId !== roomId) return;
        const lastSequence = cursor[event.stream];
        if (event.sequence <= lastSequence) return;
        if (event.type === 'dice.changed' || event.type === 'room.restricted.changed' || event.sequence !== lastSequence + 1) {
            // Restricted frames and gaps require an authorized HTTP replay.
            if (recovering) anotherPass = true;
            void recover();
            return;
        }
        cursor[event.stream] = event.sequence;
        apply(event);
    }

    function recoverWhenVisible() {
        if (document.visibilityState === 'visible') void recover();
    }

    onMounted(() => {
        document.addEventListener('visibilitychange', recoverWhenVisible);
        timer = window.setInterval(recoverWhenVisible, 8000);
        recoverWhenVisible();
    });
    onBeforeUnmount(() => {
        request.abort();
        window.clearInterval(timer);
        document.removeEventListener('visibilitychange', recoverWhenVisible);
    });

    return { receive, recover };
}
