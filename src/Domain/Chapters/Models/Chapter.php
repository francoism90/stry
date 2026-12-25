<?php

declare(strict_types=1);

namespace Domain\Chapters\Models;

use Database\Factories\ChapterFactory;
use Domain\Chapters\Enums\ChapterType;
use Domain\Videos\Models\Video;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Api\Chapters\Resources\ChapterResource;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

#[UseResource(ChapterResource::class)]
class Chapter extends Model implements Sortable
{
    /** @use HasFactory<ChapterFactory> */
    use HasFactory;

    use HasUlids;
    use SortableTrait;

    /**
     * @var array<string, mixed>
     */
    public $sortable = [
        'order_column_name' => 'sort',
        'sort_when_creating' => true,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'video_id',
        'type',
        'label',
        'start_time',
        'end_time',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'type' => ChapterType::class,
            'start_time' => 'decimal:2',
            'end_time' => 'decimal:2',
            'sort' => 'integer',
        ];
    }

    protected static function newFactory(): ChapterFactory
    {
        return ChapterFactory::new();
    }

    /**
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    /**
     * @return BelongsTo<Video, $this>
     */
    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /**
     * @return Builder<static>
     */
    public function buildSortQuery(): Builder
    {
        return static::query()->where('video_id', $this->video_id);
    }
}
