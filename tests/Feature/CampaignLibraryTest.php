<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomAsset;
use App\Models\RoomEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CampaignLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_move_handoff_and_revoke_are_projected_per_member(): void
    {
        [$master, $player, $other, $room] = $this->table();
        $this->actingAs($master)->post(route('maps.folders.store', $room), ['name' => 'Universo'])->assertRedirect();
        $universe = $room->assetFolders()->where('name', 'Universo')->firstOrFail();
        $this->post(route('maps.folders.store', $room), ['name' => 'Segredos', 'parent_id' => $universe->id, 'is_master_only' => true])->assertRedirect();
        $secrets = $room->assetFolders()->where('name', 'Segredos')->firstOrFail();
        $document = $this->postJson(route('library.documents.store', $room), $this->command([
            'title' => 'Atlas reservado', 'body' => 'Caminho na montanha', 'folder_id' => $universe->id,
        ]))->assertOk()->json('document_id');

        $url = route('library.documents.show', [$room, $document]);
        $this->actingAs($player)->getJson($url)->assertOk()->assertJsonPath('body', 'Caminho na montanha');
        $this->actingAs($master)->patchJson(route('library.documents.command', [$room, $document]), $this->command([
            'folder_id' => $secrets->id, 'revision' => 1,
        ]))->assertOk()->assertJsonPath('revision', 2);
        $this->patchJson(route('library.documents.command', [$room, $document]), $this->command(['title' => 'Outra edição', 'revision' => 1]))->assertConflict();

        $listing = route('library.index', ['room' => $room, 'q' => 'Atlas']);
        $this->actingAs($player)->getJson($listing)->assertJsonCount(0, 'documents')->assertDontSee('Segredos');
        $this->getJson($url)->assertNotFound();
        $this->putJson(route('library.documents.share', [$room, $document]), $this->command(['revision' => 2, 'user_ids' => [$player->id]]))->assertForbidden();
        $share = route('library.documents.share', [$room, $document]);
        $this->actingAs($master)->putJson($share, $this->command(['revision' => 2, 'user_ids' => [$player->id]]))->assertOk();
        $this->actingAs($player)->getJson($listing)->assertJsonPath('documents.0.shared', true)->assertJsonPath('documents.0.folder_id', null)->assertDontSee('Segredos');
        $this->getJson($url)->assertOk()->assertJsonPath('body', 'Caminho na montanha');
        $this->actingAs($other)->getJson($url)->assertNotFound();
        $this->getJson($listing)->assertJsonCount(0, 'documents');
        $this->actingAs($master)->putJson($share, $this->command(['revision' => 3, 'user_ids' => []]))->assertOk();
        $this->actingAs($player)->getJson($url)->assertNotFound();
        $this->getJson(route('rooms.events', $room))->assertOk()->assertDontSee('Atlas reservado')->assertDontSee('Caminho na montanha');
        $this->assertSame([], RoomEvent::query()->where('event_type', 'library.changed')->firstOrFail()->payload['payload']);
        $this->assertDatabaseHas('room_documents', ['id' => $document, 'revision' => 4, 'folder_id' => $secrets->id]);
    }

    public function test_folder_moves_propagate_visibility_reject_cycles_and_protect_image_projections(): void
    {
        [$master, $player, , $room] = $this->table();
        $root = $room->assetFolders()->create(['name' => 'Raiz', 'private_scope' => false]);
        $child = $room->assetFolders()->create(['name' => 'Filha', 'parent_id' => $root->id, 'private_scope' => false]);
        $private = $room->assetFolders()->create(['name' => 'Privada', 'private_scope' => true, 'is_master_only' => true]);
        $this->actingAs($master)->patchJson(route('maps.folders.update', [$room, $root]), [
            'name' => 'Raiz', 'parent_id' => $child->id, 'revision' => 1,
        ])->assertUnprocessable();
        $this->patchJson(route('maps.folders.update', [$room, $root]), [
            'name' => 'Raiz', 'parent_id' => $private->id, 'revision' => 1,
        ])->assertRedirect();
        $movedChild = $child->fresh();
        $this->assertSame($root->id, $movedChild->parent_id);
        $this->assertTrue($movedChild->is_master_only);
        $this->patchJson(route('maps.folders.update', [$room, $root]), [
            'name' => 'Raiz', 'parent_id' => null, 'revision' => 1,
        ])->assertConflict()->assertJsonPath('message', 'A pasta foi alterada. Atualize a biblioteca.');
        $this->assertSame($private->id, $root->fresh()->parent_id);
        $this->actingAs($player)->getJson(route('library.index', $room))->assertJsonCount(0, 'folders');

        $room->assets()->create([
            'folder_id' => $child->id, 'uploaded_by' => $master->id, 'kind' => RoomAsset::KIND_TOKEN,
            'name' => 'Imagem controlada', 'path' => 'not-read.png', 'mime_type' => 'image/png', 'size' => 1, 'width' => 1, 'height' => 1,
        ]);
        $this->actingAs($master)->patchJson(route('maps.folders.update', [$room, $root]), [
            'name' => 'Raiz', 'parent_id' => null, 'revision' => 2,
        ])->assertUnprocessable();
        $this->assertSame($private->id, $root->fresh()->parent_id);
    }

    public function test_documents_do_not_block_existing_account_deletion(): void
    {
        [$master, , , $room] = $this->table();
        $folder = $room->assetFolders()->create(['name' => 'Campanha antiga']);
        $documentId = $this->actingAs($master)->postJson(route('library.documents.store', $room), $this->command([
            'title' => 'Memórias', 'folder_id' => $folder->id,
        ]))->assertOk()->json('document_id');

        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');
        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
        $this->assertDatabaseMissing('room_documents', ['id' => $documentId]);
    }

    public function test_a_new_membership_does_not_restore_an_old_handout_grant(): void
    {
        [$master, $player, , $room] = $this->table();
        $id = $this->actingAs($master)->postJson(route('library.documents.store', $room), $this->command([
            'title' => 'Carta privada', 'private_scope' => true,
        ]))->assertOk()->json('document_id');
        $this->putJson(route('library.documents.share', [$room, $id]), $this->command([
            'revision' => 1, 'user_ids' => [$player->id],
        ]))->assertOk();
        $url = route('library.documents.show', [$room, $id]);
        $this->actingAs($player)->getJson($url)->assertOk();
        $room->memberships()->where('user_id', $player->id)->delete();
        $this->getJson($url)->assertForbidden();
        $room->memberships()->create(['user_id' => $player->id, 'role' => 'player']);
        $this->getJson($url)->assertNotFound();
    }

    private function table(): array
    {
        [$master, $player, $other] = User::factory()->count(3)->create()->all();
        $room = Room::create(['owner_id' => $master->id, 'title' => 'Biblioteca', 'system' => 'Teste']);
        foreach ([[$master, 'owner'], [$player, 'player'], [$other, 'player']] as [$user, $role]) {
            $room->memberships()->create(['user_id' => $user->id, 'role' => $role]);
        }

        return [$master, $player, $other, $room];
    }

    private function command(array $fields): array
    {
        return [...$fields, 'idempotency_key' => (string) Str::uuid()];
    }
}
