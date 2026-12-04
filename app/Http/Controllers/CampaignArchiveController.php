<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\CampaignArchiveCodec;
use App\Services\CampaignArchives;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class CampaignArchiveController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Rooms/Import');
    }

    public function export(Request $request, Room $room, CampaignArchives $archives): BinaryFileResponse
    {
        Gate::authorize('administer', $room);
        $path = tempnam(sys_get_temp_dir(), 'freecast-campaign-');
        if ($path === false) {
            throw new RuntimeException('Não foi possível preparar o download.');
        }
        try {
            $archives->export($room, $request->user(), $path);
            clearstatcache(true, $path);

            return response()->download($path, 'freecast-campaign.zip', [
                'Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ])->deleteFileAfterSend();
        } catch (Throwable $error) {
            if (is_file($path)) {
                unlink($path);
            }
            throw $error;
        }
    }

    public function preview(Request $request, CampaignArchives $archives): JsonResponse
    {
        $data = $request->validate(['archive' => $this->fileRules()]);
        $file = $data['archive']->getPathname();
        $preview = $archives->prepare($file);
        $fingerprint = Crypt::encryptString(json_encode([
            'user' => $request->user()->id,
            'expires' => now()->addMinutes(30)->timestamp,
            'hash' => hash_file('sha256', $file),
            'id' => (string) Str::uuid(),
        ], JSON_THROW_ON_ERROR));

        return response()->json([...$preview['summary'], 'fingerprint' => $fingerprint])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, CampaignArchives $archives): JsonResponse
    {
        $data = $request->validate([
            'archive' => $this->fileRules(),
            'title' => ['required', 'string', 'max:80', 'not_regex:/\x00/'],
            'fingerprint' => ['required', 'string', 'max:1024'],
        ]);
        $file = $data['archive']->getPathname();
        $digest = hash_file('sha256', $file);
        try {
            $preview = json_decode(Crypt::decryptString($data['fingerprint']), true);
        } catch (DecryptException) {
            $preview = null;
        }
        if (! is_array($preview) || ! isset($preview['id'], $preview['hash'], $preview['expires']) ||
            ($preview['user'] ?? null) !== $request->user()->id || $preview['expires'] <= now()->timestamp ||
            $digest === false || ! hash_equals($preview['hash'], $digest)) {
            throw ValidationException::withMessages(['archive' => 'O arquivo foi alterado ou a prévia expirou. Gere outra prévia.']);
        }
        $archive = $archives->prepare($file);
        $hash = hash('sha256', $digest."\0".$data['title']);
        $result = $archives->import($archive, $request->user(), $data['title'], $preview['id'], $hash);

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    private function fileRules(): array
    {
        return ['required', 'file', 'max:'.(CampaignArchiveCodec::MAX_ARCHIVE_BYTES / 1024)];
    }
}
