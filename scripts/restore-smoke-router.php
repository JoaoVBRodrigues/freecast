<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

$root = dirname(__DIR__);
$database = getenv('DB_DATABASE') ?: '';
$media = realpath(getenv('FREECAST_PRIVATE_ROOT') ?: '.');
$nonce = getenv('FREECAST_RESTORE_NONCE') ?: '';

if (! preg_match('/\Afreecast_restore_c5_([a-f0-9]{32})\z/', $database, $target)
    || $media !== realpath($root.'/storage/app/testing/cycle5-restore-'.$target[1].'/restored')
    || $media === false || ! preg_match('/\A[a-f0-9]{32}\z/', $nonce)
    || getenv('APP_ENV') !== 'production' || getenv('FREECAST_TEST_RUNTIME') !== '0'
    || getenv('APP_URL') !== 'http://127.0.0.1:8016'
    || getenv('DB_CONNECTION') !== 'pgsql' || getenv('DB_URL') !== ''
    || getenv('DB_HOST') !== '127.0.0.1' || getenv('DB_PORT') !== '5434'
    || getenv('DB_USERNAME') !== 'freecast' || is_file($root.'/bootstrap/cache/config.php')) {
    http_response_code(503);
    exit(2);
}

if (PHP_SAPI === 'cli-server') {
    header('X-Freecast-Restore-Run: '.$nonce);

    return require $root.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
}

if (PHP_SAPI === 'apache2handler') {
    header('X-Freecast-Restore-Run: '.$nonce);

    return;
}

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('production')
    || ! hash_equals((string) getenv('APP_KEY'), (string) config('app.key'))
    || config('app.url') !== 'http://127.0.0.1:8016'
    || config('session.driver') !== 'file' || config('session.cookie') !== 'freecast_restore_smoke'
    || config('database.default') !== 'pgsql' || config('database.connections.pgsql.database') !== $database
    || config('database.connections.pgsql.host') !== '127.0.0.1' || (string) config('database.connections.pgsql.port') !== '5434'
    || realpath(config('filesystems.disks.local.root')) !== $media
    || DB::selectOne('select current_database() as name')->name !== $database) {
    exit(3);
}

$fixture = DB::table('room_map_objects as token')
    ->join('room_maps as map', 'map.id', '=', 'token.room_map_id')
    ->join('rooms as room', 'room.id', '=', 'map.room_id')
    ->join('users as owner', 'owner.id', '=', 'room.owner_id')
    ->join('room_characters as hero', 'hero.id', '=', 'token.character_id')
    ->join('room_assets as asset', 'asset.id', '=', 'token.room_asset_id')
    ->where('owner.email', 'mestre@freecast.test')
    ->where('room.title', 'like', 'Parte4A %')
    ->where('map.title', 'Campo 4A')
    ->where('hero.name', 'Aurora 4A')
    ->where('hero.notes', 'SEGREDO-PRIVADO-4A')
    ->where('hero.hp_current', 9)
    ->where('hero.hp_max', 20)
    ->where('asset.mime_type', 'image/png')
    ->orderByDesc('room.id')
    ->first(['room.id as room_id', 'map.id as map_id', 'asset.id as asset_id', 'asset.path']);

if (! $fixture) {
    exit(4);
}

$memberEmails = DB::table('room_memberships as membership')
    ->join('users as member', 'member.id', '=', 'membership.user_id')
    ->where('membership.room_id', $fixture->room_id)
    ->whereIn('member.email', ['mestre@freecast.test', 'jogador@freecast.test', 'convidada@freecast.test'])
    ->distinct()
    ->count('member.email');

if ($memberEmails !== 3) {
    exit(6);
}

$file = realpath($media.DIRECTORY_SEPARATOR.$fixture->path);
if ($file === false || ! str_starts_with($file, $media.DIRECTORY_SEPARATOR) || ! is_file($file)) {
    exit(5);
}

unset($fixture->path);
$fixture->sha256 = hash_file('sha256', $file);
echo json_encode($fixture, JSON_THROW_ON_ERROR);
