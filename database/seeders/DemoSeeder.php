<?php

namespace Database\Seeders;

use App\Enums\BackupFormat;
use App\Models\BackupDestination;
use App\Models\BackupPlan;
use App\Models\BackupRun;
use App\Models\DatabaseServer;
use Illuminate\Database\Seeder;

/**
 * Sample servers, storage, plans and history for trying out the interface.
 * The connection details are placeholders, so backups started from this data will fail.
 */
class DemoSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $server = DatabaseServer::factory()->create(['name' => 'Production MariaDB', 'driver' => 'mariadb', 'host' => '127.0.0.1', 'port' => 3399]);
        $spaces = BackupDestination::factory()->create(['name' => 'Spaces – Amsterdam', 'bucket' => 'demo-backups', 'path_prefix' => 'databases']);

        $shipping = BackupPlan::factory()->for($server)->for($spaces)->create([
            'name' => 'Shipping', 'database_name' => 'shipping_db', 'schedule' => '0 2 * * *', 'keep_last' => 7,
        ]);
        foreach (range(6, 0) as $daysAgo) {
            BackupRun::factory()->for($shipping)->succeeded()->create([
                'finished_at' => now()->subDays($daysAgo)->setTime(2, 3),
                'started_at' => now()->subDays($daysAgo)->setTime(2, 0),
                'file_size' => 180_000_000 + $daysAgo * 1_500_000,
                'file_path' => 'databases/shipping_db/shipping_db_'.now()->subDays($daysAgo)->format('Y-m-d').'_020000.sql.gz',
            ]);
        }

        $accounting = BackupPlan::factory()->for($server)->for($spaces)->format(BackupFormat::SqlZst)->create([
            'name' => 'Accounting', 'database_name' => 'accounting_db', 'schedule' => '0 */6 * * *', 'keep_last' => 12,
        ]);
        BackupRun::factory()->for($accounting)->succeeded()->count(4)->create();
        BackupRun::factory()->for($accounting)->failed('mysqldump: Got error: 2013: Lost connection to server during query when dumping table `ledger_entries`')->create();

        BackupPlan::factory()->for($server)->for($spaces)->inactive()->create([
            'name' => 'Website', 'database_name' => 'website_db', 'schedule' => '0 3 * * 0', 'keep_last' => 4,
        ]);
    }
}
