<?php

namespace Database\Seeders;

use App\Models\Topic;
use Illuminate\Database\Seeder;

class TopicSeeder extends Seeder
{
    public function run(): void
    {
        $topics = [
            'Web development' => 'web-development',
            'App development' => 'app-development',
            'Data' => 'data',
            'Marketing' => 'marketing',
            'Cybersecurity' => 'cybersecurity',
            'Software' => 'software',
            'Hardware' => 'hardware',
            'AI' => 'ai',
        ];

        $position = 0;

        foreach ($topics as $name => $slug) {
            Topic::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'position' => $position++],
            );
        }
    }
}
