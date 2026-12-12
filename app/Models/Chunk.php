<?php

namespace App\Models;

use Database\Factories\ChunkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A passage of a material. Every quote the tutor shows is checked against one of these.
 *
 * @property string $id
 * @property string $material_id
 * @property int $position
 * @property int|null $page
 * @property string $content
 * @property list<float>|null $embedding
 */
#[Fillable(['position', 'page', 'content', 'embedding'])]
class Chunk extends Model
{
    /** @use HasFactory<ChunkFactory> */
    use HasFactory, HasUuids;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['embedding' => 'array'];
    }

    /**
     * Where the learner can find this passage.
     */
    public function reference(): string
    {
        return $this->page === null
            ? __('Passage :number', ['number' => $this->position])
            : __('Page :number', ['number' => $this->page]);
    }

    /** @return BelongsTo<Material, $this> */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
