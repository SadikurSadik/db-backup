<?php

use App\Services\Backup\ScheduleDescriber;

it('describes common schedules in plain words', function (string $cron, string $expected) {
    expect(ScheduleDescriber::describe($cron))->toBe($expected);
})->with([
    ['* * * * *', 'Every minute'],
    ['*/15 * * * *', 'Every 15 minutes'],
    ['0 * * * *', 'Every hour'],
    ['30 * * * *', 'Every hour at minute 30'],
    ['0 */6 * * *', 'Every 6 hours'],
    ['0 0 * * *', 'Every day at 00:00'],
    ['0 2 * * *', 'Every day at 02:00'],
    ['30 1 * * *', 'Every day at 01:30'],
    ['0 3 * * 0', 'Every Sunday at 03:00'],
    ['0 4 1 * *', 'First day of every month at 04:00'],
    ['0 4 15 * *', 'Day 15 of every month at 04:00'],
    ['0 2 * * 1-5', '0 2 * * 1-5'],
]);

it('offers presets that all describe themselves', function () {
    foreach (ScheduleDescriber::presets() as $preset) {
        expect(ScheduleDescriber::describe($preset['value']))->toBe($preset['label']);
    }
});

it('offers hourly and daily presets only', function () {
    expect(array_column(ScheduleDescriber::presets(), 'value'))->toBe([
        '0 * * * *', '0 */6 * * *', '0 */12 * * *',
        '0 21 * * *', '0 22 * * *', '0 0 * * *', '0 1 * * *', '0 2 * * *',
    ]);
});
