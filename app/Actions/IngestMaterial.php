<?php

namespace App\Actions;

use App\Enums\MaterialStatus;
use App\Enums\SourceType;
use App\Exceptions\UnreadableMaterial;
use App\Exceptions\UsageLimitReached;
use App\Models\Chunk;
use App\Models\Material;
use App\Models\User;
use App\Services\Material\PdfTextExtractor;
use App\Services\Material\TextCleaner;
use App\Services\Rules\Chunker;
use App\Services\UsageLimiter;
use Illuminate\Support\Facades\DB;

/**
 * Turns a PDF or pasted text into a stored material with its passages.
 */
class IngestMaterial
{
    public function __construct(
        private PdfTextExtractor $extractor,
        private TextCleaner $cleaner,
        private Chunker $chunker,
        private UsageLimiter $limiter,
    ) {}

    /**
     * @throws UnreadableMaterial
     * @throws UsageLimitReached
     */
    public function fromPdf(User $user, string $title, string $path): Material
    {
        $this->limiter->upload($user);

        $pages = array_map($this->cleaner->clean(...), $this->extractor->extract($path));
        $this->ensureUsableLength(implode('', $pages));

        return $this->store($user, $title, SourceType::Pdf, $this->chunker->chunkPages($pages), count($pages));
    }

    /**
     * @throws UnreadableMaterial
     * @throws UsageLimitReached
     */
    public function fromText(User $user, string $title, string $text): Material
    {
        $this->limiter->upload($user);

        $text = $this->cleaner->clean($text);
        $this->ensureUsableLength($text);

        $chunks = array_map(
            fn (string $content): array => ['page' => null, 'content' => $content],
            $this->chunker->chunkText($text),
        );

        return $this->store($user, $title, SourceType::Text, $chunks, pageCount: null);
    }

    /**
     * @throws UnreadableMaterial
     */
    private function ensureUsableLength(string $text): void
    {
        $max = config()->integer('groundwork.max_characters');

        if (mb_strlen($text) < config()->integer('groundwork.min_characters')) {
            throw UnreadableMaterial::tooLittleText();
        }

        if (mb_strlen($text) > $max) {
            throw UnreadableMaterial::tooMuchText($max);
        }
    }

    /**
     * @param  list<array{page: int|null, content: string}>  $chunks
     */
    private function store(User $user, string $title, SourceType $source, array $chunks, ?int $pageCount): Material
    {
        return DB::transaction(function () use ($user, $title, $source, $chunks, $pageCount): Material {
            $material = $user->materials()->create([
                'title' => $title,
                'source_type' => $source,
                'page_count' => $pageCount,
                'char_count' => array_sum(array_map(fn (array $chunk): int => mb_strlen($chunk['content']), $chunks)),
                'status' => MaterialStatus::FindingTopics,
            ]);

            Chunk::query()->fillAndInsert(array_map(
                fn (array $chunk, int $index): array => [
                    'material_id' => $material->id,
                    'position' => $index + 1,
                    ...$chunk,
                ],
                $chunks,
                array_keys($chunks),
            ));

            return $material;
        });
    }
}
