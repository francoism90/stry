<?php

declare(strict_types=1);

namespace Domain\Videos\Enums;

use Foxws\Essentials\Concerns\HasLabels;
use Foxws\Essentials\Contracts\Enumerable;

enum VideoBulkAction: string implements Enumerable
{
    use HasLabels;

    case Delete = 'delete';
    case AttachTags = 'attach-tags';
    case DetachTags = 'detach-tags';
    case Process = 'process';
    case Transcode = 'transcode';

    public function label(): string
    {
        return match ($this) {
            self::Delete => __('Delete'),
            self::AttachTags => __('Attach tags'),
            self::DetachTags => __('Detach tags'),
            self::Process => __('Process'),
            self::Transcode => __('Transcode'),
        };
    }

    public function ability(): string
    {
        return $this === self::Delete ? 'delete' : 'update';
    }

    public function needsTags(): bool
    {
        return in_array($this, [self::AttachTags, self::DetachTags], true);
    }
}
