<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomAsset;
use App\Models\RoomCharacter;
use App\Models\RoomCharacterConcentration;
use App\Models\RoomCharacterCondition;
use App\Models\RoomCombat;
use App\Models\RoomDocument;
use App\Models\RoomLibraryReference;
use App\Models\RoomMacro;
use App\Models\User;
use App\Services\CampaignArchiveCodec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;
use ZipArchive;

class CampaignArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_export_restores_content_links_and_privacy_under_a_new_owner_once(): void
    {
        Storage::fake('local');
        $this->withoutVite();
        [$room, $owner, $player, $newOwner] = $this->room();
        $folder = $room->assetFolders()->create(['name' => 'Costa']);
        $privateFolder = $room->assetFolders()->create([
            'name' => 'Anotações do mestre', 'parent_id' => $folder->id, 'is_master_only' => true,
        ]);
        $publicAsset = $this->image($room, $owner, $folder->id, 'Mapa costeiro', 'background');
        $privateAsset = $this->image($room, $owner, $privateFolder->id, 'Retrato reservado', 'token');
        $sheet = RoomCharacter::create([
            'room_id' => $room->id, 'name' => 'Íris', 'notes' => 'Ficha da exploradora', 'is_public' => true,
            'hp_current' => 12, 'hp_max' => 17, 'assigned_user_id' => $player->id,
            'portrait_asset_id' => $privateAsset->id,
            'resources' => [['name' => 'Fôlego', 'current' => 1, 'max' => 2, 'rest' => 'long', 'reset' => 'full']],
        ]);
        $map = $room->maps()->create([
            'title' => 'Porto', 'created_by' => $owner->id, 'background_asset_id' => $publicAsset->id,
            'width' => 800, 'height' => 600, 'cell_size' => 50,
        ]);
        $room->update(['active_map_id' => $map->id]);
        $layer = $map->layers()->create(['type' => 'tokens', 'name' => 'Tokens', 'sort_order' => 1]);
        $token = $layer->objects()->create([
            'room_map_id' => $map->id, 'room_asset_id' => $privateAsset->id, 'character_id' => $sheet->id,
            'name' => 'Íris no porto', 'x' => 50, 'y' => 100, 'width' => 50, 'height' => 50,
        ]);
        RoomLibraryReference::create([
            'room_id' => $room->id, 'map_id' => $map->id, 'folder_id' => $folder->id, 'label' => 'Mapa da costa',
        ]);
        RoomCharacterCondition::create([
            'room_id' => $room->id, 'room_character_id' => $sheet->id, 'origin_character_id' => $sheet->id,
            'author_id' => $owner->id, 'key' => 'frightened', 'name' => 'Amedrontado', 'visibility' => 'masters',
        ]);
        RoomCharacterConcentration::create([
            'room_id' => $room->id, 'room_character_id' => $sheet->id, 'source_name' => 'Névoa',
            'spell_name' => 'Névoa', 'effects' => ['spell_cast_id' => (string) Str::uuid(), 'pending_dc' => 12],
        ]);
        $participantId = (string) Str::uuid();
        RoomCombat::create([
            'room_id' => $room->id, 'active' => true, 'round' => 2, 'active_id' => $participantId,
            'participants' => [[
                'id' => $participantId, 'character_id' => $sheet->id, 'token_id' => $token->id,
                'initiative' => 15, 'order' => 0,
            ]],
        ]);
        RoomDocument::create([
            'room_id' => $room->id, 'folder_id' => $folder->id, 'author_id' => $owner->id,
            'title' => 'Aviso do porto', 'body' => "A doca abre ao amanhecer. [Mapa](/mesas/{$room->id}/recursos/{$publicAsset->id})",
        ]);
        RoomDocument::create([
            'room_id' => $room->id, 'folder_id' => $privateFolder->id, 'author_id' => $owner->id,
            'title' => 'Segredo da doca', 'body' => 'A passagem fica sob a torre.', 'private_scope' => true,
        ]);
        $room->messages()->create([
            'user_id' => $player->id, 'recipient_user_id' => $newOwner->id,
            'message_type' => 'private', 'body' => 'Mensagem privada que não acompanha a campanha.',
        ]);
        RoomMacro::create([
            'room_id' => $room->id, 'scope' => RoomMacro::SHARED_ROOM, 'scope_key' => 'room:'.$room->id,
            'name' => 'Vigília', 'name_key' => 'VIGILIA', 'body' => '',
            'definition' => ['version' => 1, 'steps' => [['type' => 'roll', 'expression' => '1d20']]],
        ]);
        RoomMacro::create([
            'room_id' => $room->id, 'user_id' => $owner->id, 'scope' => RoomMacro::PERSONAL_ROOM,
            'scope_key' => 'user:'.$owner->id, 'name' => 'Lembrete', 'name_key' => 'LEMBRETE', 'body' => 'Pessoal',
        ]);

        $this->actingAs($player)->get("/mesas/{$room->id}/exportar")->assertForbidden();
        $this->actingAs($newOwner)->get("/mesas/{$room->id}/exportar")->assertForbidden();
        $archive = $this->downloadArchive($room, $owner);

        $this->actingAs($newOwner)->get('/mesas/importar')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Rooms/Import'));
        $fingerprint = $this->uploadArchive('/mesas/importar/previa', $archive)->assertOk()
            ->assertJsonPath('title', $room->title)->assertJsonPath('system', $room->system)
            ->assertJsonPath('counts.folders', 2)->assertJsonPath('counts.assets', 2)
            ->assertJsonPath('counts.characters', 1)->assertJsonPath('counts.documents', 2)
            ->assertJsonPath('counts.maps', 1)->assertJsonPath('counts.tokens', 1)
            ->json('fingerprint');
        $this->assertIsString($fingerprint);
        $this->assertDatabaseCount('rooms', 1);

        $confirmation = ['title' => 'Porto recuperado', 'fingerprint' => $fingerprint];
        $report = $this->uploadArchive('/mesas/importar', $archive, $confirmation)->assertOk()
            ->assertJsonPath('counts.documents', 2)->assertJsonPath('counts.tokens', 1);
        $restored = Room::query()->where('title', 'Porto recuperado')->sole();
        $this->assertSame($newOwner->id, $restored->owner_id);
        $this->assertFalse($restored->is_public);
        $this->assertNull($restored->password_hash);
        $this->assertSame([$newOwner->id], $restored->memberships()->pluck('user_id')->all());
        $this->assertSame(0, $restored->messages()->count());
        $this->assertSame($room->title, $room->fresh()->title);
        $this->assertSame($player->id, $sheet->fresh()->assigned_user_id);
        $this->assertSame(route('rooms.show', $restored, false), $report->json('url'));

        $restoredBaseFolder = $restored->assetFolders()->where('name', $folder->name)->sole();
        $restoredPrivateFolder = $restored->assetFolders()->where('name', $privateFolder->name)->sole();
        $this->assertNotSame($folder->id, $restoredBaseFolder->id);
        $this->assertSame($restoredBaseFolder->id, $restoredPrivateFolder->parent_id);
        $this->assertTrue($restoredPrivateFolder->is_master_only);
        $restoredMap = $restored->maps()->sole();
        $restoredToken = $restoredMap->objects()->sole();
        $restoredSheet = RoomCharacter::query()->where('room_id', $restored->id)->sole();
        $restoredPublicAsset = $restored->assets()->where('name', $publicAsset->name)->sole();
        $restoredPrivateAsset = $restored->assets()->where('name', $privateAsset->name)->sole();
        $this->assertNotSame($map->id, $restoredMap->id);
        $this->assertNotSame($sheet->id, $restoredSheet->id);
        $this->assertSame($restoredMap->id, $restored->active_map_id);
        $this->assertSame($restoredPublicAsset->id, $restoredMap->background_asset_id);
        $this->assertSame($restoredPrivateAsset->id, $restoredSheet->portrait_asset_id);
        $this->assertSame($restoredSheet->id, $restoredToken->character_id);
        $this->assertSame(12, $restoredSheet->hp_current);
        $this->assertNull($restoredSheet->assigned_user_id);
        $this->assertSame($sheet->resources, $restoredSheet->resources);
        $condition = $restoredSheet->conditions()->sole();
        $this->assertSame($restoredSheet->id, $condition->origin_character_id);
        $this->assertSame($newOwner->id, $condition->author_id);
        $this->assertSame('masters', $condition->visibility);
        $concentration = $restoredSheet->concentration()->sole();
        $this->assertSame('masters', $concentration->visibility);
        $this->assertSame([], $concentration->effects);
        $combat = RoomCombat::query()->where('room_id', $restored->id)->sole();
        $this->assertTrue($combat->active);
        $this->assertSame(2, $combat->round);
        $this->assertNotSame($participantId, $combat->active_id);
        $this->assertSame([
            'id' => $combat->active_id, 'character_id' => $restoredSheet->id, 'token_id' => $restoredToken->id,
            'initiative' => 15, 'order' => 0,
        ], $combat->participants[0]);
        $reference = RoomLibraryReference::query()->where('room_id', $restored->id)->sole();
        $this->assertSame($restoredMap->id, $reference->map_id);
        $this->assertSame($restoredBaseFolder->id, $reference->folder_id);
        $this->assertSame($restoredPrivateFolder->id, $restoredPrivateAsset->folder_id);
        Storage::disk('local')->assertExists([$restoredPublicAsset->path, $restoredPrivateAsset->path]);
        $publicDocument = RoomDocument::query()->where('room_id', $restored->id)->where('private_scope', false)->sole();
        $this->assertStringContainsString("/mesas/{$restored->id}/recursos/{$restoredPublicAsset->id}", $publicDocument->body);
        $macro = RoomMacro::query()->where('room_id', $restored->id)->sole();
        $this->assertSame(RoomMacro::SHARED_ROOM, $macro->scope);
        $this->assertSame('room:'.$restored->id, $macro->scope_key);
        $this->assertNull($macro->user_id);
        $this->assertSame([['type' => 'roll', 'expression' => '1d20']], $macro->definition['steps']);

        $privateDocument = RoomDocument::query()->where('room_id', $restored->id)->where('private_scope', true)->sole();
        $this->assertSame($restoredPrivateFolder->id, $privateDocument->folder_id);
        $this->uploadArchive('/mesas/importar', $archive, $confirmation)->assertOk()
            ->assertJsonPath('url', $report->json('url'));
        $this->assertDatabaseCount('rooms', 2);
        $this->assertDatabaseCount('room_assets', 4);
        $this->get($report->json('url'))->assertOk();
        $this->getJson(route('library.documents.show', [$restored, $privateDocument]))->assertOk()
            ->assertJsonPath('body', 'A passagem fica sob a torre.');
        $this->patchJson(route('rooms.settings.update', $restored), [
            'title' => $restored->title,
            'system' => $restored->system,
            'description' => 'Mesa privada por convite',
            'is_public' => false,
            'expected_revision' => $restored->revision,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertOk();
        $this->assertNull($restored->fresh()->password_hash);

        $this->actingAs($player)->get($report->json('url'))->assertForbidden();
        $restored->memberships()->create(['user_id' => $player->id, 'role' => 'player']);
        $this->get(route('maps.assets.show', [$restored, $restoredPublicAsset]))->assertOk();
        $this->get(route('maps.assets.show', [$restored, $restoredPrivateAsset]))->assertForbidden();
        $this->getJson(route('library.index', $restored))->assertOk()
            ->assertJsonPath('documents.0.title', 'Aviso do porto')->assertDontSee('Segredo da doca');
    }

    public function test_tampered_package_and_preview_from_another_user_cannot_mutate_destination(): void
    {
        Storage::fake('local');
        [$room, $owner, $player, $newOwner] = $this->room();
        $archive = $this->downloadArchive($room, $owner);
        $fingerprint = $this->actingAs($newOwner)->uploadArchive('/mesas/importar/previa', $archive)
            ->assertOk()->json('fingerprint');
        $confirmation = ['title' => 'Importação inválida', 'fingerprint' => $fingerprint];
        $altered = $this->alterArchive($archive);
        $files = Storage::disk('local')->allFiles();

        $this->uploadArchive('/mesas/importar/previa', $altered)->assertUnprocessable()
            ->assertJsonValidationErrors('archive');
        $this->uploadArchive('/mesas/importar', $altered, $confirmation)->assertUnprocessable();
        $this->uploadArchive('/mesas/importar', $archive, [...$confirmation, 'title' => "Porto\0recuperado"])
            ->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->actingAs($player)->uploadArchive('/mesas/importar', $archive, $confirmation)->assertUnprocessable();

        $this->assertDatabaseCount('rooms', 1);
        $this->assertDatabaseCount('room_assets', 0);
        $this->assertSame($files, Storage::disk('local')->allFiles());
    }

    public function test_valid_checksums_do_not_bypass_validation_of_links_and_ownership(): void
    {
        Storage::fake('local');
        [$room, $owner, , $newOwner] = $this->room();
        $room->maps()->create([
            'title' => 'Mapa de ensaio', 'created_by' => $owner->id, 'width' => 800, 'height' => 600, 'cell_size' => 50,
        ]);
        $path = tempnam(sys_get_temp_dir(), 'freecast-archive-test-');
        $this->assertIsString($path);
        $codec = app(CampaignArchiveCodec::class);
        try {
            file_put_contents($path, $this->downloadArchive($room, $owner));
            $contents = $codec->read($path)['campaign'];
            $contents['room']['active_map_id'] = 998001;
            $codec->write($path, $contents, []);
            $this->actingAs($newOwner)->uploadArchive('/mesas/importar/previa', file_get_contents($path))
                ->assertUnprocessable()->assertJsonValidationErrors('archive');

            $contents['room']['active_map_id'] = null;
            $contents['room']['owner_id'] = $owner->id;
            $codec->write($path, $contents, []);
            $this->uploadArchive('/mesas/importar/previa', file_get_contents($path))
                ->assertUnprocessable()->assertJsonValidationErrors('archive');

            unset($contents['room']['owner_id']);
            $contents['maps'][0]['import_data'] = [];
            $codec->write($path, $contents, []);
            $this->uploadArchive('/mesas/importar/previa', file_get_contents($path))
                ->assertUnprocessable()->assertJsonValidationErrors('archive');
        } finally {
            unlink($path);
        }
        $this->assertDatabaseCount('rooms', 1);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function room(): array
    {
        [$owner, $player, $newOwner] = User::factory()->count(3)->create()->all();
        $room = Room::create([
            'owner_id' => $owner->id, 'title' => 'Expedição costeira', 'system' => 'Sistema Próprio',
            'is_public' => false, 'password_hash' => Hash::make('senha-da-mesa-original'),
        ]);
        $room->memberships()->create(['user_id' => $owner->id, 'role' => 'owner']);
        $room->memberships()->create(['user_id' => $player->id, 'role' => 'player']);

        return [$room, $owner, $player, $newOwner];
    }

    private function image(Room $room, User $owner, int $folder, string $name, string $kind): RoomAsset
    {
        $fixture = json_decode(file_get_contents(base_path('tests/Fixtures/dd2vtt/minimo.dd2vtt')), true, flags: JSON_THROW_ON_ERROR);
        $png = base64_decode($fixture['image'], true);
        $this->assertIsString($png);
        [$width, $height] = getimagesizefromstring($png);
        $path = "rooms/{$room->id}/library/{$kind}.png";
        Storage::disk('local')->put($path, $png);

        return $room->assets()->create([
            'uploaded_by' => $owner->id, 'folder_id' => $folder, 'kind' => $kind, 'name' => $name,
            'path' => $path, 'mime_type' => 'image/png', 'size' => strlen($png),
            'width' => $width, 'height' => $height, 'is_master_only' => $kind === 'token',
        ]);
    }

    private function downloadArchive(Room $room, User $owner): string
    {
        $response = $this->actingAs($owner)->get("/mesas/{$room->id}/exportar")->assertOk()->assertDownload();
        ob_start();
        try {
            $response->baseResponse->sendContent();
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $this->assertStringStartsWith("PK\x03\x04", $bytes);

        return $bytes;
    }

    private function uploadArchive(string $url, string $bytes, array $fields = []): TestResponse
    {
        return $this->post($url, [
            'archive' => UploadedFile::fake()->createWithContent('campanha.zip', $bytes), ...$fields,
        ], ['Accept' => 'application/json']);
    }

    private function alterArchive(string $bytes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'freecast-tampered-');
        $this->assertIsString($path);
        try {
            file_put_contents($path, $bytes);
            $archive = new ZipArchive;
            $this->assertTrue($archive->open($path));
            $this->assertTrue($archive->addFromString('campaign.json', '{}'));
            $this->assertTrue($archive->close());

            return file_get_contents($path);
        } finally {
            unlink($path);
        }
    }
}
