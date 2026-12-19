<?php

namespace Database\Factories;

use App\Models\ServerMetricSample;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServerMetricSample>
 */
class ServerMetricSampleFactory extends Factory
{
    protected $model = ServerMetricSample::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'captured_at' => now(),
            'source' => 'mcp',
            'cpu_percent' => fake()->randomFloat(2, 0, 100),
            'mem_used_mb' => fake()->numberBetween(200, 1800),
            'mem_limit_mb' => 2048,
            'io_kbps' => fake()->numberBetween(0, 51200),
            'iops' => fake()->numberBetween(0, 1024),
            'processes' => fake()->numberBetween(0, 200),
            'entry_processes' => fake()->numberBetween(0, 30),
            'disk_used_mb' => fake()->numberBetween(100, 4000),
            'inodes_used' => fake()->numberBetween(500, 100000),
            'ttfb_ms' => fake()->numberBetween(80, 900),
            'ssl_days_left' => fake()->numberBetween(0, 300),
        ];
    }

    public function cpu(float $percent): static
    {
        return $this->state(fn (): array => ['cpu_percent' => $percent]);
    }
}
