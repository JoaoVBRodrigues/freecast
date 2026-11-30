<?php

namespace Tests\Performance;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Room;
use App\Models\RoomAsset;
use App\Models\RoomMembership;
use App\Models\User;
use App\Support\TestEnvironmentGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RoomBenchmarkTest extends TestCase
{
    private const MESSAGES = 10_000;

    private const ASSETS = 1_000;

    private const TOKENS = 100;

    private const WARMUP = 5;

    private const SAMPLES = 30;

    public function test_read_paths_on_a_larger_room(): void
    {
        $warmup = $this->countFromEnvironment('FREECAST_BENCH_WARMUP', self::WARMUP, 0, 20);
        $samples = $this->countFromEnvironment('FREECAST_BENCH_SAMPLES', self::SAMPLES, 3, 100);
        TestEnvironmentGuard::assert();
        DB::beginTransaction();

        try {
            $owner = User::factory()->create();
            $player = User::factory()->create();
            $room = Room::query()->create([
                'owner_id' => $owner->id,
                'title' => 'Mesa de benchmark',
                'system' => 'Sistema próprio',
                'is_public' => false,
            ]);
            $room->memberships()->create(['user_id' => $owner->id, 'role' => RoomMembership::ROLE_OWNER]);
            $room->memberships()->create(['user_id' => $player->id, 'role' => RoomMembership::ROLE_PLAYER]);
            $stamp = now();

            foreach (array_chunk(range(1, self::MESSAGES), 500) as $chunk) {
                DB::table('room_messages')->insert(array_map(fn (int $number) => [
                    'room_id' => $room->id,
                    'user_id' => $number % 2 === 0 ? $player->id : $owner->id,
                    'message_type' => 'public',
                    'body' => "Mensagem sintética $number. ".str_repeat('Texto para o histórico. ', 4),
                    'created_at' => $stamp,
                    'updated_at' => $stamp,
                ], $chunk));
            }

            foreach (array_chunk(range(1, self::ASSETS), 500) as $chunk) {
                DB::table('room_assets')->insert(array_map(fn (int $number) => [
                    'room_id' => $room->id,
                    'uploaded_by' => $owner->id,
                    'kind' => RoomAsset::KIND_TOKEN,
                    'name' => "Imagem $number",
                    'path' => "benchmark/image-$number.png",
                    'mime_type' => 'image/png',
                    'size' => 900,
                    'width' => 64,
                    'height' => 64,
                    'created_at' => $stamp,
                    'updated_at' => $stamp,
                ], $chunk));
            }

            $asset = $room->assets()->firstOrFail();
            $map = $room->maps()->create([
                'created_by' => $owner->id,
                'title' => 'Cena de benchmark',
                'width' => 4096,
                'height' => 4096,
                'cell_size' => 64,
            ]);
            $layer = $map->layers()->create(['type' => 'tokens', 'name' => 'Tokens', 'sort_order' => 2]);
            $this->assertSame(self::MESSAGES, $room->messages()->count());
            DB::table('room_map_objects')->insert(array_map(fn (int $index) => [
                'room_map_id' => $map->id,
                'room_map_layer_id' => $layer->id,
                'room_asset_id' => $asset->id,
                'assigned_user_id' => $index % 2 === 0 ? $player->id : null,
                'name' => "Token $index",
                'x' => 64 * ($index % 10),
                'y' => 64 * intdiv($index, 10),
                'width' => 64,
                'height' => 64,
                'z_index' => $index,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ], range(0, self::TOKENS - 1)));

            $this->actingAs($player);
            $historyUrl = route('rooms.messages.history', ['room' => $room, 'limit' => 50]);
            $before = $room->messages()->orderBy('id')->offset(intdiv(self::MESSAGES, 2))->value('id');
            $mapUrl = route('maps.show', [$room, $map]);
            $libraryUrl = route('maps.index', $room);
            $inertia = [
                'X-Inertia' => 'true',
                'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(Request::create($mapUrl)) ?? '',
            ];

            fprintf(STDOUT, "\nBenchmark | %s | PHP %s | PostgreSQL %s | %d aquecimentos | %d amostras\n",
                PHP_OS_FAMILY, PHP_VERSION, DB::selectOne('show server_version')->server_version, $warmup, $samples,
            );
            $this->measure('Chat, mensagens recentes', fn () => $this->getJson($historyUrl), ['messages' => 50], $warmup, $samples);
            $this->measure('Chat, cursor intermediário', fn () => $this->getJson("$historyUrl&before=$before"), ['messages' => 50], $warmup, $samples);
            $this->measure('Biblioteca, 1.000 imagens', fn () => $this->getJson($libraryUrl, $inertia), ['props.assets' => self::ASSETS], $warmup, $samples);
            $this->measure('Cena, 100 tokens e 1.000 imagens', fn () => $this->getJson($mapUrl, $inertia), [
                'props.layers.0.objects' => self::TOKENS,
                'props.assets' => self::ASSETS,
            ], $warmup, $samples);
        } finally {
            DB::rollBack();
        }
    }

    /** @param callable(): TestResponse $request */
    private function measure(string $name, callable $request, array $expectedCounts, int $warmup, int $samples): void
    {
        $connection = DB::connection();
        $connection->flushQueryLog();
        $connection->enableQueryLog();
        try {
            $bytes = strlen($request()->assertOk()->getContent());
            $queries = count($connection->getQueryLog());
        } finally {
            $connection->disableQueryLog();
            $connection->flushQueryLog();
        }
        fprintf(STDOUT, "%s | %d B | %d consultas\n", $name, $bytes, $queries);

        for ($i = 0; $i < $warmup; $i++) {
            $request()->assertOk();
        }

        $timings = [];
        for ($i = 0; $i < $samples; $i++) {
            $start = hrtime(true);
            $response = $request();
            $timings[] = (hrtime(true) - $start) / 1_000_000;
            $response->assertOk();
            foreach ($expectedCounts as $path => $count) {
                $response->assertJsonCount($count, $path);
            }
        }
        sort($timings, SORT_NUMERIC);

        fprintf(STDOUT, "%s | p50 %.2f ms | p95 %.2f ms | maior %.2f ms\n",
            $name, $timings[(int) ceil($samples * 0.50) - 1], $timings[(int) ceil($samples * 0.95) - 1], max($timings),
        );
    }

    private function countFromEnvironment(string $name, int $default, int $min, int $max): int
    {
        $value = getenv($name);
        if ($value === false) {
            return $default;
        }

        $count = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        $this->assertNotFalse($count, "$name deve ser um inteiro entre $min e $max.");

        return $count;
    }
}
