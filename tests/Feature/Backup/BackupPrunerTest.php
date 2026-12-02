<?php

use App\Models\BackupPlan;
use App\Models\BackupRun;
use App\Services\Backup\BackupPruner;

it('keeps the newest backups and ignores failed and already removed ones', function () {
    $disk = fakeBackupStorage();
    $plan = BackupPlan::factory()->create(['keep_last' => 2]);

    $newest = BackupRun::factory()->for($plan)->succeeded()->create(['finished_at' => now()->subHour()]);
    $second = BackupRun::factory()->for($plan)->succeeded()->create(['finished_at' => now()->subDay()]);
    $oldest = BackupRun::factory()->for($plan)->succeeded()->create(['finished_at' => now()->subDays(2)]);
    BackupRun::factory()->for($plan)->failed()->create();
    BackupRun::factory()->for($plan)->pruned()->create();
    collect([$newest, $second, $oldest])->each(fn (BackupRun $run) => $disk->put($run->file_path, 'x'));

    $removed = app(BackupPruner::class)->prune($plan);

    expect($removed)->toBe(1)
        ->and($oldest->refresh()->pruned_at)->not->toBeNull()
        ->and($plan->storedBackups()->pluck('id')->all())->toBe([$newest->id, $second->id]);
    $disk->assertMissing($oldest->file_path);
});

it('never removes the last stored backup', function () {
    $disk = fakeBackupStorage();
    $plan = BackupPlan::factory()->create(['keep_last' => 1]);
    $run = BackupRun::factory()->for($plan)->succeeded()->create();
    $disk->put($run->file_path, 'x');

    expect(app(BackupPruner::class)->expiredBackups($plan, 0))->toBeEmpty()
        ->and(app(BackupPruner::class)->prune($plan))->toBe(0);
    $disk->assertExists($run->file_path);
});

it('marks a backup as removed even when its file is already gone from storage', function () {
    fakeBackupStorage();
    $plan = BackupPlan::factory()->create(['keep_last' => 1]);
    BackupRun::factory()->for($plan)->succeeded()->create(['finished_at' => now()]);
    $missing = BackupRun::factory()->for($plan)->succeeded()->create(['finished_at' => now()->subDay()]);

    expect(app(BackupPruner::class)->prune($plan))->toBe(1)
        ->and($missing->refresh()->pruned_at)->not->toBeNull();
});

it('only touches backups of its own plan', function () {
    $disk = fakeBackupStorage();
    $plan = BackupPlan::factory()->create(['keep_last' => 1]);
    $other = BackupPlan::factory()->create(['keep_last' => 1]);
    $otherRuns = BackupRun::factory()->for($other)->succeeded()->count(2)->create();
    $otherRuns->each(fn (BackupRun $run) => $disk->put($run->file_path, 'x'));
    BackupRun::factory()->for($plan)->succeeded()->count(3)->create();

    app(BackupPruner::class)->prune($plan);

    expect($other->storedBackups()->count())->toBe(2);
});
