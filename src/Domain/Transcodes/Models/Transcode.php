<?php

declare(strict_types=1);

namespace Domain\Transcodes\Models;

use Database\Factories\TranscodeFactory;
use Domain\Shared\Concerns\BroadcastsModelEvents;
use Domain\Shared\Enums\DiskContent;
use Domain\Transcodes\Collections\TranscodeCollection;
use Domain\Transcodes\Enums\TranscodeEncoder;
use Domain\Transcodes\Observers\TranscodeObserver;
use Domain\Transcodes\QueryBuilders\TranscodeQueryBuilder;
use Domain\Transcodes\States;
use Domain\Transcodes\States\TranscodeState;
use Domain\Users\Concerns\InteractsWithUser;
use Domain\Videos\Models\Video;
use Foxws\Essentials\Casts\AsDateTime;
use Foxws\Essentials\Concerns\HasUlid;
use Illuminate\Broadcasting\Channel;
use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Laravel\Scout\Searchable;
use Modules\Api\Transcodes\Resources\TranscodeResource;
use Spatie\ModelStates\HasStates;

/**
 * @property-read Video|null $transcodable
 */
#[ObservedBy(TranscodeObserver::class)]
#[CollectedBy(TranscodeCollection::class)]
#[UseEloquentBuilder(TranscodeQueryBuilder::class)]
#[UseResource(TranscodeResource::class)]
#[RouteKey('ulid')]
class Transcode extends Model
{
    use BroadcastsModelEvents;

    /** @use HasFactory<TranscodeFactory> */
    use HasFactory;

    use HasStates;
    use HasUlid;
    use InteractsWithUser;
    use Prunable;
    use Searchable;

    protected static function newFactory(): TranscodeFactory
    {
        return TranscodeFactory::new();
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'transcodable_type',
        'transcodable_id',
        'disk',
        'file_name',
        'file_size',
        'encoder',
        'state',
        'error_message',
        'retry_count',
        'started_at',
        'transcoded_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'retry_count' => 'integer',
            'encoder' => TranscodeEncoder::class,
            'started_at' => AsDateTime::class,
            'transcoded_at' => AsDateTime::class,
            'created_at' => AsDateTime::class,
            'updated_at' => AsDateTime::class,
            'state' => TranscodeState::class,
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function transcodable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => (string) $this->getScoutKey(),
            'user_id' => (string) $this->user_id,
            'transcodable_type' => (string) $this->transcodable_type,
            'transcodable_id' => (string) $this->transcodable_id,
            'name' => (string) ($this->transcodable->label ?? $this->file_name ?? ''),
            'file_name' => (string) $this->file_name,
            'encoder' => $this->encoder->value,
            'file_size' => (int) $this->file_size,
            'state' => (string) $this->state,
            'started_at' => (int) $this->started_at?->getTimestamp(),
            'transcoded_at' => (int) $this->transcoded_at?->getTimestamp(),
            'created_at' => (int) $this->created_at?->getTimestamp(),
            'updated_at' => (int) $this->updated_at?->getTimestamp(),
        ];
    }

    public function makeSearchableUsing(TranscodeCollection $models): TranscodeCollection
    {
        return $models->loadMissing('transcodable');
    }

    /**
     * @param  TranscodeQueryBuilder<self>  $query
     * @return TranscodeQueryBuilder<self>
     */
    protected function makeAllSearchableUsing(TranscodeQueryBuilder $query): TranscodeQueryBuilder
    {
        return $query->with('transcodable');
    }

    /**
     * @return TranscodeQueryBuilder<static>
     */
    public function prunable(): TranscodeQueryBuilder
    {
        return static::query()->prunable();
    }

    /**
     * @return array<int, Channel|Model>
     */
    public function broadcastOn(string $event): array
    {
        return array_filter([$this, $this->transcodable]);
    }

    public function isPending(): bool
    {
        return $this->state->equals(States\Pending::class);
    }

    public function isProcessing(): bool
    {
        return $this->state->equals(States\Processing::class);
    }

    public function isCompleted(): bool
    {
        return $this->state->equals(States\Completed::class);
    }

    public function isFailed(): bool
    {
        return $this->state->equals(States\Failed::class);
    }

    public function isImported(): bool
    {
        return $this->state->equals(States\Imported::class);
    }

    public function getDisk(): string
    {
        return $this->disk ?? static::getDestinationDisk();
    }

    public function getPath(string $path = ''): string
    {
        return implode('/', array_filter([$this->ulid, $path]));
    }

    public function getOutputPath(): string
    {
        return $this->getPath($this->file_name ?? '');
    }

    public function getFilesystem(): FilesystemAdapter
    {
        return Storage::disk($this->getDisk());
    }

    public function getFileSize(): int
    {
        if ($this->file_size) {
            return $this->file_size;
        }

        if (! $this->isCompleted()) {
            return 0;
        }

        return $this->getFilesystem()->size($this->getOutputPath());
    }

    public function markAsProcessing(): void
    {
        $this->state->transitionTo(States\Processing::class);

        $this->touch('started_at');
    }

    public function markAsCompleted(): void
    {
        $this->state->transitionTo(States\Completed::class);

        $this->updateOrFail([
            'file_size' => $this->getFileSize(),
            'transcoded_at' => now(),
        ]);
    }

    public function markAsFailed(string $errorMessage): void
    {
        $this->state->transitionTo(States\Failed::class);

        $this->updateOrFail([
            'error_message' => $errorMessage,
            'retry_count' => $this->retry_count + 1,
        ]);
    }

    public function markAsImported(): void
    {
        $this->state->transitionTo(States\Imported::class);
    }

    public static function getDestinationDisk(): string
    {
        return DiskContent::Transcodes->disk();
    }

    /**
     * @return Attribute<string, never>
     */
    protected function humanFileSize(): Attribute
    {
        return Attribute::make(
            get: fn (): string => Number::fileSize($this->getFileSize()),
        )->shouldCache();
    }
}
