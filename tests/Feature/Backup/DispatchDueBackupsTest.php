<?php

use App\Enums\BackupRunStatus;
use App\Enums\BackupTrigger;
use App\Jobs\RunBackup;
use App\Models\BackupPlan;
use App\Models\BackupRun;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Queue::fake();
    $this->travelTo(now()->setDate(2026, 12, 2)->setTime(2, 0, 15));
});

it('queues a backup for every active plan that is due', function () {
    $due = BackupPlan::factory()->create(['schedule' => '0 2 * * *']);
    BackupPlan::factory()->create(['schedule' => '0 3 * * *']);
    BackupPlan::factory()->inactive()->create(['schedule' => '0 2 * * *']);

    $this->artisan('backups:dispatch-due')->assertSuccessful();

    expect(BackupRun::query()->count())->toBe(1);
    $run = BackupRun::query()->first();
    expect($run->backup_plan_id)->toBe($due->id)
        ->and($run->status)->toBe(BackupRunStatus::Queued)
        ->and($run->trigger)->toBe(BackupTrigger::Scheduled);

    Queue::assertPushedOn('backups', RunBackup::class, fn (RunBackup $job) => $job->run->is($run));
});

it('skips a plan whose previous backup is still running', function () {
    $plan = BackupPlan::factory()->create(['schedule' => '0 2 * * *']);
    BackupRun::factory()->for($plan)->running()->create();

    $this->artisan('backups:dispatch-due')
        ->expectsOutputToContain('already queued or running')
        ->assertSuccessful();

    Queue::assertNothingPushed();
});

it('evaluates schedules in the configured timezone', function () {
    config(['app.timezone' => 'Asia/Dubai']);
    BackupPlan::factory()->create(['schedule' => '0 6 * * *']);

    $this->artisan('backups:dispatch-due')->assertSuccessful();

    Queue::assertPushed(RunBackup::class, 1);
});

it('is registered to run every minute', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('backups:dispatch-due')->assertSuccessful();
});
