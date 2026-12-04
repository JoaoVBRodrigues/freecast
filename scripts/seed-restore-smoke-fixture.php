<?php

use App\Models\{Room, RoomAsset, RoomCharacter, RoomMapObject, RoomMembership, User};
use Illuminate\Support\Facades\{DB, Storage};

return static function (): void {
    App\Support\TestEnvironmentGuard::assert();
    $directory = storage_path('app/testing/browser-4a-private');
    if (realpath(config('filesystems.disks.local.root')) !== realpath($directory) || ! is_dir($directory)) {
        throw new RuntimeException('The isolated browser disk is required.');
    }

    $master = User::query()->where('email', 'mestre@freecast.test')->firstOrFail();
    $player = User::query()->where('email', 'jogador@freecast.test')->firstOrFail();
    $observer = User::query()->where('email', 'convidada@freecast.test')->firstOrFail();
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aWQAAAABJRU5ErkJggg==', strict: true);
    $path = 'cycle7-restore-portrait.png';
    if (is_link($directory.DIRECTORY_SEPARATOR.$path) || ! Storage::disk('local')->put($path, $png)) {
        throw new RuntimeException('Unable to write the synthetic PNG.');
    }

    DB::transaction(static function () use ($master, $player, $observer, $png, $path): void {
        $room = Room::query()->firstOrCreate(
            ['title' => 'Parte4A Restauração sintética', 'owner_id' => $master->id],
            ['system' => 'Sistema próprio', 'is_public' => false],
        );
        foreach ([[$master, RoomMembership::ROLE_OWNER], [$player, RoomMembership::ROLE_PLAYER], [$observer, RoomMembership::ROLE_PLAYER]] as [$member, $role]) {
            $room->memberships()->updateOrCreate(['user_id' => $member->id], ['role' => $role]);
        }
        $asset = $room->assets()->updateOrCreate(['path' => $path], [
            'uploaded_by' => $master->id, 'kind' => RoomAsset::KIND_TOKEN, 'name' => 'Retrato sintético 4A',
            'mime_type' => 'image/png', 'size' => strlen($png), 'width' => 1, 'height' => 1,
        ]);
        $map = $room->maps()->firstOrCreate(['title' => 'Campo 4A'], ['created_by' => $master->id]);
        foreach ([
            ['type' => 'background', 'name' => 'Fundo', 'sort_order' => 0, 'locked' => true, 'is_master_only' => false],
            ['type' => 'objects', 'name' => 'Objetos', 'sort_order' => 1, 'locked' => false, 'is_master_only' => false],
            ['type' => 'tokens', 'name' => 'Tokens', 'sort_order' => 2, 'locked' => false, 'is_master_only' => false],
            ['type' => 'gm', 'name' => 'Somente mestre', 'sort_order' => 3, 'locked' => false, 'is_master_only' => true],
        ] as $layer) {
            $map->layers()->firstOrCreate(['type' => $layer['type']], $layer);
        }
        $hero = RoomCharacter::query()->updateOrCreate(['room_id' => $room->id, 'name' => 'Aurora 4A'], [
            'assigned_user_id' => $player->id, 'portrait_asset_id' => $asset->id,
            'notes' => 'SEGREDO-PRIVADO-4A', 'hp_current' => 9, 'hp_max' => 20, 'is_public' => true,
        ]);
        RoomCharacter::query()->firstOrCreate(['room_id' => $room->id, 'name' => 'NPC-OCULTO-4A'], [
            'is_npc' => true, 'is_public' => false,
        ]);
        $tokenLayer = $map->layers()->where('type', 'tokens')->firstOrFail();
        RoomMapObject::query()->firstOrCreate(
            ['room_map_id' => $map->id, 'character_id' => $hero->id],
            ['room_map_layer_id' => $tokenLayer->id, 'room_asset_id' => $asset->id, 'assigned_user_id' => $player->id,
                'name' => 'Aurora 4A', 'x' => 50, 'y' => 50, 'width' => 50, 'height' => 50],
        );
    });
};
