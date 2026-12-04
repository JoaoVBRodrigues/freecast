<?php

namespace App\Services;

use App\Models\RoomAsset;
use App\Models\RoomAssetFolder;
use App\Models\RoomCharacter;
use App\Models\RoomCharacterConcentration;
use App\Models\RoomCharacterCondition;
use App\Models\RoomCombat;
use App\Models\RoomDocument;
use App\Models\RoomLibraryReference;
use App\Models\RoomMacro;
use App\Models\RoomMap;
use App\Models\RoomMapDrawing;
use App\Models\RoomMapLayer;
use App\Models\RoomMapObject;
use App\Support\CharacterSheet;
use App\Support\StructuredMacro;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CampaignArchiveRecords
{
    public const ROOM = [
        'id' => 'required|integer|min:1',
        'title' => 'required|string|max:80',
        'system' => 'required|string|max:60',
        'description' => 'present|nullable|string|max:600',
        'active_map_id' => 'present|nullable|integer|min:1',
    ];

    // In insertion order. The third column maps references to archive collections.
    public static function schema(): array
    {
        $text = static fn (int $max) => "required|string|max:$max";
        $optionalText = static fn (int $max) => "present|nullable|string|max:$max";
        $number = 'required|integer|between:0,2147483647';
        $flag = 'required|boolean';
        $visibility = 'required|in:public,masters';
        $color = ['required', 'regex:/^#[0-9a-f]{6}$/i'];

        return [
            'folders' => [RoomAssetFolder::class, [
                'name' => $text(80), 'is_master_only' => $flag, 'private_scope' => 'present|nullable|boolean',
            ], ['parent_id' => '?folders']],
            'assets' => [RoomAsset::class, [
                'name' => $text(120), 'kind' => 'required|in:background,token', 'is_master_only' => $flag,
            ], ['folder_id' => '?folders'], 'uploaded_by'],
            'characters' => [RoomCharacter::class, [
                'name' => $text(100), 'notes' => $optionalText(20000), 'attributes' => 'present|array|max:40',
                'attributes.*' => 'required|array:name,value', 'attributes.*.name' => $text(60), 'attributes.*.value' => $text(200),
                'resources' => 'present|array|list|max:20', 'resources.*' => 'required|array:name,current,max,color,description,roll,rest,reset,reset_value',
                'resources.*.name' => $text(60), 'resources.*.current' => $number, 'resources.*.max' => $number,
                'resources.*.color' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'], 'resources.*.description' => 'nullable|string|max:2000',
                'resources.*.roll' => 'nullable|string|max:120', 'resources.*.rest' => 'in:none,short,long',
                'resources.*.reset' => 'in:none,full,half_up,half_down,fixed', 'resources.*.reset_value' => 'integer|between:0,1000000',
                'hp_current' => 'required|integer|between:-1000000,1000000', 'hp_max' => 'required|integer|between:0,1000000',
                'is_public' => $flag, 'is_npc' => $flag, 'needs_reassignment' => $flag, ...CharacterSheet::rules(),
            ], ['portrait_asset_id' => '?assets']],
            'maps' => [RoomMap::class, [
                'title' => $text(100), 'width' => 'required|integer|between:200,8000', 'height' => 'required|integer|between:200,8000',
                'cell_size' => 'required|integer|between:8,256', 'grid_color' => $color, 'grid_opacity' => 'required|numeric|between:0,1',
                'grid_enabled' => $flag, 'fog_enabled' => $flag, 'fog_revealed' => 'present|nullable|array|list',
                'fog_revealed.*' => $number, 'distance_scale' => 'required|numeric|between:0.001,1000000',
                'distance_unit' => $text(20), 'import_data' => 'present|nullable|array',
            ], ['background_asset_id' => '?assets'], 'created_by'],
            'layers' => [RoomMapLayer::class, [
                'type' => $text(24), 'name' => $text(80), 'sort_order' => 'required|integer|between:0,32767',
                'visible' => $flag, 'locked' => $flag, 'is_master_only' => $flag,
            ], ['room_map_id' => 'maps']],
            'tokens' => [RoomMapObject::class, [
                'name' => $text(120), 'x' => 'required|numeric|between:-1000000,1000000', 'y' => 'required|numeric|between:-1000000,1000000',
                'width' => 'required|integer|between:1,8192', 'height' => 'required|integer|between:1,8192',
                'rotation' => 'required|numeric|between:-3600,3600', 'z_index' => 'required|integer|between:-2147483648,2147483647',
                'visible' => $flag, 'locked' => $flag,
            ], ['room_map_id' => 'maps', 'room_map_layer_id' => 'layers', 'room_asset_id' => 'assets', 'character_id' => '?characters']],
            'drawings' => [RoomMapDrawing::class, [
                'kind' => 'required|in:line,rectangle,ellipse,freehand', 'color' => $color, 'stroke_width' => 'required|integer|between:1,255',
                'points' => 'required|array|list|min:2|max:256',
                'points.*' => 'required|array:x,y', 'points.*.x' => 'required|numeric|between:-1000000,1000000',
                'points.*.y' => 'required|numeric|between:-1000000,1000000',
            ], ['room_map_id' => 'maps'], 'created_by'],
            'documents' => [RoomDocument::class, [
                'title' => $text(120), 'body' => $optionalText(50000), 'private_scope' => $flag,
            ], ['folder_id' => '?folders'], 'author_id'],
            'references' => [RoomLibraryReference::class, [
                'label' => $optionalText(120), 'private_scope' => $flag, 'sort_order' => $number,
            ], ['folder_id' => '?folders', 'map_id' => '?maps', 'character_id' => '?characters'], 'author_id'],
            'macros' => [RoomMacro::class, ['name' => $text(40), ...StructuredMacro::rules()], []],
            'conditions' => [RoomCharacterCondition::class, [
                'key' => $text(40), 'name' => $text(100), 'kind' => $text(20), 'intensity' => $number,
                'source' => $optionalText(100), 'started_round' => $number, 'visibility' => $visibility,
                'duration_rounds' => 'present|nullable|integer|between:0,2147483647',
                'expires_round' => 'present|nullable|integer|between:0,2147483647',
                'effects' => 'present|array',
            ], ['room_character_id' => 'characters', 'origin_character_id' => '?characters'], 'author_id'],
            'concentrations' => [RoomCharacterConcentration::class, [
                'source_name' => $text(100), 'spell_name' => $optionalText(100), 'status' => 'required|in:active,pending,ended',
                'started_round' => $number, 'visibility' => $visibility, 'effects' => 'present|array',
            ], ['room_character_id' => 'characters']],
            'combat' => [RoomCombat::class, [
                'active' => $flag, 'round' => $number, 'active_id' => $optionalText(100),
                'participants' => 'present|array|list|max:500',
                'participants.*' => 'required|array:id,character_id,token_id,initiative,order',
                'participants.*.id' => 'required|uuid|distinct', 'participants.*.character_id' => 'required|integer|min:1',
                'participants.*.token_id' => 'present|nullable|integer|min:1',
                'participants.*.initiative' => 'required|integer|between:-1000000,1000000', 'participants.*.order' => $number,
            ], []],
        ];
    }

    public static function keys(array $rules, array $references = []): array
    {
        return ['id', ...array_filter(array_keys($rules), static fn (string $key) => ! str_contains($key, '.')), ...array_keys($references)];
    }

    public function validate(array $campaign): array
    {
        $propertyBudget = 250000;
        $this->validateStructure($campaign, $propertyBudget);
        $schema = self::schema();
        if (array_diff_key($campaign, ['room' => true, ...$schema])) {
            $this->invalid('O pacote contém coleções desconhecidas.');
        }
        if (! is_array($campaign['room'] ?? null)) {
            $this->invalid('Os dados da mesa estão ausentes.');
        }
        $this->validateRecord($campaign['room'], self::ROOM, 'mesa');
        $records = [];
        foreach ($schema as $section => [, $rules, $references]) {
            $list = $campaign[$section] ?? null;
            if (! is_array($list) || ! array_is_list($list) || count($list) > 4000) {
                $this->invalid("A coleção $section é inválida.");
            }
            $records[$section] = [];
            foreach ($list as $row) {
                if (! is_array($row)) {
                    $this->invalid("Registro inválido em $section.");
                }
                $this->validateRecord($row, $this->recordRules($rules, $references), $section);
                $id = (int) $row['id'];
                if (isset($records[$section][$id])) {
                    $this->invalid("Identificador duplicado em $section.");
                }
                foreach ($references as $field => $target) {
                    $row[$field] = $row[$field] === null ? null : (int) $row[$field];
                }
                $records[$section][$id] = $row;
            }
        }
        foreach ($schema as $section => [, , $references]) {
            foreach ($records[$section] as $row) {
                foreach ($references as $field => $target) {
                    $this->reference($records, ltrim($target, '?'), $row[$field], $section);
                }
            }
        }
        $this->reference($records, 'maps', $campaign['room']['active_map_id'], 'mesa');
        $records['folders'] = $this->sortFolders($records['folders']);
        $this->validateAssociations($records);

        return ['room' => $campaign['room'], ...$records];
    }

    private function recordRules(array $rules, array $references): array
    {
        $rules['id'] = self::ROOM['id'];
        foreach ($references as $field => $target) {
            $rules[$field] = str_starts_with($target, '?') ? 'present|nullable|integer|min:1' : self::ROOM['id'];
        }

        return $rules;
    }

    private function validateRecord(array $row, array $rules, string $section): void
    {
        if (array_diff_key($row, array_fill_keys(self::keys($rules), true))) {
            $this->invalid("O registro em $section contém campos desconhecidos.");
        }
        $validator = Validator::make($row, $rules);
        if ($validator->fails()) {
            $this->invalid("Registro inválido em $section. ".$validator->errors()->first());
        }
    }

    private function validateStructure(array $node, int &$remaining): void
    {
        $remaining -= count($node);
        if ($remaining < 0) {
            $this->invalid('O pacote contém propriedades demais.');
        }
        foreach ($node as $key => $value) {
            if ((is_string($value) && str_contains($value, "\0")) || (is_string($key) && str_contains($key, "\0"))) {
                $this->invalid('O pacote contém texto com caracteres inválidos.');
            }
            if (is_array($value)) {
                $this->validateStructure($value, $remaining);
            }
        }
    }

    private function sortFolders(array $pending): array
    {
        $ordered = [];
        while ($pending) {
            $previousCount = count($pending);
            foreach ($pending as $id => $row) {
                if ($row['parent_id'] === null || isset($ordered[$row['parent_id']])) {
                    $ordered[$id] = $row;
                    unset($pending[$id]);
                }
            }
            if (count($pending) === $previousCount) {
                $this->invalid('A estrutura de pastas contém um ciclo.');
            }
        }

        return $ordered;
    }

    private function validateAssociations(array $records): void
    {
        foreach ($records['maps'] as $map) {
            if ($map['import_data'] !== null) {
                $this->validateMapMetadata($map['import_data']);
            }
        }
        foreach ($records['tokens'] as $token) {
            if ((int) $records['layers'][$token['room_map_layer_id']]['room_map_id'] !== (int) $token['room_map_id']) {
                $this->invalid('Um token aponta para uma camada de outro mapa.');
            }
        }
        foreach ($records['references'] as $row) {
            if (($row['map_id'] === null) === ($row['character_id'] === null)) {
                $this->invalid('Uma referência da biblioteca deve apontar para um único item.');
            }
        }
        if (count($records['combat']) > 1) {
            $this->invalid('O pacote contém mais de um combate.');
        }
        foreach ($records['combat'] as $combat) {
            if ($combat['active_id'] !== null && ! in_array($combat['active_id'], array_column($combat['participants'], 'id'), true)) {
                $this->invalid('O turno ativo não aponta para um participante.');
            }
            foreach ($combat['participants'] as $participant) {
                $this->reference($records, 'characters', $participant['character_id'], 'combate');
                $this->reference($records, 'tokens', $participant['token_id'], 'combate');
            }
        }
        $this->unique($records['maps'], fn ($row) => $row['title']);
        $this->unique($records['layers'], fn ($row) => [$row['room_map_id'], $row['type']]);
        $this->unique($records['macros'], fn ($row) => self::macroNameKey($row['name']));
        $this->unique($records['conditions'], fn ($row) => [$row['room_character_id'], $row['key']]);
        $this->unique($records['concentrations'], fn ($row) => $row['room_character_id']);
        $this->unique(array_filter($records['references'], fn ($row) => $row['map_id'] !== null), fn ($row) => $row['map_id']);
        $this->unique(array_filter($records['references'], fn ($row) => $row['character_id'] !== null), fn ($row) => $row['character_id']);
    }

    private function validateMapMetadata(array $metadata): void
    {
        $counts = $metadata['counts'] ?? null;
        $warnings = $metadata['warnings'] ?? null;
        if (! is_array($counts) || ! is_array($warnings) || ! array_is_list($warnings) ||
            ($metadata['contract'] ?? null) !== 1 || ! is_int($counts['points'] ?? null)) {
            $this->invalid('O mapa contém metadados de importação incompletos.');
        }
        foreach (['walls', 'portals', 'lights'] as $kind) {
            if (! is_array($metadata[$kind] ?? null) || ! array_is_list($metadata[$kind]) ||
                ($counts[$kind] ?? null) !== count($metadata[$kind])) {
                $this->invalid('A geometria importada do mapa é inválida.');
            }
        }
        foreach ($warnings as $warning) {
            if (! is_string($warning)) {
                $this->invalid('O mapa contém avisos de importação inválidos.');
            }
        }
    }

    private function reference(array $records, string $section, mixed $id, string $origin): void
    {
        if ($id !== null && ! isset($records[$section][(int) $id])) {
            $this->invalid("Uma referência em $origin aponta para um item ausente em $section.");
        }
    }

    private function unique(array $rows, callable $key): void
    {
        $keys = array_map(static fn ($row) => json_encode($key($row), JSON_THROW_ON_ERROR), $rows);
        if (count(array_unique($keys)) !== count($rows)) {
            $this->invalid('O pacote contém registros que conflitam entre si.');
        }
    }

    public static function macroNameKey(string $name): string
    {
        return Str::upper(Str::ascii(preg_replace('/[ \/.]+/u', '', $name) ?? ''));
    }

    public function invalid(string $message): never
    {
        throw ValidationException::withMessages(['archive' => $message]);
    }
}
