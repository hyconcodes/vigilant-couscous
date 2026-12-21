<?php

namespace App\Console\Commands;

use App\Enums\ShowcaseStatus;
use App\Enums\StepProgressStatus;
use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Path;
use App\Models\Showcase;
use App\Models\StepProgress;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class DemoCompleteLearning extends Command
{
    protected $signature = 'demo:complete-learning {--email= : Account email (defaults to the first superadmin)}';

    protected $description = 'Complete every published Build, Course and Path for an account and publish a public Showcase per Build (local demo data).';

    public function handle(): int
    {
        $email = (string) ($this->option('email') ?? '');

        $user = $email !== ''
            ? User::query()->whereRaw('lower(email) = ?', [mb_strtolower($email)])->first()
            : User::query()->where('role', 'superadmin')->orderBy('id')->first();

        if (! $user) {
            $this->error('No matching account.');

            return self::FAILURE;
        }

        $builds = Build::query()->published()->with(['steps', 'topic'])->get();
        $this->info("Completing {$builds->count()} published Builds for {$user->email}…");

        foreach ($builds as $build) {
            Enrollment::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'enrollable_type' => Build::class,
                    'enrollable_id' => $build->id,
                ],
                [
                    'started_at' => now()->subDays(7),
                    'completed_at' => now(),
                ],
            );

            foreach ($build->steps as $step) {
                StepProgress::query()->updateOrCreate(
                    ['user_id' => $user->id, 'step_id' => $step->id],
                    ['status' => StepProgressStatus::Completed, 'completed_at' => now()],
                );
            }

            $slug = Str::slug($build->title);
            $slug = mb_substr($slug !== '' ? $slug : 'build-'.$build->id, 0, 150).'-'.$build->id;

            Showcase::query()->updateOrCreate(
                ['user_id' => $user->id, 'build_id' => $build->id],
                [
                    'slug' => $slug,
                    'title' => $build->title,
                    'summary_final' => $build->summary ?: 'A learner-documented walkthrough of this Build, completed step by step.',
                    'skills' => $build->topic?->name ? [$build->topic->name] : null,
                    'challenges' => 'I worked through each Step, kept my notes, and documented the finished result.',
                    'visibility' => Visibility::Public,
                    'status' => ShowcaseStatus::Published,
                    'published_at' => now(),
                ],
            );
        }

        foreach (Course::query()->published()->get() as $course) {
            Enrollment::query()->updateOrCreate(
                ['user_id' => $user->id, 'enrollable_type' => Course::class, 'enrollable_id' => $course->id],
                ['started_at' => now()->subDays(7), 'completed_at' => now()],
            );
        }

        foreach (Path::query()->published()->get() as $path) {
            Enrollment::query()->updateOrCreate(
                ['user_id' => $user->id, 'enrollable_type' => Path::class, 'enrollable_id' => $path->id],
                ['started_at' => now()->subDays(7), 'completed_at' => now()],
            );
        }

        $this->info("Done. Public portfolio: /u/{$user->username}");

        return self::SUCCESS;
    }
}
