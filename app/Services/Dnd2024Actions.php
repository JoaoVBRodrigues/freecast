<?php

namespace App\Services;

use App\Models\Room;
use App\Models\RoomCharacter;
use App\Models\User;
use App\Support\Dnd2024;
use App\Support\Dnd2024Recovery;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class Dnd2024Actions
{
    public const HEALTH = ['damage', 'heal', 'temporary-hp', 'apply-roll-damage', 'apply-spell-effect', 'undo-health'];

    public const RECOVERY = ['short-rest', 'long-rest', 'spend-resource', 'cast-spell'];

    public function __construct(private RoomSyncService $sync, private DiceExpression $dice, private SpellEffects $spells) {}

    public function changeHealth(Room $room, User $actor, RoomCharacter $character, array $input, string $commandId, string $key): array
    {
        $sheet = $this->sheet($character);
        $before = ['hp' => $character->hp_current, 'temporary' => $sheet['identity']['temp_hp'] ?? 0];
        $action = $input['action'];
        $parts = null;
        $reverted = null;
        $rollId = null;
        $spell = null;
        $concentrationChange = null;
        $type = $input['damage_type'] ?? null;
        $amount = (int) ($input['amount'] ?? 0);

        if ($action === 'undo-health') {
            Gate::forUser($actor)->authorize('manage', $room);
            $latest = $room->events()->where('audience', 'masters')->where('event_type', 'characters.health.changed')
                ->where('entity_id', (string) $character->id)->where('entity_revision', $character->revision)->first();
            if (! $latest || $latest->payload['payload']['action'] === 'undo-health') {
                throw new ConflictHttpException('A última ação de PV não pode ser revertida nesta revisão.');
            }
            $after = $latest->payload['payload']['before'];
            if (isset($latest->payload['payload']['concentration_change'])) {
                $this->spells->undoDamage($room, $character, $latest->payload['payload']['concentration_change']);
            }
            $reverted = $latest->id;
        } elseif ($action === 'apply-roll-damage') {
            Gate::forUser($actor)->authorize('manage', $room);
            $rollId = (int) $input['damage_roll_id'];
            $entry = $room->events()->where('audience', 'masters')->where('event_type', 'dice.rolled')
                ->where('entity_id', (string) $rollId)->firstOrFail();
            $damage = $entry->payload['payload'];
            abort_unless(($damage['roll_kind'] ?? '') === 'damage', 422, 'O cartão selecionado não contém dano de arma.');
            $alreadyApplied = $room->events()->where('audience', 'masters')->where('event_type', 'characters.health.changed')
                ->where('entity_id', (string) $character->id)->whereRaw("payload->'payload'->>'damage_roll_id' = ?", [(string) $rollId])->exists();
            abort_if($alreadyApplied, 409, 'O dano deste cartão já foi aplicado ao alvo.');
            $type = $damage['damage_type'];
            $amount = (int) $damage['total'];
            $after = Dnd2024::health($sheet, $before['hp'], $character->hp_max, 'damage', $amount, $type);
        } elseif ($action === 'apply-spell-effect') {
            $spell = $this->spells->resolve($room, $actor, $character, $input['spell_cast_id']);
            $amount = $spell['amount'];
            $type = $spell['damage_type'];
            $after = Dnd2024::health($sheet, $before['hp'], $character->hp_max, $spell['action'], $amount, $type);
        } elseif ($action === 'damage' && isset($input['damage_parts'])) {
            $parts = $input['damage_parts'];
            $after = Dnd2024::damage($sheet, $before['hp'], $parts);
        } else {
            $after = Dnd2024::health($sheet, $before['hp'], $character->hp_max, $action, $amount, $type);
        }

        $sheet['identity']['temp_hp'] = $after['temporary'];
        $character->update(['sheet_data' => $sheet, 'hp_current' => $after['hp'], 'revision' => $character->revision + 1]);
        if (in_array($action, ['damage', 'apply-roll-damage'], true) || ($spell['action'] ?? null) === 'damage') {
            $concentrationChange = $this->spells->afterDamage($room, $character, $after['adjusted'], $commandId);
        }
        $this->record($room, $actor, $character, 'characters.health.changed', $commandId, $key, [
            'action' => $action, 'amount' => $amount, 'damage_type' => $type, 'damage_parts' => $parts,
            'damage_roll_id' => $rollId, 'reverted_event_id' => $reverted, 'before' => $before, 'after' => $after,
            ...($concentrationChange === null ? [] : ['concentration_change' => $concentrationChange]),
            ...($spell === null ? [] : ['spell_cast_id' => $input['spell_cast_id'], 'spell' => $spell]),
        ]);

        return ['characterId' => $character->id, 'revision' => $character->revision, 'summary' => $after, ...($spell === null ? [] : ['spell' => $spell])];
    }

    public function recover(Room $room, User $actor, RoomCharacter $character, array $input, string $commandId, string $key): array
    {
        if ($input['override'] ?? false) {
            Gate::forUser($actor)->authorize('manage', $room);
        }
        $result = Dnd2024Recovery::command(
            $this->sheet($character), $character->resources ?? [], $character->hp_current, $character->hp_max,
            $input['action'], $input, $this->dice,
        );
        $character->update([
            'sheet_data' => $result['sheet_data'], 'resources' => $result['resources'],
            'hp_current' => $result['hp_current'], 'revision' => $character->revision + 1,
        ]);
        if ($input['action'] === 'cast-spell') {
            $this->spells->cast($room, $actor, $character, $result['sheet_data']['spells'][$input['spell_index']], $result['summary'], $commandId, $key);
        }
        $this->record($room, $actor, $character, 'characters.resources.changed', $commandId, $key, [
            'action' => $input['action'], 'summary' => $result['summary'],
        ]);

        return ['characterId' => $character->id, 'revision' => $character->revision, 'summary' => $result['summary']];
    }

    private function sheet(RoomCharacter $character): array
    {
        $sheet = $character->sheet_data;
        abort_unless(($sheet['template'] ?? null) === Dnd2024::TEMPLATE, 422, 'Escolha uma ficha D&D 2024.');

        return $sheet;
    }

    private function record(Room $room, User $actor, RoomCharacter $character, string $event, string $commandId, string $key, array $detail): void
    {
        $this->sync->record($room, 'masters', $event, (string) $character->id, $character->revision, $commandId, $key, [
            'actor_id' => $actor->id, ...$detail,
        ]);
        $this->sync->record($room, 'room', 'characters.changed', null, null, $commandId, $key, []);
    }
}
