<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomCharacterConcentration;
use App\Models\RoomCommandReceipt;
use App\Models\RoomMacro;
use App\Models\RoomMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class CampaignArchives
{
    private const OPERATION = 'campaign-import';

    private const MAX_IMAGE_PIXELS_PER_ARCHIVE = 128_000_000;

    private const IMAGE_VALIDATION_BUDGET_NS = 40_000_000_000;

    public function __construct(
        private readonly CampaignArchiveCodec $codec,
        private readonly CampaignArchiveRecords $records,
        private readonly ImportImageDecoder $decoder,
    ) {}

    public function export(Room $room, User $owner, string $destination): void
    {
        Gate::forUser($owner)->authorize('administer', $room);
        [$campaign, $assets] = DB::transaction(function () use ($room, $owner) {
            $room = Room::query()->lockForUpdate()->findOrFail($room->id);
            Gate::forUser($owner)->authorize('administer', $room);
            $campaign = ['room' => $room->only(array_keys(CampaignArchiveRecords::ROOM))];
            $assets = [];
            $assetBytes = 0;
            $imagePixels = 0;
            $mapIds = $room->maps()->pluck('id');
            $disk = Storage::disk('local');
            foreach (CampaignArchiveRecords::schema() as $section => [$model, $rules, $references]) {
                $query = array_key_exists('room_map_id', $references)
                    ? $model::query()->whereIn('room_map_id', $mapIds)
                    : $model::query()->where('room_id', $room->id);
                if ($section === 'macros') {
                    $query->where('scope', RoomMacro::SHARED_ROOM);
                }
                $keys = CampaignArchiveRecords::keys($rules, $references);
                $campaign[$section] = [];
                foreach ($query->lazyById(100) as $item) {
                    $row = $item->only($keys);
                    if ($section === 'assets') {
                        if (! preg_match('~\Arooms/'.$room->id.'/library/[A-Za-z0-9._-]+\z~D', $item->path) || ! $disk->exists($item->path)) {
                            $this->records->invalid('A mesa contém um arquivo indisponível.');
                        }
                        $size = $disk->size($item->path);
                        $imagePixels += $item->width * $item->height;
                        if (count($assets) >= CampaignArchiveCodec::MAX_ASSETS || $size > CampaignArchiveCodec::MAX_ASSET_BYTES ||
                            $size > CampaignArchiveCodec::MAX_TOTAL_BYTES - $assetBytes || $imagePixels > self::MAX_IMAGE_PIXELS_PER_ARCHIVE) {
                            $this->records->invalid('Os arquivos da mesa excedem o limite do pacote.');
                        }
                        $bytes = $disk->get($item->path);
                        if (! is_string($bytes) || strlen($bytes) !== $size) {
                            $this->records->invalid('A mesa contém um arquivo indisponível.');
                        }
                        $assets['assets/'.$item->id] = $bytes;
                        $assetBytes += $size;
                    } elseif ($section === 'characters') {
                        $row['needs_reassignment'] = $item->assigned_user_id !== null;
                    } elseif ($section === 'concentrations') {
                        $row = $this->portableConcentration($row);
                    }
                    $campaign[$section][] = $row;
                    if (count($campaign[$section]) > 4000) {
                        $this->records->invalid("A coleção $section excede o limite do pacote.");
                    }
                }
            }
            $this->records->validate($campaign);

            return [$campaign, $assets];
        });
        $this->codec->write($destination, $campaign, $assets);
    }

    public function prepare(string $source): array
    {
        $archive = $this->codec->read($source);
        $archive['campaign'] = $this->records->validate($archive['campaign']);
        $imageInfo = [];
        $imagePixels = 0;
        foreach (array_keys($archive['campaign']['assets']) as $id) {
            $key = 'assets/'.$id;
            $bytes = $archive['assets'][$key] ?? '';
            $size = strlen($bytes);
            $image = $size > 0 ? @getimagesizefromstring($bytes) : false;
            $extension = match ($image['mime'] ?? null) {
                'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif',
                default => null,
            };
            if ($extension === null || $size > 20 * 1024 * 1024 || $image[0] < 1 || $image[1] < 1 || $image[0] > 8192 || $image[1] > 8192) {
                $this->records->invalid('O pacote contém uma imagem inválida ou acima dos limites da biblioteca.');
            }
            $imagePixels += $image[0] * $image[1];
            if ($imagePixels > self::MAX_IMAGE_PIXELS_PER_ARCHIVE) {
                $this->records->invalid('O total de pixels das imagens excede o limite do pacote.');
            }
            $imageInfo[$key] = ['mime_type' => $image['mime'], 'width' => $image[0], 'height' => $image[1], 'size' => $size, 'extension' => $extension];
        }
        if (array_diff_key($archive['assets'], $imageInfo)) {
            $this->records->invalid('O pacote contém arquivos sem referência na biblioteca.');
        }
        $started = hrtime(true);
        foreach ($imageInfo as $key => $image) {
            if (hrtime(true) - $started >= self::IMAGE_VALIDATION_BUDGET_NS) {
                $this->records->invalid('O pacote excede o tempo de validação das imagens.');
            }
            try {
                $this->decoder->validate($archive['assets'][$key], $image['width'], $image['height'], library: true);
            } catch (ValidationException) {
                $this->records->invalid('Não foi possível decodificar uma imagem do pacote.');
            }
        }

        return [...$archive, 'imageInfo' => $imageInfo, 'summary' => $this->summary($archive['campaign'])];
    }

    public function import(array $archive, User $owner, string $title, string $previewId, string $hash): array
    {
        $paths = [];
        try {
            return DB::transaction(function () use ($archive, $owner, $title, $previewId, $hash, &$paths) {
                User::query()->lockForUpdate()->findOrFail($owner->id);
                $previous = RoomCommandReceipt::query()->where([
                    'user_id' => $owner->id, 'operation' => self::OPERATION, 'idempotency_key' => $previewId,
                ])->first();
                if ($previous) {
                    if (! hash_equals($previous->request_hash, $hash)) {
                        $this->records->invalid('Esta prévia já foi usada. Gere outra para importar uma nova cópia.');
                    }

                    return $previous->response;
                }

                $campaign = $archive['campaign'];
                $room = Room::create([
                    'owner_id' => $owner->id, 'title' => $title, 'system' => $campaign['room']['system'],
                    'description' => $campaign['room']['description'], 'is_public' => false,
                ]);
                $room->memberships()->create(['user_id' => $owner->id, 'role' => RoomMembership::ROLE_OWNER]);
                $this->insertRecords($archive, $room, $owner, $paths);
                $result = [...$archive['summary'], 'title' => $room->title, 'url' => route('rooms.show', $room, false)];
                RoomCommandReceipt::query()->create([
                    'room_id' => $room->id, 'user_id' => $owner->id, 'operation' => self::OPERATION,
                    'idempotency_key' => $previewId, 'request_hash' => $hash, 'command_id' => $previewId,
                    'response' => $result,
                ]);

                return $result;
            });
        } catch (Throwable $error) {
            foreach ($paths as $path) {
                try {
                    if (! Storage::disk('local')->delete($path)) {
                        report(new RuntimeException('Falha na limpeza de uma imagem da importação de campanha.'));
                    }
                } catch (Throwable $cleanupError) {
                    report($cleanupError);
                }
            }
            throw $error;
        }
    }

    private function insertRecords(array $archive, Room $room, User $owner, array &$paths): void
    {
        $campaign = $archive['campaign'];
        $ids = [];
        $privateFolders = [];
        foreach (CampaignArchiveRecords::schema() as $section => $definition) {
            [$model, , $references] = $definition;
            $actorField = $definition[3] ?? null;
            foreach ($campaign[$section] as $oldId => $row) {
                unset($row['id']);
                if (! isset($references['room_map_id'])) {
                    $row['room_id'] = $room->id;
                }
                if ($actorField !== null) {
                    $row[$actorField] = $owner->id;
                }
                foreach ($references as $field => $target) {
                    $row[$field] = $row[$field] === null ? null : $ids[ltrim($target, '?')][$row[$field]];
                }
                $row = match ($section) {
                    'folders' => [...$row, 'is_master_only' => (bool) $row['is_master_only'] ||
                        (bool) $row['private_scope'] || ($privateFolders[$row['parent_id']] ?? false)],
                    'assets' => $this->writeAsset($archive, $row, $oldId, $room, $paths, $privateFolders),
                    'characters' => $this->character($row),
                    'maps' => [...$row, 'fog_revealed' => array_map('intval', $row['fog_revealed'] ?? [])],
                    'documents' => [...$row, 'body' => $this->documentBody($row['body'] ?? '', $campaign['room']['id'], $room->id, $ids['assets'] ?? [])],
                    'macros' => [...$row, 'scope' => RoomMacro::SHARED_ROOM, 'scope_key' => 'room:'.$room->id,
                        'name_key' => CampaignArchiveRecords::macroNameKey($row['name']), 'body' => $row['body'] ?? ''],
                    'concentrations' => $this->portableConcentration($row),
                    'combat' => $this->remapCombat($row, $ids),
                    default => $row,
                };
                $newId = $model::query()->create($row)->getKey();
                $ids[$section][$oldId] = $newId;
                if ($section === 'folders') {
                    $privateFolders[$newId] = $row['is_master_only'];
                }
            }
        }
        $active = $campaign['room']['active_map_id'];
        if ($active !== null) {
            $room->update(['active_map_id' => $ids['maps'][$active]]);
        }
    }

    private function writeAsset(array $archive, array $row, int $id, Room $room, array &$paths, array $privateFolders): array
    {
        $key = 'assets/'.$id;
        $image = $archive['imageInfo'][$key];
        $path = "rooms/{$room->id}/library/".Str::uuid().'.'.$image['extension'];
        $paths[] = $path;
        if (! Storage::disk('local')->put($path, $archive['assets'][$key])) {
            throw new RuntimeException('Falha ao gravar imagem da campanha importada.');
        }
        unset($image['extension']);

        return [...$row, ...$image, 'path' => $path,
            'is_master_only' => (bool) $row['is_master_only'] || ($privateFolders[$row['folder_id']] ?? false)];
    }

    private function character(array $row): array
    {
        unset($row['needs_reassignment']);
        $row['notes'] ??= '';

        return $row;
    }

    private function documentBody(string $body, int $oldRoom, int $newRoom, array $assets): string
    {
        return preg_replace_callback(
            '~(?<![\w./:-])/mesas/'.$oldRoom.'/recursos/([1-9][0-9]*)(?![0-9])~u',
            static fn ($match) => isset($assets[$match[1]])
                ? route('maps.assets.show', [$newRoom, $assets[$match[1]]], false)
                : $match[0],
            $body,
        ) ?? $body;
    }

    private function portableConcentration(array $row): array
    {
        if (isset($row['effects']['spell_cast_id'])) {
            $row['visibility'] = 'masters';
        }
        $row['effects'] = array_diff_key($row['effects'], RoomCharacterConcentration::INTERNAL_EFFECT_KEYS);

        return $row;
    }

    private function remapCombat(array $row, array $ids): array
    {
        $participants = [];
        foreach ($row['participants'] as &$participant) {
            $oldId = $participant['id'];
            $participant['id'] = $participants[$oldId] = (string) Str::uuid();
            $participant['character_id'] = $ids['characters'][$participant['character_id']];
            $participant['token_id'] = $participant['token_id'] === null ? null : $ids['tokens'][$participant['token_id']];
        }
        unset($participant);
        $row['active_id'] = $participants[$row['active_id']] ?? null;

        return $row;
    }

    private function summary(array $campaign): array
    {
        $room = $campaign['room'];
        unset($campaign['room']);
        $needsReassignment = array_filter($campaign['characters'], static fn ($row) => $row['needs_reassignment']);

        return ['title' => $room['title'], 'system' => $room['system'], 'counts' => array_map('count', $campaign),
            'reassign' => array_values(array_column($needsReassignment, 'name'))];
    }
}
