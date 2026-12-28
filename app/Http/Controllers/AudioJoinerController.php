<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Process\Process;
use Throwable;

final class AudioJoinerController extends Controller
{
    private const MAX_BYTES = 100 * 1024 * 1024;

    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'audio' => ['required', 'array', 'min:2', 'max:10'],
            'audio.*' => ['required', 'file', 'mimes:mp3,wav,m4a,aac,flac,ogg,wma,alac,aiff', 'max:102400'],
            'crossfade' => ['nullable', 'numeric', 'min:0', 'max:5'],
        ]);

        $root = storage_path('app/private/audio-joiner');
        File::ensureDirectoryExists($root, 0700, true);
        $this->cleanup($root);

        $token = bin2hex(random_bytes(20));
        $dir = $root.'/'.$token;
        File::ensureDirectoryExists($dir, 0700, true);

        try {
            $tracks = [];
            foreach ($validated['audio'] as $index => $upload) {
                if (! $upload instanceof UploadedFile || ! $upload->isValid()) {
                    throw new \RuntimeException('Een audiobestand is ongeldig.');
                }
                if ($upload->getSize() > self::MAX_BYTES) {
                    throw new \RuntimeException('Een audiobestand is groter dan 100 MB.');
                }

                $extension = strtolower($upload->getClientOriginalExtension() ?: 'audio');
                $path = $upload->move($dir, sprintf('track-%02d.%s', $index, $extension));
                $tracks[] = [
                    'path' => $path->getPathname(),
                    'name' => $upload->getClientOriginalName(),
                ];
            }

            $manifest = [
                'tracks' => $tracks,
                'crossfade' => (float) ($validated['crossfade'] ?? 0),
                'created_at' => time(),
            ];
            File::put($dir.'/manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
            File::put($dir.'/status.json', json_encode([
                'status' => 'queued',
                'created_at' => time(),
            ], JSON_THROW_ON_ERROR));

            $request->session()->put('audio_joiner.'.$token, [
                'expires_at' => time() + 3600,
            ]);

            $python = (string) (getenv('PYTHON') ?: 'python3');
            $command = 'nohup '.escapeshellarg($python).' '.escapeshellarg(base_path('scripts/audio_joiner.py'))
                .' '.escapeshellarg($dir).' '.escapeshellarg($dir.'/manifest.json')
                .' > '.escapeshellarg($dir.'/worker.log').' 2>&1 < /dev/null &';
            $launcher = Process::fromShellCommandline($command, base_path());
            $launcher->setTimeout(10);
            $launcher->run();
            if (! $launcher->isSuccessful()) {
                throw new \RuntimeException('Unable to launch audio joiner worker');
            }

            return response()->json(['token' => $token], 202)
                ->header('Cache-Control', 'private, no-store');
        } catch (Throwable $e) {
            File::deleteDirectory($dir);
            Log::warning('Audio Joiner job could not start', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => __('De audiobestanden konden niet worden samengevoegd. Probeer het later opnieuw.'),
            ], 503);
        }
    }

    public function status(Request $request, string $token): JsonResponse
    {
        abort_unless($this->owns($request, $token), 404);
        $dir = storage_path('app/private/audio-joiner/'.$token);
        $state = $this->readState($dir);
        $status = (string) ($state['status'] ?? 'queued');

        if (in_array($status, ['queued', 'processing'], true)) {
            $lastActivity = (int) ($state['updated_at'] ?? $state['created_at'] ?? 0);
            if ($lastActivity > 0 && time() - $lastActivity > 600) {
                $status = 'failed';
                $state['status'] = 'failed';
                $state['error'] = __('De audio-samenvoeging reageert niet meer. Probeer opnieuw.');
                $state['updated_at'] = time();
                File::put($dir.'/status.json', json_encode($state, JSON_THROW_ON_ERROR));
            }
        }

        if ($status === 'ready' && $this->validOutput($dir)) {
            return response()->json([
                'status' => 'ready',
                'download_url' => route('audio-joiner.download', ['token' => $token]),
            ])->header('Cache-Control', 'private, no-store');
        }

        return response()->json([
            'status' => $status,
            'stage' => (string) ($state['stage'] ?? 'queued'),
            'progress' => (int) ($state['progress'] ?? 0),
            'message' => $status === 'failed'
                ? (string) ($state['error'] ?? __('Samenvoegen mislukt. Controleer de bestanden en probeer opnieuw.'))
                : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function download(Request $request, string $token): BinaryFileResponse
    {
        abort_unless($this->owns($request, $token), 404);
        $dir = storage_path('app/private/audio-joiner/'.$token);
        $state = $this->readState($dir);
        abort_unless(($state['status'] ?? '') === 'ready' && $this->validOutput($dir), 404);

        return response()->download($dir.'/joined.mp3', 'mashal-studio-samengevoegd.mp3', [
            'Content-Type' => 'audio/mpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function owns(Request $request, string $token): bool
    {
        return (bool) preg_match('/^[a-f0-9]{40}$/', $token)
            && (int) $request->session()->get('audio_joiner.'.$token.'.expires_at', 0) > time();
    }

    private function readState(string $dir): array
    {
        $file = $dir.'/status.json';
        $state = is_file($file) ? json_decode((string) File::get($file), true) : [];

        return is_array($state) ? $state : [];
    }

    private function validOutput(string $dir): bool
    {
        return is_file($dir.'/joined.mp3') && filesize($dir.'/joined.mp3') >= 1000;
    }

    private function cleanup(string $root): void
    {
        foreach (File::directories($root) as $dir) {
            if (preg_match('/^[a-f0-9]{40}$/', basename($dir))
                && (filemtime($dir) ?: time()) < time() - 3600) {
                File::deleteDirectory($dir);
            }
        }
    }
}
