<?php

namespace Database\Factories;

use App\Enums\DatabaseDriver;
use App\Models\DatabaseServer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DatabaseServer>
 */
class DatabaseServerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true).' server',
            'driver' => DatabaseDriver::MySql,
            'host' => '127.0.0.1',
            'port' => 3306,
            'username' => 'backup',
            'password' => 'secret',
        ];
    }
}
