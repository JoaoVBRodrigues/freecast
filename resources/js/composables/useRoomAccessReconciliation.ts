import axios from 'axios';
import { onBeforeUnmount } from 'vue';

export interface RoomAccessSnapshot {
    can_manage: boolean;
    members: Array<{ id: number; name: string; role: 'owner' | 'master' | 'player' }>;
    room: { title: string; system: string; description: string };
}

export function isRoomAccessEvent(type: string): boolean {
    return type === 'room.settings.changed' || type === 'room.members.changed' || type === 'room.access.changed';
}

export function useRoomAccessReconciliation(
    roomId: number,
    canManage: () => boolean,
    update: (snapshot: RoomAccessSnapshot) => void,
) {
    let disposed = false;
    let running = false;
    let pending = false;
    onBeforeUnmount(() => { disposed = true; });

    return async () => {
        pending = true;
        if (running || disposed) return;
        running = true;
        try {
            while (pending && !disposed) {
                pending = false;
                const { data } = await axios.get<RoomAccessSnapshot>(`/mesas/${roomId}/participantes/estado`);
                if (disposed) return;
                if (data.can_manage !== canManage()) {
                    window.location.reload();
                    return;
                }
                update(data);
            }
        } catch (error) {
            if (!disposed && axios.isAxiosError(error) && error.response?.status === 403) window.location.replace('/mesas');
        } finally {
            running = false;
        }
    };
}
