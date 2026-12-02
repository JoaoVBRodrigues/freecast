<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomAsset;
use App\Models\RoomCharacter;
use App\Models\RoomMap;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LibraryReferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_visibility_intersects_folder_and_original_sheet_access(): void
    {
        [$master, $player, $observer, $room] = $this->table();
        $folder = $room->assetFolders()->create(['name' => 'Exploração']);
        $map = $this->map($room, $master);
        $sheet = RoomCharacter::query()->create([
            'room_id' => $room->id, 'name' => 'Exploradora', 'assigned_user_id' => $player->id,
            'notes' => 'Uma anotação reservada', 'hp_current' => 14, 'hp_max' => 16,
        ]);
        $listing = route('library.index', $room);
        $sources = route('library.references.sources', $room);
        $store = route('library.references.store', $room);
        $addMap = $this->command(['kind' => 'map', 'target_id' => $map->id, 'folder_id' => $folder->id, 'label' => 'Mapa da costa', 'sort_order' => 20]);
        $addSheet = $this->command(['kind' => 'character', 'target_id' => $sheet->id, 'folder_id' => $folder->id, 'label' => 'Guia da costa', 'sort_order' => 10]);

        $this->actingAs($observer)->getJson($sources)->assertForbidden();
        $this->postJson($store, $addMap)->assertForbidden();
        $this->actingAs($master)->getJson($sources)->assertJsonPath('maps.0.id', $map->id)->assertJsonPath('characters.0.id', $sheet->id);
        $mapId = $this->postJson($store, $addMap)->assertOk()->assertJsonPath('revision', 1)->json('reference_id');
        $this->postJson($store, $addMap)->assertOk()->assertJsonPath('reference_id', $mapId);
        $this->postJson($store, $this->command($addMap))->assertUnprocessable();
        $sheetId = $this->postJson($store, $addSheet)->assertOk()->json('reference_id');
        $mapOpen = route('library.references.open', [$room, $mapId]);
        $sheetOpen = route('library.references.open', [$room, $sheetId]);
        $sheetShow = route('library.references.show', [$room, $sheetId]);
        $this->getJson($listing)->assertJsonPath('references.0.id', $sheetId)->assertJsonPath('references.1.id', $mapId);
        $this->get($sheetOpen)->assertRedirect(route('maps.index', [$room, 'referencia' => $sheetId]));

        $this->actingAs($player)->getJson($sheetShow)->assertOk()->assertJsonPath('character.notes', 'Uma anotação reservada');
        $this->get($mapOpen)->assertRedirect(route('maps.show', [$room, $map]));
        $this->getJson(route('library.index', ['room' => $room, 'q' => 'GuiA']))->assertJsonCount(1, 'references')->assertJsonPath('references.0.id', $sheetId);
        $this->actingAs($observer)->getJson($listing)->assertJsonCount(1, 'references')->assertJsonPath('references.0.id', $mapId)->assertDontSee('Guia da costa');
        $this->getJson($sheetShow)->assertNotFound();
        $this->get($sheetOpen)->assertNotFound();

        $sheet->update(['is_public' => true]);
        $this->getJson($sheetShow)->assertOk()->assertJsonPath('character.hp_current', 14)->assertJsonMissingPath('character.notes');
        $this->actingAs($master)->patchJson(route('maps.folders.update', [$room, $folder]), [
            'name' => 'Exploração', 'is_master_only' => true, 'revision' => 1,
        ])->assertRedirect();
        $this->deleteJson(route('maps.folders.destroy', [$room, $folder]))->assertUnprocessable();
        $this->actingAs($player)->getJson($listing)->assertJsonCount(0, 'references');
        $this->get($mapOpen)->assertNotFound();
        $this->getJson($sheetShow)->assertNotFound();
        $this->getJson(route('rooms.events', $room))->assertOk()->assertDontSee('Mapa da costa')->assertDontSee('Guia da costa');
    }

    public function test_reference_changes_are_scoped_and_never_modify_the_original(): void
    {
        [$master, , , $room] = $this->table();
        $foreignRoom = Room::create(['owner_id' => $master->id, 'title' => 'Outra mesa', 'system' => 'Teste']);
        $map = $this->map($room, $master);
        $foreignMap = $this->map($foreignRoom, $master);
        $foreignFolder = $foreignRoom->assetFolders()->create(['name' => 'Outra pasta']);
        $store = route('library.references.store', $room);
        $this->actingAs($master)->postJson($store, $this->command(['kind' => 'map', 'target_id' => $foreignMap->id]))->assertNotFound();
        $this->postJson($store, $this->command(['kind' => 'map', 'target_id' => $map->id, 'folder_id' => $foreignFolder->id]))->assertNotFound();
        $id = $this->postJson($store, $this->command(['kind' => 'map', 'target_id' => $map->id]))->assertOk()->json('reference_id');
        $endpoint = route('library.references.command', [$room, $id]);
        $this->patchJson($endpoint, $this->command(['label' => 'Mapa renomeado', 'revision' => 1]))->assertOk()->assertJsonPath('revision', 2);
        $this->patchJson($endpoint, $this->command(['sort_order' => 5, 'revision' => 1]))->assertConflict();
        $this->deleteJson($endpoint, $this->command(['revision' => 2]))->assertOk();
        $this->getJson(route('library.references.show', [$room, $id]))->assertNotFound();
        $this->assertDatabaseHas('room_maps', ['id' => $map->id, 'title' => 'Mapa original']);
    }

    public function test_fog_hides_even_an_assigned_sheet_reference(): void
    {
        [$master, $player, , $room] = $this->table();
        $map = $this->map($room, $master);
        $map->update(['fog_enabled' => true, 'fog_revealed' => []]);
        $layer = $map->layers()->create(['type' => 'tokens', 'name' => 'Tokens', 'sort_order' => 1]);
        $asset = RoomAsset::create([
            'room_id' => $room->id, 'uploaded_by' => $master->id, 'kind' => 'token', 'name' => 'Token',
            'path' => 'token.png', 'mime_type' => 'image/png', 'size' => 10, 'width' => 32, 'height' => 32,
        ]);
        $sheet = RoomCharacter::create(['room_id' => $room->id, 'name' => 'Exploradora', 'assigned_user_id' => $player->id, 'is_public' => true]);
        $layer->objects()->create([
            'room_map_id' => $map->id, 'room_asset_id' => $asset->id, 'character_id' => $sheet->id,
            'name' => 'Exploradora', 'x' => 0, 'y' => 0, 'width' => 32, 'height' => 32,
        ]);
        $id = $this->actingAs($master)->postJson(route('library.references.store', $room), $this->command([
            'kind' => 'character', 'target_id' => $sheet->id, 'label' => 'Vínculo coberto',
        ]))->assertOk()->json('reference_id');
        $this->actingAs($player)->getJson(route('library.index', $room))->assertJsonCount(0, 'references');
        $this->getJson(route('library.references.show', [$room, $id]))->assertNotFound();
        $map->update(['fog_revealed' => [0]]);
        $this->getJson(route('library.index', $room))->assertJsonPath('references.0.id', $id);
        $this->getJson(route('library.references.show', [$room, $id]))->assertOk()->assertJsonPath('character.name', 'Exploradora');
    }

    private function table(): array
    {
        [$master, $player, $observer] = User::factory()->count(3)->create()->all();
        $room = Room::create(['owner_id' => $master->id, 'title' => 'Biblioteca', 'system' => 'Teste']);
        foreach ([[$master, 'owner'], [$player, 'player'], [$observer, 'player']] as [$user, $role]) {
            $room->memberships()->create(['user_id' => $user->id, 'role' => $role]);
        }

        return [$master, $player, $observer, $room];
    }

    private function map(Room $room, User $master): RoomMap
    {
        return $room->maps()->create(['title' => 'Mapa original', 'width' => 640, 'height' => 640, 'cell_size' => 32, 'created_by' => $master->id]);
    }

    private function command(array $fields): array
    {
        return [...$fields, 'idempotency_key' => (string) Str::uuid()];
    }
}
