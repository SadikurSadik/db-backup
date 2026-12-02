<?php

namespace Database\Factories;

use App\Models\BackupDestination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BackupDestination>
 */
class BackupDestinationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'DigitalOcean Spaces',
            'endpoint' => 'https://ams3.digitaloceanspaces.com',
            'region' => 'ams3',
            'bucket' => 'backups-'.fake()->unique()->lexify('????'),
            'access_key' => 'DO00'.fake()->regexify('[A-Z0-9]{16}'),
            'secret_key' => fake()->sha256(),
            'path_prefix' => null,
            'use_path_style_endpoint' => false,
        ];
    }
}
