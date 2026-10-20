<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Support\RoomCardData;
use App\Support\RoomCatalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $roomCardRelations = RoomCatalog::cardRelations($user);
        $cards = fn (string $section) => RoomCatalog::ordered(RoomCatalog::query($user, $section), $user, $section)
            ->with($roomCardRelations)->withCount('members')->limit(3)->get()
            ->map(fn (Room $room) => RoomCardData::from($room, $user))->values();

        $featured = Room::query()
            ->where('is_public', true)
            ->with($roomCardRelations)
            ->withCount('members')
            ->latest()
            ->first();

        return Inertia::render('Home', [
            'featured' => $featured ? RoomCardData::from($featured, $user) : null,
            'recent' => $cards('recentes'),
            'favorites' => $cards('favoritas'),
            'owned' => $cards('minhas'),
            'counts' => RoomCatalog::counts($user),
        ]);
    }
}
