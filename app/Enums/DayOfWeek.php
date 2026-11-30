<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum DayOfWeek: int
{
    case Monday = 1;
    case Tuesday = 2;
    case Wednesday = 3;
    case Thursday = 4;
    case Friday = 5;
    case Saturday = 6;
    case Sunday = 7;

    /**
     * Get the Indonesian display label of the day.
     */
    public function label(): string
    {
        return match ($this) {
            self::Monday => 'Senin',
            self::Tuesday => 'Selasa',
            self::Wednesday => 'Rabu',
            self::Thursday => 'Kamis',
            self::Friday => 'Jumat',
            self::Saturday => 'Sabtu',
            self::Sunday => 'Minggu',
        };
    }

    /**
     * Get the ISO day of the week (Monday = 1) for the given date.
     */
    public static function fromDate(CarbonInterface $date): self
    {
        return self::from((int) $date->dayOfWeekIso);
    }

    /**
     * Get the options for a select input, keyed by value.
     *
     * @return array<int, string>
     */
    public static function options(): array
    {
        return array_reduce(self::cases(), function (array $carry, self $day): array {
            $carry[$day->value] = $day->label();

            return $carry;
        }, []);
    }
}
