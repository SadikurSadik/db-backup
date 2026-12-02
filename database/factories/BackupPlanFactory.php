<?php

namespace Database\Factories;

use App\Enums\BackupFormat;
use App\Models\BackupDestination;
use App\Models\BackupPlan;
use App\Models\DatabaseServer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BackupPlan>
 */
class BackupPlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $database = fake()->unique()->lexify('app_????_db');

        return [
            'name' => str($database)->headline()->toString(),
            'database_server_id' => DatabaseServer::factory(),
            'backup_destination_id' => BackupDestination::factory(),
            'database_name' => $database,
            'folder' => null,
            'format' => BackupFormat::SqlGz,
            'schedule' => '0 2 * * *',
            'keep_last' => 7,
            'single_transaction' => true,
            'include_routines' => true,
            'excluded_tables' => [],
            'excluded_table_data' => [],
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    public function format(BackupFormat $format): static
    {
        return $this->state(fn (): array => ['format' => $format]);
    }
}
