<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomCharacter;
use App\Models\User;
use App\Support\Dnd2024;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StructuredMacroTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        [$owner, $player, $observer] = User::factory()->count(3)->create()->all();
        $room = Room::create(['owner_id' => $owner->id, 'title' => 'Macros sintéticas', 'system' => 'D&D', 'is_public' => true]);
        foreach ([[$owner, 'owner'], [$player, 'player'], [$observer, 'player']] as [$user, $role]) {
            $room->memberships()->create(['user_id' => $user->id, 'role' => $role]);
        }
        $sheet = RoomCharacter::create([
            'room_id' => $room->id, 'assigned_user_id' => $player->id, 'name' => 'Batedora reservada',
            'sheet_data' => [
                'template' => Dnd2024::TEMPLATE, 'abilities' => ['wisdom' => 16],
                'rules_2024' => ['skills' => ['perception' => 'proficient']],
            ],
        ]);

        return [$owner, $player, $observer, $room, $sheet];
    }

    private function definition(): array
    {
        return ['version' => 1, 'steps' => [
            ['type' => 'message', 'text' => 'O grupo verifica o caminho.'],
            ['type' => 'roll', 'expression' => '7+2'],
            ['type' => 'sheet-check', 'kind' => 'skill', 'key' => 'perception'],
        ]];
    }

    private function key(): array
    {
        return ['idempotency_key' => (string) Str::uuid()];
    }

    public function test_structured_macro_runs_in_order_with_active_sheet_and_private_card(): void
    {
        [$owner, $player, $observer, $room, $sheet] = $this->fixture();
        $room->memberships()->where('user_id', $player->id)->update(['active_character_id' => $sheet->id]);
        $definition = $this->definition();
        $macro = $this->actingAs($owner)->postJson(route('rooms.macros.store', $room), [
            ...$this->key(), 'scope' => 'shared_room', 'name' => 'Vigiar', 'definition' => $definition,
        ])->assertCreated()->json('macroId');
        $this->getJson(route('rooms.events', $room))->assertJsonPath('events.0.payload.definition', $definition);
        $this->actingAs($player)->get(route('rooms.show', $room))->assertInertia(fn ($page) => $page
            ->where('macros.0.definition', $definition));

        $url = route('rooms.macros.execute', [$room, $macro]);
        $command = [...$this->key(), 'expected_revision' => 1];
        $response = $this->postJson($url, $command)->assertOk()->assertJsonPath('actions.0.type', 'message')
            ->assertJsonPath('actions.1.type', 'roll')->assertJsonPath('actions.2.type', 'sheet-check');
        $cardId = (string) $response->json('actions.2.id');
        $this->postJson($url, $command)->assertOk()->assertJsonPath('replayed', true);
        $this->assertDatabaseCount('room_messages', 1);
        $this->assertDatabaseCount('dice_rolls', 2);
        $this->assertDatabaseHas('dice_rolls', ['id' => $cardId, 'roll_index' => 1, 'expression' => '1d20+5']);
        foreach ([$owner, $player] as $user) {
            $replay = $this->actingAs($user)->getJson(route('rooms.events', $room))->assertOk()->json('events');
            $card = collect($replay)->firstWhere('entityId', $cardId);
            $this->assertSame($sheet->name, $card['payload']['character_name']);
            $this->assertSame('Percepção', $card['payload']['purpose']);
        }
        $this->actingAs($observer)->getJson(route('rooms.events', $room))->assertOk()
            ->assertDontSee($sheet->name)->assertDontSee('1d20+5')->assertSee('O grupo verifica o caminho.');
        $this->postJson($url, [...$this->key(), 'character_id' => $sheet->id])->assertForbidden();
        $this->actingAs($player)->postJson($url, [...$this->key(), 'expected_revision' => 2])->assertConflict();
        $this->assertDatabaseCount('room_messages', 1);
        $this->assertDatabaseCount('dice_rolls', 2);

        $this->postJson(route('rooms.messages.store', $room), [
            ...$this->key(), 'body' => 'Vigiar', 'persona_character_id' => $sheet->id,
        ])->assertOk()->assertJsonPath('actions.2.type', 'sheet-check');
    }

    public function test_invalid_steps_and_failed_execution_leave_no_partial_results(): void
    {
        [$owner, $player, $observer, $room, $sheet] = $this->fixture();
        $base = ['scope' => 'personal_room', 'name' => 'Verificar', ...$this->key()];
        $url = route('rooms.macros.store', $room);
        $this->actingAs($player)->postJson($url, [...$base, 'definition' => [
            'version' => 1, 'steps' => [['type' => 'roll', 'expression' => '1d7']],
        ]])->assertUnprocessable()->assertJsonValidationErrors('definition.steps.0');
        $this->postJson($url, [...$base, 'definition' => [
            'version' => 1, 'steps' => [['type' => 'message', 'text' => 'Fala', 'commands' => []]],
        ]])->assertUnprocessable()->assertJsonValidationErrors('definition.steps.0');
        $this->postJson($url, [...$base, 'body' => 'Texto', 'definition' => []])
            ->assertUnprocessable()->assertJsonValidationErrors('definition');
        $this->assertDatabaseCount('room_macros', 0);

        $macro = $this->postJson($url, [...$base, 'definition' => $this->definition()])->assertCreated()->json('macroId');
        $sheet->update(['sheet_data' => ['template' => 'generic']]);
        $this->postJson(route('rooms.macros.execute', [$room, $macro]), [
            ...$this->key(), 'character_id' => $sheet->id,
        ])->assertUnprocessable();
        $this->assertDatabaseCount('room_messages', 0);
        $this->assertDatabaseCount('dice_rolls', 0);
        $this->assertDatabaseCount('room_events', 1);
        $edit = [...$this->key(), 'name' => 'Verificar', 'body' => "Texto legado\n/r 4+2", 'expected_revision' => 1];
        $this->actingAs($observer)->patchJson(route('rooms.macros.update', [$room, $macro]), $edit)->assertNotFound();
        $this->deleteJson(route('rooms.macros.destroy', [$room, $macro]), $edit)->assertNotFound();
        $this->actingAs($player)->patchJson(route('rooms.macros.update', [$room, $macro]), $edit)->assertOk()->assertJsonPath('revision', 2);
        $this->patchJson(route('rooms.macros.update', [$room, $macro]), $edit)->assertOk()->assertJsonPath('replayed', true);
        $this->postJson(route('rooms.macros.execute', [$room, $macro]), $this->key())->assertOk()
            ->assertJsonPath('actions.0.type', 'message')->assertJsonPath('actions.1.type', 'roll');
    }
}
