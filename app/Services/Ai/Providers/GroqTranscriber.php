<?php

namespace App\Services\Ai\Providers;

use App\Enums\Locale;
use App\Exceptions\ProviderFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Turns a spoken answer into text with Whisper.
 */
class GroqTranscriber
{
    /** What browsers record, with the file extension Groq expects. PHP sees audio-only WebM and MP4 as video. */
    public const EXTENSIONS = [
        'audio/webm' => 'webm',
        'video/webm' => 'webm',
        'audio/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a',
        'video/mp4' => 'mp4',
        'audio/ogg' => 'ogg',
        'application/ogg' => 'ogg',
    ];

    public function __construct(private readonly string $key, private readonly string $model) {}

    /**
     * @throws ProviderFailed
     */
    public function transcribe(string $path, string $mimeType, Locale $locale): string
    {
        $extension = self::EXTENSIONS[$mimeType] ?? throw new ProviderFailed("groq whisper cannot read {$mimeType}.");

        try {
            $response = Http::withToken($this->key)
                ->connectTimeout(5)
                ->timeout(20)
                ->attach('file', File::get($path), "answer.{$extension}")
                ->post('https://api.groq.com/openai/v1/audio/transcriptions', [
                    'model' => $this->model,
                    'language' => $locale->value,
                    'temperature' => '0',
                ]);
        } catch (ConnectionException) {
            throw new ProviderFailed('groq whisper did not respond in time.');
        }

        return $response->successful()
            ? trim((string) $response->json('text'))
            : throw new ProviderFailed("groq whisper returned HTTP {$response->status()}.");
    }
}
