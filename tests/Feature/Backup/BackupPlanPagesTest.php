<?php

use App\Enums\BackupFormat;
use App\Enums\BackupTrigger;
use App\Jobs\RunBackup;
use App\Models\BackupDestination;
use App\Models\BackupPlan;
use App\Models\BackupRun;
use App\Models\DatabaseServer;
use App\Models\User;
use App\Services\Backup\DumpTool;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function validPlanInput(array $overrides = []): array
{
    return [
        'name' => 'Shipping production',
        'database_server_id' => DatabaseServer::factory()->create()->id,
        'backup_destination_id' => BackupDestination::factory()->create()->id,
        'database_name' => 'shipping_db',
        'folder' => '',
        'format' => 'sql.gz',
        'schedule' => '0 2 * * *',
        'keep_last' => 7,
        'single_transaction' => '1',
        'include_routines' => '1',
        'excluded_tables' => "sessions\ncache, jobs",
        'is_active' => '1',
        ...$overrides,
    ];
}

it('sends guests to the login page', function (string $url) {
    auth()->logout();

    $this->get($url)->assertRedirect(route('login'));
})->with(['/dashboard', '/backup-plans', '/backup-plans/create', '/database-servers', '/backup-destinations']);

it('shows the dashboard with plan health', function () {
    $plan = BackupPlan::factory()->create();
    BackupRun::factory()->for($plan)->succeeded()->create(['finished_at' => now()->subHour(), 'file_size' => 1024]);
    BackupRun::factory()->for($plan)->failed()->create(['finished_at' => now()->subMinutes(5)]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('plans', 1)
            ->where('stats.succeeded_last_day', 1)
            ->where('stats.failed_last_day', 1)
            ->where('stats.stored_size', 1024)
            ->has('recentFailures', 1));
});

it('renders the plan form with formats, presets and a schedule preview', function () {
    BackupDestination::factory()->create();

    $this->get(route('backup-plans.create', ['schedule' => '0  2 * * *']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('backup-plans/form')
            ->has('formats', 3)
            ->has('schedulePresets')
            ->missing('schedulePreview')
            ->reloadOnly('schedulePreview', fn (Assert $reload) => $reload
                ->where('schedulePreview.valid', true)
                ->where('schedulePreview.description', 'Every day at 02:00')
                ->has('schedulePreview.next_runs', 5)));
});

it('lists databases for the chosen server, or explains why it cannot', function () {
    $server = DatabaseServer::factory()->create(['host' => '127.0.0.1', 'port' => 1]);

    $this->get(route('backup-plans.create', ['server' => $server->id]))
        ->assertInertia(fn (Assert $page) => $page->reloadOnly('databases', fn (Assert $reload) => $reload
            ->where('databases.server_id', $server->id)
            ->where('databases.names', [])
            ->whereType('databases.error', 'string')));
});

it('creates a plan and splits the skipped tables list', function () {
    $response = $this->post(route('backup-plans.store'), validPlanInput());

    $plan = BackupPlan::query()->sole();
    $response->assertRedirect(route('backup-plans.show', $plan));

    expect($plan->format)->toBe(BackupFormat::SqlGz)
        ->and($plan->excluded_tables)->toBe(['sessions', 'cache', 'jobs'])
        ->and($plan->folder)->toBeNull()
        ->and($plan->is_active)->toBeTrue();
});

function fakeDumpTool(bool $supportsIgnoreTableData): void
{
    $dumpTool = Mockery::mock(DumpTool::class);
    $dumpTool->allows('supportsIgnoreTableData')->andReturn($supportsIgnoreTableData);
    app()->instance(DumpTool::class, $dumpTool);
}

it('saves tables whose data is skipped when the dump tool supports it', function () {
    fakeDumpTool(true);

    $this->post(route('backup-plans.store'), validPlanInput([
        'excluded_tables' => 'old_imports',
        'excluded_table_data' => "sessions\ncache, jobs\nsessions",
    ]))->assertSessionHasNoErrors();

    expect(BackupPlan::query()->sole())
        ->excluded_tables->toBe(['old_imports'])
        ->excluded_table_data->toBe(['sessions', 'cache', 'jobs']);
});

it('rejects skipping only data when the dump tool cannot do it', function () {
    fakeDumpTool(false);

    $this->post(route('backup-plans.store'), validPlanInput(['excluded_tables' => '', 'excluded_table_data' => 'sessions']))
        ->assertSessionHasErrors(['excluded_table_data' => 'The mysqldump on this server can’t skip only the data of a table (it needs MariaDB’s dump tool). Leave this empty or move the tables to “Tables to skip”.']);

    expect(BackupPlan::query()->count())->toBe(0);
});

it('does not check the dump tool when no data is skipped', function () {
    $dumpTool = Mockery::mock(DumpTool::class);
    $dumpTool->shouldNotReceive('supportsIgnoreTableData');
    app()->instance(DumpTool::class, $dumpTool);

    $this->post(route('backup-plans.store'), validPlanInput(['excluded_table_data' => '']))->assertSessionHasNoErrors();

    expect(BackupPlan::query()->sole()->excluded_table_data)->toBe([]);
});

it('rejects a table listed in both skip lists', function () {
    fakeDumpTool(true);

    $this->post(route('backup-plans.store'), validPlanInput(['excluded_tables' => "sessions\ncache", 'excluded_table_data' => 'cache, jobs']))
        ->assertSessionHasErrors(['excluded_table_data' => 'cache is already skipped completely. List each table in only one box.']);
});

it('treats unticked options as off', function () {
    $input = validPlanInput();
    unset($input['single_transaction'], $input['include_routines'], $input['is_active']);

    $this->post(route('backup-plans.store'), $input)->assertRedirect();

    expect(BackupPlan::query()->sole())
        ->single_transaction->toBeFalse()
        ->include_routines->toBeFalse()
        ->is_active->toBeFalse();
});

it('rejects invalid plan input', function (array $overrides, string $field) {
    $this->post(route('backup-plans.store'), validPlanInput($overrides))->assertSessionHasErrors($field);

    expect(BackupPlan::query()->count())->toBe(0);
})->with([
    'bad cron' => [['schedule' => 'every day'], 'schedule'],
    'keep zero' => [['keep_last' => 0], 'keep_last'],
    'unknown format' => [['format' => 'zip'], 'format'],
    'missing database' => [['database_name' => ''], 'database_name'],
    'unknown server' => [['database_server_id' => 999], 'database_server_id'],
    'unsafe folder' => [['folder' => '../etc'], 'folder'],
    'hidden traversal' => [['folder' => 'shop/../../etc'], 'folder'],
    'unsafe table' => [['excluded_tables' => 'users; DROP'], 'excluded_tables.0'],
    'unsafe data-only table' => [['excluded_table_data' => 'users`'], 'excluded_table_data.0'],
]);

it('shows a plan with its history', function () {
    $plan = BackupPlan::factory()->create();
    BackupRun::factory()->for($plan)->succeeded()->count(3)->create();

    $this->get(route('backup-plans.show', $plan))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('backup-plans/show')
            ->where('plan.id', $plan->id)
            ->where('plan.stored_backups_count', 3)
            ->has('runs.data', 3)
            ->where('hasUnfinishedRun', false));
});

