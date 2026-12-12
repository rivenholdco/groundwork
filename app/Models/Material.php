<?php

namespace App\Models;

use App\Enums\MaterialStatus;
use App\Enums\SourceType;
use Database\Factories\MaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A learner's own study material. Only its extracted text is kept, never the uploaded file.
 *
 * @property string $id
 * @property string $user_id
 * @property string $title
 * @property SourceType $source_type
 * @property int|null $page_count
 * @property int $char_count
 * @property MaterialStatus $status
 * @property Carbon|null $created_at
 */
#[Fillable(['title', 'source_type', 'page_count', 'char_count', 'status'])]
class Material extends Model
{
    /** @use HasFactory<MaterialFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_type' => SourceType::class,
            'status' => MaterialStatus::class,
        ];
    }

    /**
     * The passages some quotes come from, so each quote can be read in context.
     *
     * @param  list<array{chunk_id: string, ...}>  $quotes
     * @return Collection<string, Chunk>
     */
    public function passagesBehind(array $quotes): Collection
    {
        return $this->chunks()
            ->findMany(array_column($quotes, 'chunk_id'), ['id', 'material_id', 'position', 'page', 'content'])
            ->keyBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Chunk, $this> */
    public function chunks(): HasMany
    {
        return $this->hasMany(Chunk::class)->orderBy('position');
    }

    /** @return HasMany<Topic, $this> */
    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class)->orderBy('position');
    }

    /** @return HasMany<TutorQuestion, $this> */
    public function tutorQuestions(): HasMany
    {
        return $this->hasMany(TutorQuestion::class);
    }
}
