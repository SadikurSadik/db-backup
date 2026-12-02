<?php

namespace App\Services\Backup;

class ScheduleDescriber
{
    /**
     * Ready-made schedules offered in the plan form.
     *
     * @return list<array{label: string, value: string}>
     */
    public static function presets(): array
    {
        return [
            ['label' => 'Every hour', 'value' => '0 * * * *'],
            ['label' => 'Every 6 hours', 'value' => '0 */6 * * *'],
            ['label' => 'Every 12 hours', 'value' => '0 */12 * * *'],
            ['label' => 'Every day at 21:00', 'value' => '0 21 * * *'],
            ['label' => 'Every day at 22:00', 'value' => '0 22 * * *'],
            ['label' => 'Every day at 00:00', 'value' => '0 0 * * *'],
            ['label' => 'Every day at 01:00', 'value' => '0 1 * * *'],
            ['label' => 'Every day at 02:00', 'value' => '0 2 * * *'],
        ];
    }

    /**
     * Describe a cron expression in plain words, falling back to the expression itself.
     */
    public static function describe(string $expression): string
    {
        $parts = preg_split('/\s+/', trim($expression)) ?: [];

        if (count($parts) !== 5) {
            return $expression;
        }

        [$minute, $hour, $day, $month, $weekday] = $parts;
        $isNumber = fn (string $value): bool => ctype_digit($value);
        $time = fn (): string => sprintf('%02d:%02d', (int) $hour, (int) $minute);

        return match (true) {
            $expression === '* * * * *' => 'Every minute',
            preg_match('/^\*\/(\d+)$/', $minute, $m) === 1 && $hour.$day.$month.$weekday === '****' => "Every {$m[1]} minutes",
            $isNumber($minute) && $hour.$day.$month.$weekday === '****' => $minute === '0' ? 'Every hour' : sprintf('Every hour at minute %d', (int) $minute),
            $isNumber($minute) && preg_match('/^\*\/(\d+)$/', $hour, $m) === 1 && $day.$month.$weekday === '***' => "Every {$m[1]} hours",
            $isNumber($minute) && $isNumber($hour) && $day.$month.$weekday === '***' => 'Every day at '.$time(),
            $isNumber($minute) && $isNumber($hour) && $day.$month === '**' && $isNumber($weekday) => sprintf('Every %s at %s', self::weekdayName((int) $weekday), $time()),
            $isNumber($minute) && $isNumber($hour) && $isNumber($day) && $month.$weekday === '**' => (int) $day === 1 ? 'First day of every month at '.$time() : sprintf('Day %d of every month at %s', (int) $day, $time()),
            default => $expression,
        };
    }

    protected static function weekdayName(int $weekday): string
    {
        return ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][$weekday] ?? 'week';
    }
}
