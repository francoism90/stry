<?php

declare(strict_types=1);

namespace Domain\Tags\Models;

use Database\Factories\TagFactory;
use Domain\Media\Concerns\InteractsWithMedia;
use Domain\Shared\Concerns\BroadcastsModelEvents;
use Domain\Shared\Concerns\InteractsWithCache;
use Domain\Shared\Enums\DiskContent;
use Domain\Tags\Collections\TagCollection;
use Domain\Tags\Enums\TagType;
use Domain\Tags\QueryBuilders\TagQueryBuilder;
use Domain\Users\Concerns\InteractsWithUser;
use Domain\Videos\Concerns\InteractsWithThumbs;
use Domain\Videos\Models\Video;
use Foxws\Essentials\Casts\AsDateTime;
use Foxws\Essentials\Concerns\HasUlid;
use Foxws\Relatable\Concerns\InteractsWithRelated;
use Foxws\ScoutRelations\Concerns\HasSearchableRelations;
use Illuminate\Broadcasting\Channel;
use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Collection;
use Laravel\Scout\Searchable;
use Modules\Api\Tags\Resources\TagResource;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Tags\Tag as BaseTag;
use Support\MediaLibrary\TemporaryUrls;

#[CollectedBy(TagCollection::class)]
#[UseEloquentBuilder(TagQueryBuilder::class)]
#[UseResource(TagResource::class)]
#[RouteKey('ulid')]
class Tag extends BaseTag implements HasMedia
{
    use BroadcastsModelEvents;

    /** @use HasFactory<TagFactory> */
    use HasFactory;

    use HasSearchableRelations;
    use HasUlid;
    use InteractsWithCache;
    use InteractsWithMedia;
    use InteractsWithRelated;

    /** @use InteractsWithThumbs<MorphPivot> */
    use InteractsWithThumbs;

    use InteractsWithUser;
    use Searchable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'type',
        'adult',
    ];

    /**
     * @var list<string>
     */
    public array $translatable = [
        'name',
        'slug',
        'description',
    ];

    protected static function newFactory(): TagFactory
    {
        return TagFactory::new();
    }

    protected function casts(): array
    {
        return [
            'type' => TagType::class,
            'adult' => 'boolean',
            'created_at' => AsDateTime::class,
            'updated_at' => AsDateTime::class,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this
            ->addMediaCollection('avatar')
            ->useDisk(DiskContent::Conversions->disk())
            ->storeConversionsOnDisk(DiskContent::Conversions->disk())
            ->singleFile()
            ->withResponsiveImages()
            ->acceptsMimeTypes([
                'image/avif',
                'image/gif',
                'image/jpeg',
                'image/jpg',
                'image/png',
                'image/svg+xml',
                'image/tiff',
                'image/webp',
            ]);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this
            ->addMediaConversion('thumb')
            ->fit(Fit::Stretch, 1280, 720)
            ->sharpen(10);
    }

    /**
     * @return MorphToMany<Video, $this>
     */
    public function videos(): MorphToMany
    {
        return $this->morphedByMany(Video::class, 'taggable');
    }

    /**
     * The tag's own picture, if one has been uploaded.
     */
    public function avatarUrl(): ?string
    {
        $media = $this->getFirstMedia('avatar');

        if (! $media) {
            return null;
        }

        $media->setRelation('model', $this);

        return rescue(fn () => TemporaryUrls::make($media)->getUrl('thumb'));
    }

    /**
     * The tag's own picture, or the picture of its thumbnail video when it has none.
     */
    public function thumbnailUrl(): ?string
    {
        return $this->avatarUrl() ?? $this->thumbnailVideo()?->thumb;
    }

    /**
     * The newest tagged video comes first.
     *
     * @return MorphToMany<Video, $this>
     */
    protected function thumbnailCandidates(): MorphToMany
    {
        return $this->videos()->latest();
    }

    /**
     * @param  Tag|iterable<array-key, Tag|string>|string  $values
     * @return Collection<int, string>
     */
    public static function resolveTagIds(Tag|iterable|string $values): Collection
    {
        if ($values instanceof Tag) {
            return Collection::make([$values->getKey()]);
        }

        return Collection::wrap($values)
            ->map(fn (Tag|string $tag) => static::findFromUlid($tag)?->getKey())
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * @return array<int, Channel|Model>
     */
    public function broadcastOn(string $event): array
    {
        return [$this];
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => (string) $this->getScoutKey(),
            'name' => (string) $this->name,
            'description' => (string) $this->description,
            'category' => (string) $this->category,
            'type' => (string) $this->type?->value,
            'adult' => (bool) $this->adult,
            'synonyms' => (array) $this->synonyms->toArray(),
            'translated' => (array) $this->translated->toArray(),
            'order' => (int) $this->order_column,
            'videos' => (int) $this->videos_count,
            'created_at' => (int) $this->created_at?->getTimestamp(),
            'updated_at' => (int) $this->updated_at?->getTimestamp(),
        ];
    }

    /**
     * @return list<string>
     */
    public function searchableRelations(): array
    {
        return ['videos'];
    }

    public function makeSearchableUsing(TagCollection $models): TagCollection
    {
        return $models
            ->loadMissing('relatables.related')
            ->loadCount('videos');
    }

    /**
     * @param  TagQueryBuilder<self>  $query
     * @return TagQueryBuilder<self>
     */
    protected function makeAllSearchableUsing(TagQueryBuilder $query): TagQueryBuilder
    {
        return $query
            ->with('relatables.related')
            ->withCount('videos');
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function avatar(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->avatarUrl(),
        )->shouldCache();
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function thumb(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->thumbnailUrl(),
        )->shouldCache();
    }

    /**
     * @return Attribute<string, never>
     */
    protected function summary(): Attribute
    {
        return Attribute::make(
            get: fn () => markdown($this->description ?? ''),
        )->shouldCache();
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function category(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->type?->label(),
        )->shouldCache();
    }

    /**
     * @return Attribute<Collection<int, mixed>, never>
     */
    protected function synonyms(): Attribute
    {
        return Attribute::make(
            get: fn () => TagCollection::make($this->getRelates())->synonyms(),
        )->shouldCache();
    }

    /**
     * @return Attribute<Collection<int, mixed>, never>
     */
    protected function translated(): Attribute
    {
        return Attribute::make(
            get: fn () => TagCollection::make([$this])->translated(),
        )->shouldCache();
    }
}
