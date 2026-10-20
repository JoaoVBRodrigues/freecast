<?php

namespace Tests\Feature;

use App\Models\{Room, RoomCharacter, RoomCommandReceipt, RoomEvent, User};
use App\Support\CharacterSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CharacterSheetTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        [$owner, $player, $other] = User::factory()->count(3)->create()->all();
        $room = Room::create(['owner_id' => $owner->id, 'title' => 'Ficha sintética', 'system' => 'D&D', 'is_public' => true]);
        foreach ([[$owner, 'owner'], [$player, 'player'], [$other, 'player']] as [$user, $role]) {
            $room->memberships()->create(['user_id' => $user->id, 'role' => $role]);
        }

        return [$owner, $player, $other, $room];
    }

    private function sheet(): array
    {
        return [
            'template' => 'dnd5',
            'identity' => ['class_level' => 'Mago 3', 'player_name' => 'Pessoa sintética', 'initiative' => -2, 'temp_hp' => 3, 'inspiration' => true, 'death_successes' => 1, 'death_failures' => 2],
            'abilities' => ['strength' => 8, 'intelligence' => 16],
            'saving_throws' => ['strength' => ['modifier' => -1, 'proficient' => false]],
            'skills' => [['name' => 'Arcanismo', 'modifier' => 5, 'proficient' => true]],
            'traits' => ['appearance' => 'SIGILO-FICHA-VIDEO', 'history' => '<script>texto, não execução</script>', 'ideals' => 'Ideais próprios'],
            'equipment' => [['name' => 'Cajado sintético', 'weight' => 2, 'properties' => 'Versátil', 'range' => '1,5 m', 'attack' => '+2', 'damage' => '1d6', 'type' => 'Impacto', 'ammunition' => 0, 'quantity' => 1]],
            'defenses' => [['name' => 'Manto', 'weight' => 1, 'type' => 'Tecido', 'active' => true, 'armor_class' => 12, 'disadvantage' => false, 'properties' => 'Sem regra automática']],
            'attack_options' => ['critical_range' => 19, 'critical_extra_dice' => 1, 'reroll_ones' => true],
            'inventory' => ['text' => 'Equipamento pessoal', 'gold' => 12, 'load' => 4, 'capacity' => 80],
            'spellcasting' => ['class' => 'Mago', 'ability' => 'intelligence', 'dc' => 13, 'dc_bonus' => -1, 'attack_bonus' => 5, 'sp_ki' => 0, 'extra_attack' => 0],
            'spell_slots' => [['level' => 1, 'total' => 4, 'spent' => 1], ['level' => 2, 'total' => 2, 'spent' => 0]],
            'spells' => [['name' => 'Luz sintética', 'level' => 0, 'prepared' => true, 'casting_time' => 'Ação', 'range' => 'Toque', 'components' => 'V, M', 'duration' => '1 hora', 'attack' => '', 'save' => '', 'damage' => '', 'description' => 'Descrição sintética']],
        ];
    }

    private function command(User $user, Room $room, array $input)
    {
        return $this->actingAs($user)->postJson(route('characters.command', $room), ['idempotency_key' => (string) Str::uuid(), ...$input]);
    }

    private function canonical(array $value): array
    {
        foreach ($value as &$item) if (is_array($item)) $item = $this->canonical($item);
        unset($item);
        if (! array_is_list($value)) ksort($value);
        return $value;
    }

    public function test_all_sections_persist_with_private_projection_and_current_assignment(): void
    {
        [$owner, $player, $other, $room] = $this->fixture();
        $sheet = $this->sheet();
        $resource = ['name' => 'Foco', 'current' => 2, 'max' => 3, 'color' => '#11aabb', 'description' => 'SIGILO-CONTADOR', 'roll' => '1d6+2', 'rest' => 'long', 'reset' => 'fixed', 'reset_value' => 2];
        $created = $this->command($owner, $room, ['action' => 'create', 'name' => 'Heroína sintética', 'sheet_data' => $sheet, 'resources' => [$resource], 'notes' => 'Nota privada', 'hp_current' => 7, 'hp_max' => 10, 'is_public' => true, 'assigned_user_id' => $player->id])
            ->assertOk()->assertJsonMissingPath('sheet_data')->json();
        $id = $created['characterId'];
        $expected = CharacterSheet::normalize($sheet);
        $this->assertSame($this->canonical($expected), $this->canonical(RoomCharacter::findOrFail($id)->sheet_data));
        $this->assertArrayNotHasKey('sheet_data', RoomCharacter::findOrFail($id)->toArray());
        foreach ([$owner, $player] as $user) {
            $this->actingAs($user)->getJson(route('characters.index', $room))->assertOk()
                ->assertJsonPath('characters.0.sheet_data', fn ($actual) => $this->canonical($actual) === $this->canonical($expected))
                ->assertJsonPath('characters.0.resources.0', $resource)
                ->assertJsonPath('characters.0.notes', 'Nota privada');
        }
        $this->actingAs($other)->getJson(route('characters.index', $room))->assertOk()
            ->assertJsonPath('characters.0.name', 'Heroína sintética')->assertJsonPath('characters.0.hp_current', 7)
            ->assertJsonMissingPath('characters.0.sheet_data')->assertJsonMissingPath('characters.0.resources')
            ->assertDontSee('SIGILO')->assertDontSee('Mago');
        foreach ([$owner, $player, $other] as $user) {
            $this->actingAs($user)->getJson(route('rooms.events', $room))->assertOk()->assertDontSee('SIGILO')->assertDontSee('sheet_data');
        }
        $this->assertStringNotContainsString('SIGILO', RoomEvent::query()->pluck('payload')->toJson());
        $this->assertStringNotContainsString('sheet_data', RoomCommandReceipt::query()->pluck('response')->toJson());

        $sheet['inventory']['gold'] = 9;
        $sheet['spells'][0]['description'] = 'Editado pelo jogador';
        $update = ['action' => 'update', 'character_id' => $id, 'expected_revision' => 1, 'sheet_data' => $sheet, 'idempotency_key' => (string) Str::uuid()];
        $this->command($other, $room, $update)->assertForbidden();
        $this->command($player, $room, $update)->assertOk()->assertJsonPath('revision', 2);
        $this->command($player, $room, $update)->assertOk()->assertJsonPath('replayed', true)->assertDontSee('sheet_data');
        $this->assertSame(2, RoomCharacter::findOrFail($id)->revision);
        $this->command($player, $room, [...$update, 'notes' => 'changed'])->assertConflict();
        $this->command($player, $room, [...$update, 'idempotency_key' => (string) Str::uuid()])->assertConflict();
        $this->actingAs($player)->getJson(route('characters.index', $room))
            ->assertJsonPath('characters.0.sheet_data.inventory.gold', 9)
            ->assertJsonPath('characters.0.sheet_data.spells.0.description', 'Editado pelo jogador');
        $this->command($owner, $room, ['action' => 'update', 'character_id' => $id, 'expected_revision' => 2, 'assigned_user_id' => $other->id])->assertOk();
        $this->actingAs($player)->getJson(route('characters.index', $room))->assertJsonMissingPath('characters.0.sheet_data')->assertJsonPath('characters.0.can_edit', false);
        $this->command($player, $room, [...$update, 'expected_revision' => 3, 'idempotency_key' => (string) Str::uuid()])->assertForbidden();
        // Old receipts remain metadata-only; replay never returns private data or restores permission.
        $this->command($player, $room, $update)->assertOk()->assertDontSee('SIGILO')->assertJsonMissingPath('sheet_data');
        $this->actingAs($other)->getJson(route('characters.index', $room))->assertJsonPath('characters.0.sheet_data.inventory.gold', 9);
    }

    public function test_nested_validation_refuses_unknown_unbounded_and_inconsistent_data_before_writes(): void
    {
        [$owner, , , $room] = $this->fixture();
        $invalid = [
            ['template' => 'lua'], ['identity' => ['race' => 'X']],
            ['template' => 'dnd5', 'script' => 'return 1'],
            ['template' => 'dnd5', 'identity' => ['secret_unknown' => true]],
            ['template' => 'dnd5', 'abilities' => ['strength' => 31]],
            ['template' => 'dnd5', 'identity' => ['death_failures' => 4]],
            ['template' => 'dnd5', 'inventory' => ['gold' => -1]],
            ['template' => 'dnd5', 'saving_throws' => ['strength' => ['script' => 'x']]],
            ['template' => 'dnd5', 'equipment' => [['name' => 'X', 'script' => 'x']]],
            ['template' => 'dnd5', 'skills' => ['arbitrary' => ['name' => 'X']]],
            ['template' => 'dnd5', 'spells' => array_fill(0, 201, ['name' => 'X', 'level' => 0])],
            ['template' => 'dnd5', 'spells' => [['name' => 'X', 'level' => 10]]],
            ['template' => 'dnd5', 'spells' => [['name' => 'X', 'level' => 0, 'description' => str_repeat('x', 8001)]]],
            ['template' => 'dnd5', 'spell_slots' => [['level' => 1, 'total' => 2, 'spent' => 3]]],
            ['template' => 'dnd5', 'spell_slots' => [['level' => 1, 'total' => 2, 'spent' => 0], ['level' => '1', 'total' => 2, 'spent' => 0]]],
            ['template' => 'dnd5', 'traits' => array_fill_keys(['appearance', 'personality', 'ideals', 'bonds', 'flaws', 'proficiencies', 'class_features', 'racial_traits', 'feats', 'allies', 'history'], str_repeat('x', 12000))],
        ];
        foreach ($invalid as $sheet) {
            $this->command($owner, $room, ['action' => 'create', 'name' => 'Recusado', 'sheet_data' => $sheet])->assertUnprocessable();
        }
        foreach ([['reset' => 'fixed'], ['reset' => 'full', 'reset_value' => 1], ['color' => 'javascript:bad'], ['rest' => 'script'], ['reset' => 'script'], ['roll' => str_repeat('x', 121)]] as $extra) {
            $this->command($owner, $room, ['action' => 'create', 'name' => 'Recusado', 'resources' => [['name' => 'X', 'current' => 1, 'max' => 2, ...$extra]]])->assertUnprocessable();
        }
        $this->assertDatabaseCount('room_characters', 0);
        $this->assertDatabaseCount('room_command_receipts', 0);
        $this->assertDatabaseCount('room_events', 0);
    }

    public function test_generic_characters_are_not_converted_and_template_is_explicit_and_replaceable(): void
    {
        [$owner, , , $room] = $this->fixture();
        $id = $this->command($owner, $room, ['action' => 'create', 'name' => 'Genérico', 'resources' => [['name' => 'Mana', 'current' => 1, 'max' => 2]]])->assertOk()->json('characterId');
        $this->assertSame('object', DB::table('room_characters')->where('id', $id)->selectRaw('jsonb_typeof(sheet_data) AS type')->first()->type);
        $this->actingAs($owner)->getJson(route('characters.index', $room))->assertJsonPath('characters.0.sheet_data', []);
        $this->command($owner, $room, ['action' => 'update', 'character_id' => $id, 'expected_revision' => 1, 'sheet_data' => ['template' => 'dnd5']])->assertOk();
        $this->assertSame($this->canonical(CharacterSheet::defaults()), $this->canonical(RoomCharacter::findOrFail($id)->sheet_data));
        $this->command($owner, $room, ['action' => 'update', 'character_id' => $id, 'expected_revision' => 2, 'hp_max' => 4])->assertOk();
        $this->assertSame($this->canonical(CharacterSheet::defaults()), $this->canonical(RoomCharacter::findOrFail($id)->sheet_data));
        $this->command($owner, $room, ['action' => 'update', 'character_id' => $id, 'expected_revision' => 3, 'sheet_data' => []])->assertOk();
        $this->assertSame([], RoomCharacter::findOrFail($id)->sheet_data);
        $this->assertSame('object', DB::table('room_characters')->where('id', $id)->selectRaw('jsonb_typeof(sheet_data) AS type')->first()->type);
        $this->assertSame([['name' => 'Mana', 'current' => 1, 'max' => 2]], RoomCharacter::findOrFail($id)->resources);
    }
}
