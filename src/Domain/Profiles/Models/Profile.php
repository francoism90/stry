<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use Database\Factories\ProfileFactory;
use Domain\Media\Concerns\InteractsWithMedia;
use Domain\Profiles\Collections\ProfileCollection;
use Domain\Profiles\Exceptions\CurrentProfileException;
use Domain\Profiles\QueryBuilders\ProfileQueryBuilder;
use Domain\Profiles\States\ProfileState;
use Domain\Profiles\Support\CurrentProfileContext;
use Domain\Shared\Concerns\BroadcastsModelEvents;
use Domain\Shared\Enums\DiskContent;
use Domain\Users\Concerns\InteractsWithUser;
use Foxws\Essentials\Casts\AsDateTime;
use Foxws\Essentials\Concerns\HasUlid;
use Illuminate\Broadcasting\Channel;
use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;
use Modules\Api\Profiles\Resources\ProfileResource;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\ModelStates\HasStates;
use Support\MediaLibrary\TemporaryUrls;

#[CollectedBy(ProfileCollection::class)]
#[UseEloquentBuilder(ProfileQueryBuilder::class)]
#[UseResource(ProfileResource::class)]
#[RouteKey('ulid')]
class Profile extends Model implements HasMedia
{
    use BroadcastsModelEvents;

    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    use HasStates;
    use HasUlid;
    use InteractsWithMedia;
    use InteractsWithUser;
    use Searchable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'avatar',
        'is_kids',
        'is_primary',
        'state',
        'settings',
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
            'is_kids' => 'boolean',
            'is_primary' => 'boolean',
            'state' => ProfileState::class,
            'settings' => AsArrayObject::nullable(),
            'created_at' => AsDateTime::class,
            'updated_at' => AsDateTime::class,
        ];
    }

    protected static function newFactory(): ProfileFactory
    {
        return ProfileFactory::new();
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

    public static function current(): ?Profile
    {
        return app(CurrentProfileContext::class)->get();
    }

    public static function currentOrFail(): Profile
    {
        $profile = static::current();

        if (! $profile) {
            throw CurrentProfileException::notAvailable();
        }

        return $profile;
    }

    public static function setCurrent(?Profile $profile): void
    {
        app(CurrentProfileContext::class)->set($profile);
    }

    public static function forgetCurrent(): void
    {
        app(CurrentProfileContext::class)->forget();
    }

    /**
     * @return array<int, Channel|Model>
     */
    public function broadcastOn(string $event): array
    {
        return array_filter([$this, $this->user]);
    }

    public function isKids(): bool
    {
        return $this->is_kids;
    }

    public function isPrimary(): bool
    {
        return $this->is_primary;
    }

    public function thumbnailUrl(): ?string
    {
        $media = $this->getFirstMedia('avatar');

        if (! $media) {
            return null;
        }

        $media->setRelation('model', $this);

        return rescue(fn () => TemporaryUrls::make($media)->getUrl('thumb'));
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function avatar(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->thumbnailUrl(),
        )->shouldCache();
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => (string) $this->getScoutKey(),
            'user_id' => (string) $this->user_id,
            'name' => (string) $this->name,
            'is_kids' => (bool) $this->is_kids,
            'is_primary' => (bool) $this->is_primary,
            'state' => (string) $this->state,
            'created_at' => (int) $this->created_at?->getTimestamp(),
            'updated_at' => (int) $this->updated_at?->getTimestamp(),
        ];
    }
}
