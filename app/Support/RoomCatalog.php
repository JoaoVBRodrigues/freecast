<?php

namespace App\Support;

use App\Models\Room;
use App\Models\RoomVisit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Personal lists never widen the public catalogue's audience. */
class RoomCatalog
{
    public const SECTIONS = ['online', 'recentes', 'favoritas', 'minhas', 'participo'];

    public static function query(User $user, string $section, string $search = ''): Builder
    {
        $query = Room::query();
        if ($section === 'online') {
            // This legacy label means public discovery, not live presence.
            $query->where('is_public', true);
        } else {
            $query->where(fn (Builder $accessible) => $accessible
                ->where('is_public', true)
                ->orWhere('owner_id', $user->id)
                ->orWhereHas('memberships', fn (Builder $member) => $member->where('user_id', $user->id)));

            match ($section) {
                'minhas' => $query->where('owner_id', $user->id),
                'participo' => $query->where('owner_id', '!=', $user->id)
                    ->whereHas('memberships', fn (Builder $member) => $member->where('user_id', $user->id)),
                'favoritas' => $query->whereHas('favorites', fn (Builder $favorite) => $favorite->where('user_id', $user->id)),
                'recentes' => $query->whereHas('visits', fn (Builder $visit) => $visit->where('user_id', $user->id)),
                default => throw new \InvalidArgumentException('Unknown room section.'),
            };
        }

        if ($search !== '') {
            // Treat LIKE metacharacters as literal search text, with bound parameters.
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(fn (Builder $term) => $term
                ->where('title', 'ilike', $pattern)->orWhere('system', 'ilike', $pattern));
        }

        return $query;
    }

    public static function ordered(Builder $query, User $user, string $section): Builder
    {
        if ($section === 'recentes') {
            $query->orderByDesc(RoomVisit::query()->select('seen_at')
                ->whereColumn('room_id', 'rooms.id')->where('user_id', $user->id)->limit(1));
        }

        return $query->orderByDesc('rooms.id');
    }

    public static function counts(User $user, string $search = ''): array
    {
        $counts = [];
        foreach (self::SECTIONS as $section) {
            $counts[$section] = self::query($user, $section, $search)->count();
        }

        return $counts;
    }

    public static function cardRelations(User $user): array
    {
        return [
            'owner:id,name',
            'memberships' => fn ($query) => $query->where('user_id', $user->id),
            'favorites' => fn ($query) => $query->where('user_id', $user->id),
        ];
    }
}