it('removes old backups right away when keep_last is lowered', function () {
    $disk = fakeBackupStorage();
    $plan = BackupPlan::factory()->create(['keep_last' => 5]);
    $runs = BackupRun::factory()->for($plan)->succeeded()->count(4)->create();
    $runs->each(fn (BackupRun $run) => $disk->put($run->file_path, 'x'));

    $this->put(route('backup-plans.update', $plan), validPlanInput([
        'database_server_id' => $plan->database_server_id,
        'backup_destination_id' => $plan->backup_destination_id,
        'keep_last' => 2,
    ]))->assertRedirect(route('backup-plans.show', $plan));

    expect($plan->storedBackups()->count())->toBe(2)
        ->and(count($disk->allFiles()))->toBe(2);
});

it('queues a manual backup once even when clicked twice', function () {
    Queue::fake();
    $plan = BackupPlan::factory()->create();

    $this->post(route('backup-plans.run', $plan))->assertRedirect();
    $this->post(route('backup-plans.run', $plan))->assertRedirect();

    expect($plan->runs()->count())->toBe(1)
        ->and($plan->runs()->first()->trigger)->toBe(BackupTrigger::Manual);
    Queue::assertPushed(RunBackup::class, 1);
});

it('runs a queued manual backup end to end', function () {
    config(['backup.temporary_directory' => storage_path('framework/testing/backup-tmp')]);
    $disk = fakeBackupStorage();
    fakeWorkingDumper();
    $plan = BackupPlan::factory()->create();

    $this->post(route('backup-plans.run', $plan))->assertRedirect();

    $run = $plan->runs()->sole();
    expect($run->status->value)->toBe('succeeded');
    $disk->assertExists($run->file_path);
});

it('deletes a plan but keeps its files in storage', function () {
    $disk = fakeBackupStorage();
    $plan = BackupPlan::factory()->create();
    $run = BackupRun::factory()->for($plan)->succeeded()->create();
    $disk->put($run->file_path, 'x');

    $this->delete(route('backup-plans.destroy', $plan))->assertRedirect(route('backup-plans.index'));

    expect(BackupPlan::query()->count())->toBe(0)
        ->and(BackupRun::query()->count())->toBe(0);
    $disk->assertExists($run->file_path);
});

it('will not delete a plan while a backup is running', function () {
    $plan = BackupPlan::factory()->create();
    BackupRun::factory()->for($plan)->running()->create();

    $this->delete(route('backup-plans.destroy', $plan))->assertRedirect();

    expect(BackupPlan::query()->count())->toBe(1);
});

it('redirects downloads to a short-lived storage link', function () {
    $disk = fakeBackupStorage();
    $disk->buildTemporaryUrlsUsing(fn (string $path) => "https://storage.test/{$path}?signature=abc");
    $run = BackupRun::factory()->succeeded()->create(['file_path' => 'shop/shop_2026.sql.gz']);

    $this->get(route('backup-runs.download', $run))
        ->assertRedirect('https://storage.test/shop/shop_2026.sql.gz?signature=abc');
});

it('refuses to download a backup that cleanup removed', function () {
    fakeBackupStorage();
    $run = BackupRun::factory()->pruned()->create();

    $this->from(route('dashboard'))
        ->get(route('backup-runs.download', $run))
        ->assertRedirect(route('dashboard'));
});
