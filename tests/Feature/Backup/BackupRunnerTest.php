<?php

use App\Enums\BackupFormat;
use App\Enums\BackupRunStatus;
use App\Models\BackupPlan;
use App\Models\BackupRun;
use App\Services\Backup\BackupRunner;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    config(['backup.temporary_directory' => storage_path('framework/testing/backup-tmp')]);
});

afterEach(function () {
    File::deleteDirectory(storage_path('framework/testing/backup-tmp'));
});

it('dumps, uploads and records a successful backup', function (BackupFormat $format) {
    $disk = fakeBackupStorage();
    fakeWorkingDumper();
    $this->travelTo(now()->setDate(2026, 12, 2)->setTime(2, 0));

    $plan = BackupPlan::factory()->format($format)->create(['database_name' => 'shipping_db']);
    $run = BackupRun::factory()->for($plan)->create();

    app(BackupRunner::class)->run($run);

    $run->refresh();
    expect($run->status)->toBe(BackupRunStatus::Succeeded)
        ->and($run->file_path)->toBe("shipping_db/shipping_db_2026-12-02_020000.{$format->value}")
        ->and($run->file_size)->toBe($disk->size($run->file_path))
        ->and($run->checksum)->toHaveLength(64)
        ->and($run->started_at)->not->toBeNull()
        ->and($run->finished_at)->not->toBeNull()
        ->and($run->error)->toBeNull();

    $disk->assertExists($run->file_path);
    expect(File::files(storage_path('framework/testing/backup-tmp')))->toBeEmpty();
})->with([
    'plain sql' => BackupFormat::Sql,
    'gzip' => BackupFormat::SqlGz,
    'zstd' => BackupFormat::SqlZst,
]);

it('stores backups under the destination prefix and custom folder', function () {
    $disk = fakeBackupStorage();
    fakeWorkingDumper();

    $plan = BackupPlan::factory()->create(['database_name' => 'shop', 'folder' => 'nightly/shop']);
    $plan->backupDestination->update(['path_prefix' => 'servers/main']);
    $run = BackupRun::factory()->for($plan)->create();

    app(BackupRunner::class)->run($run);

    expect($run->refresh()->file_path)->toStartWith('servers/main/nightly/shop/shop_');
    $disk->assertExists($run->file_path);
});

it('fails without uploading when a compressed dump is corrupted', function () {
    $disk = fakeBackupStorage();
    fakeDumper(fn (BackupPlan $plan, string $path) => file_put_contents($path, 'this is not gzip data'));

    $run = BackupRun::factory()->for(BackupPlan::factory()->format(BackupFormat::SqlGz))->create();

    app(BackupRunner::class)->run($run);

    expect($run->refresh()->status)->toBe(BackupRunStatus::Failed)
        ->and($run->error)->toContain('integrity check');
    expect($disk->allFiles())->toBeEmpty();
});

it('fails when the dump produces an empty file', function () {
    fakeBackupStorage();
    fakeDumper(fn (BackupPlan $plan, string $path) => touch($path));

    $run = BackupRun::factory()->for(BackupPlan::factory()->format(BackupFormat::Sql))->create();

    app(BackupRunner::class)->run($run);

    expect($run->refresh()->status)->toBe(BackupRunStatus::Failed)
        ->and($run->error)->toBe('The dump produced an empty file.');
});

it('records the dump error without leaking the database password', function () {
    $disk = fakeBackupStorage();
    fakeDumper(function (BackupPlan $plan): void {
        throw new RuntimeException("mysqldump: Got error: 1045 for user backup using password {$plan->databaseServer->password}");
    });

    $plan = BackupPlan::factory()->create();
    $plan->databaseServer->update(['password' => 'Sup3r-Secret!']);
    $run = BackupRun::factory()->for($plan)->create();

    app(BackupRunner::class)->run($run);

    expect($run->refresh()->status)->toBe(BackupRunStatus::Failed)
        ->and($run->error)->toContain('1045')
        ->and($run->error)->not->toContain('Sup3r-Secret!')
        ->and($run->error)->toContain('********');
    expect($disk->allFiles())->toBeEmpty();
});

it('removes backups beyond keep_last after a successful backup', function () {
    $disk = fakeBackupStorage();
    fakeWorkingDumper();

    $plan = BackupPlan::factory()->create(['keep_last' => 2]);
    $old = collect([3, 2, 1])->map(function (int $daysAgo) use ($plan, $disk) {
        $run = BackupRun::factory()->for($plan)->succeeded()->create([
            'file_path' => "old/{$daysAgo}.sql.gz",
            'finished_at' => now()->subDays($daysAgo),
        ]);
        $disk->put($run->file_path, 'old backup');

        return $run;
    });
    $failed = BackupRun::factory()->for($plan)->failed()->create();
    $run = BackupRun::factory()->for($plan)->create();

    app(BackupRunner::class)->run($run);

    expect($run->refresh()->status)->toBe(BackupRunStatus::Succeeded);
    expect($old[0]->refresh()->pruned_at)->not->toBeNull()
        ->and($old[1]->refresh()->pruned_at)->not->toBeNull()
        ->and($old[2]->refresh()->pruned_at)->toBeNull()
        ->and($failed->refresh()->pruned_at)->toBeNull();

    $disk->assertMissing('old/3.sql.gz');
    $disk->assertMissing('old/2.sql.gz');
    $disk->assertExists('old/1.sql.gz');
    $disk->assertExists($run->file_path);
});

it('does not remove any backups when the new backup fails', function () {
    $disk = fakeBackupStorage();
    fakeDumper(fn () => throw new RuntimeException('Connection refused'));

    $plan = BackupPlan::factory()->create(['keep_last' => 1]);
    $stored = BackupRun::factory()->for($plan)->succeeded()->count(3)->create();
    $stored->each(fn (BackupRun $run) => $disk->put($run->file_path, 'backup'));

    app(BackupRunner::class)->run(BackupRun::factory()->for($plan)->create());

    expect($plan->storedBackups()->count())->toBe(3);
    $stored->each(fn (BackupRun $run) => $disk->assertExists($run->file_path));
});
