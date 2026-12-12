<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\QuestionType;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Each key point carries the exact quote from the material it was built from.
 *
 * @property string $id
 * @property string $topic_id
 * @property Locale $locale
 * @property QuestionType $type
 * @property int $difficulty
 * @property string $prompt
 * @property string|null $flawed_statement
 * @property list<array{id: string, text: string, quote: string, chunk_id: string, page: int|null}> $key_points
 * @property string|null $ai_run_id
 */
#[Fillable(['locale', 'type', 'difficulty', 'prompt', 'flawed_statement', 'key_points', 'ai_run_id'])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'locale' => Locale::class,
            'type' => QuestionType::class,
            'key_points' => 'array',
        ];
    }

    /** @return BelongsTo<Topic, $this> */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /** @return HasMany<Attempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }
}
