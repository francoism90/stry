<?php

declare(strict_types=1);

namespace Domain\Shared\Enums;

use Foundation\Settings\GeneralSettings;
use Foxws\Essentials\Concerns\HasLabels;
use Foxws\Essentials\Contracts\Enumerable;
use Monolog\Level;

/**
 * What Stry writes to its log, which production sends to the journal, as GeneralSettings::$logging keeps it.
 */
enum Logging: string implements Enumerable
{
    use HasLabels;

    /** Errors, such as a failed job or a bug. */
    case Errors = 'errors';

    /** Also warnings. */
    case Warnings = 'warnings';

    /** Every entry: what each job does, and mails sent through the log mailer. */
    case Everything = 'everything';

    /**
     * The setting, or errors when it can't be read (no database yet), since this runs while Stry logs.
     */
    public static function configured(): self
    {
        return rescue(
            fn (): self => app(GeneralSettings::class)->logging,
            report: false,
        ) ?? self::Errors;
    }

    /**
     * The choice that writes what LOG_LEVEL did before the setting existed.
     */
    public static function fromLevel(string $level): self
    {
        return match (strtolower($level)) {
            'debug', 'info' => self::Everything,
            'notice', 'warning' => self::Warnings,
            default => self::Errors,
        };
    }

    /**
     * The lowest level Stry writes.
     */
    public function level(): Level
    {
        return match ($this) {
            self::Errors => Level::Error,
            self::Warnings => Level::Warning,
            self::Everything => Level::Debug,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Errors => __('Errors'),
            self::Warnings => __('Errors and warnings'),
            self::Everything => __('Everything'),
        };
    }
}
