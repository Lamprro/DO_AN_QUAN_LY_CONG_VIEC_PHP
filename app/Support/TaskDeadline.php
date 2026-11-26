<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;

final class TaskDeadline
{
    public const INPUT_FORMAT = 'Y-m-d\TH:i';

    public static function formatForInput(?CarbonInterface $value, string $timezone): string
    {
        return $value?->setTimezone($timezone)->format(self::INPUT_FORMAT) ?? '';
    }

    public static function parse(mixed $value, string $timezone): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->utc();
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        $parsed = CarbonImmutable::createFromFormat('!'.self::INPUT_FORMAT, $trimmed, $timezone);
        if ($parsed !== false) {
            return $parsed->utc();
        }

        return CarbonImmutable::parse($trimmed, $timezone)->utc();
    }

    /**
     * Compare deadlines in UTC at minute precision (matching HTML datetime-local inputs),
     * preventing false changes from stored seconds/microseconds, timezone offsets, or empty strings.
     */
    public static function hasChanged(?CarbonInterface $original, mixed $incoming, string $timezone): bool
    {
        $normalizedIncoming = self::parse($incoming, $timezone);

        if ($original === null && $normalizedIncoming === null) {
            return false;
        }

        if ($original === null || $normalizedIncoming === null) {
            return true;
        }

        return $original->utc()->format('Y-m-d H:i') !== $normalizedIncoming->utc()->format('Y-m-d H:i');
    }
}
