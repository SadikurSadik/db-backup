<?php

use App\Models\BackupDestination;
use App\Models\BackupPlan;
use App\Models\DatabaseServer;
use App\Models\User;
use App\Services\Backup\DatabaseServerInspector;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('stores a database server with an encrypted password', function () {
    $this->post(route('database-servers.store'), [
        'name' => 'Production',
        'driver' => 'mariadb',
        'host' => 'db.internal',
        'port' => 3306,
        'username' => 'backup',
        'password' => 'Sup3r-Secret!',
    ])->assertRedirect();

    $server = DatabaseServer::query()->sole();
    expect($server->password)->toBe('Sup3r-Secret!')
        ->and(DB::table('database_servers')->value('password'))->not->toContain('Sup3r-Secret!');
});

it('keeps the stored password when the field is left empty on update', function () {
    $server = DatabaseServer::factory()->create(['password' => 'original']);

    $this->put(route('database-servers.update', $server), [
        'name' => 'Renamed',
        'driver' => 'mysql',
        'host' => $server->host,
        'port' => 3307,
        'username' => $server->username,
        'password' => '',
    ])->assertRedirect(route('database-servers.index'));

    expect($server->refresh())
        ->name->toBe('Renamed')
        ->port->toBe(3307)
        ->password->toBe('original');
});

it('never sends passwords or keys to the browser', function () {
    DatabaseServer::factory()->create(['password' => 'db-secret-value']);
    BackupDestination::factory()->create(['access_key' => 'DO00ABCDEFGH1234', 'secret_key' => 'bucket-secret-value']);

    $this->get(route('database-servers.index'))->assertOk()->assertDontSee('db-secret-value');
    $this->get(route('backup-destinations.index'))
        ->assertOk()
        ->assertDontSee('bucket-secret-value')
        ->assertDontSee('DO00ABCDEFGH1234')
        ->assertInertia(fn (Assert $page) => $page->where('destinations.0.access_key_hint', '••••1234'));
});

it('reports a successful connection test', function () {
    $server = DatabaseServer::factory()->create();
    $this->mock(DatabaseServerInspector::class)
        ->shouldReceive('databases')
        ->once()
        ->andReturn(['shop', 'shipping']);

    $this->from(route('database-servers.index'))
        ->post(route('database-servers.test', $server))
        ->assertRedirect(route('database-servers.index'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Connected. 2 databases are available.']);
});

it('reports a failed connection test', function () {
    $server = DatabaseServer::factory()->create(['host' => '127.0.0.1', 'port' => 1]);

    $this->from(route('database-servers.index'))
        ->post(route('database-servers.test', $server))
        ->assertInertiaFlash('toast.type', 'error');
});

it('will not delete a server or storage that a plan uses', function () {
    $plan = BackupPlan::factory()->create();

    $this->delete(route('database-servers.destroy', $plan->database_server_id))->assertRedirect();
    $this->delete(route('backup-destinations.destroy', $plan->backup_destination_id))->assertRedirect();

    expect(DatabaseServer::query()->count())->toBe(1)
        ->and(BackupDestination::query()->count())->toBe(1);
});

it('stores storage with encrypted keys and a cleaned folder', function () {
    $this->post(route('backup-destinations.store'), [
        'name' => 'Spaces',
        'endpoint' => 'https://ams3.digitaloceanspaces.com/',
        'region' => 'ams3',
        'bucket' => 'company-backups',
        'access_key' => 'DO00KEY',
        'secret_key' => 'secret',
        'path_prefix' => '/databases/',
    ])->assertRedirect(route('backup-destinations.index'));

    expect(BackupDestination::query()->sole())
        ->endpoint->toBe('https://ams3.digitaloceanspaces.com')
        ->path_prefix->toBe('databases')
        ->use_path_style_endpoint->toBeFalse()
        ->secret_key->toBe('secret');
});

it('rejects an invalid bucket name', function () {
    $this->post(route('backup-destinations.store'), [
        'name' => 'Spaces',
        'endpoint' => 'https://ams3.digitaloceanspaces.com',
        'region' => 'ams3',
        'bucket' => 'My_Bucket',
        'access_key' => 'key',
        'secret_key' => 'secret',
    ])->assertSessionHasErrors('bucket');
});

it('tests storage by writing, reading and deleting a file', function () {
    $disk = fakeBackupStorage();
    $destination = BackupDestination::factory()->create(['path_prefix' => 'dbs']);

    $this->from(route('backup-destinations.index'))
        ->post(route('backup-destinations.test', $destination))
        ->assertInertiaFlash('toast.type', 'success');

    expect($disk->allFiles())->toBeEmpty();
});
