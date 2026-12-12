<?php

namespace App\Models;

use App\Enums\TopicSource;
use App\Services\Rules\MasteryCalculator;
use Database\Factories\TopicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $material_id
 * @property int $position
 * @property string $title
 * @property string $summary
 * @property TopicSource $source
 * @property int $difficulty
 * @property int $review_step
 * @property Carbon|null $next_review_at
 */
#[Fillable(['position', 'title', 'summary', 'source', 'difficulty', 'review_step', 'next_review_at'])]
class Topic extends Model
{
    /** @use HasFactory<TopicFactory> */
    use HasFactory, HasUuids;

    private const WEAK_BELOW = 60;

    /** @var array<string, mixed> */
    protected $attributes = [
        'difficulty' => 2,
        'review_step' => 0,
        'next_review_at' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => TopicSource::class,
            'next_review_at' => 'datetime',
        ];
    }

    /**
     * The pages this topic comes from, or the number of passages for pasted text.
     */
    public function reference(): string
    {
        $pages = $this->chunks->pluck('page')->filter()->unique()->sort();

        return match ($pages->count()) {
            0 => trans_choice(':count passage|:count passages', $this->chunks->count()),
            1 => __('Page :number', ['number' => $pages->first()]),
            default => __('Pages :list', ['list' => $pages->implode(', ')]),
        };
    }

    /**
     * Calculated from the latest answers every time, so it can never be out of date.
     */
    public function mastery(): ?int
    {
        // Ids are time-ordered UUIDs, so they also order answers given within the same second.
        $newestFirst = $this->attempts->sortByDesc('id')->map(fn (Attempt $attempt): int => $attempt->score);

        return (new MasteryCalculator)->calculate(array_values($newestFirst->all()));
    }

    public function isWeak(): bool
    {
        $mastery = $this->mastery();

        return $mastery !== null && $mastery < self::WEAK_BELOW;
    }

    public function isDueForReview(): bool
    {
        return $this->next_review_at !== null && $this->next_review_at->isPast();
    }

    /** @return BelongsTo<Material, $this> */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /** @return BelongsToMany<Chunk, $this> */
    public function chunks(): BelongsToMany
    {
        return $this->belongsToMany(Chunk::class)->orderBy('position');
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    /** @return HasManyThrough<Attempt, Question, $this> */
    public function attempts(): HasManyThrough
    {
        return $this->hasManyThrough(Attempt::class, Question::class);
    }
}
