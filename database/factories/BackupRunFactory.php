<?php

namespace Database\Factories;

use App\Enums\BackupRunStatus;
use App\Enums\BackupTrigger;
use App\Models\BackupPlan;
use App\Models\BackupRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BackupRun>
 */
class BackupRunFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'backup_plan_id' => BackupPlan::factory(),
            'status' => BackupRunStatus::Queued,
            'trigger' => BackupTrigger::Scheduled,
        ];
    }

    public function succeeded(): static
    {
        return $this->state(function (): array {
            $finishedAt = fake()->dateTimeBetween('-30 days');

            return [
                'status' => BackupRunStatus::Succeeded,
                'file_path' => 'backups/'.fake()->uuid().'.sql.gz',
                'file_size' => fake()->numberBetween(50_000, 500_000_000),
                'checksum' => fake()->sha256(),
                'started_at' => (clone $finishedAt)->modify('-2 minutes'),
                'finished_at' => $finishedAt,
            ];
        });
    }

    public function failed(string $error = 'mysqldump: Got error: 1045: Access denied'): static
    {
        return $this->state(fn (): array => [
            'status' => BackupRunStatus::Failed,
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
            'error' => $error,
        ]);
    }

    public function running(): static
    {
        return $this->state(fn (): array => [
            'status' => BackupRunStatus::Running,
            'started_at' => now(),
        ]);
    }

    public function pruned(): static
    {
        return $this->succeeded()->state(fn (): array => ['pruned_at' => now()]);
    }
}
