<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var list<array{name: string, slug: string, description: string}>
     */
    private array $spaces = [
        [
            'name' => 'Introductions',
            'slug' => 'introductions',
            'description' => 'Say hello, share what you want to build, and meet other learners.',
        ],
        [
            'name' => 'Build Help',
            'slug' => 'build-help',
            'description' => 'Stuck on a Step or a Checkpoint? Ask here and get unstuck.',
        ],
        [
            'name' => 'Show Your Work',
            'slug' => 'show-your-work',
            'description' => 'Share what you finished, what you learned, and the Showcase you published.',
        ],
    ];

    public function up(): void
    {
        $adminId = DB::table('users')->where('role', 'superadmin')->orderBy('id')->value('id');
        $now = now();

        $security = DB::table('spaces')->where('slug', 'security-venerabillities')->first();

        if ($security) {
            $threadIds = DB::table('threads')->where('space_id', $security->id)->pluck('id');

            DB::table('thread_posts')->whereIn('thread_id', $threadIds)->delete();
            DB::table('threads')->where('space_id', $security->id)->delete();
            DB::table('spaces')->where('id', $security->id)->delete();
        }

        foreach ($this->spaces as $space) {
            DB::table('spaces')->updateOrInsert(
                ['slug' => $space['slug']],
                [
                    'name' => $space['name'],
                    'description' => $space['description'],
                    'topic_id' => null,
                    'created_by' => $adminId,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }

        $spaceIds = DB::table('spaces')
            ->whereIn('slug', array_column($this->spaces, 'slug'))
            ->pluck('id', 'slug');

        $threads = [
            [
                'space' => 'introductions',
                'title' => 'Welcome to Praxcamp — start here',
                'slug' => 'welcome-to-praxcamp',
                'body' => "Welcome. This is the place to say hello and share what you are working towards.\n\nThree prompts to get you started:\n\n1. What do you want to build first?\n2. What are you learning on — a phone, a laptop, or both?\n3. What is one small win you want this week?\n\nYou do not need a polished answer. A sentence is enough. Reply below and meet someone else in the same place.",
                'pinned' => true,
            ],
            [
                'space' => 'build-help',
                'title' => 'How to ask for help so you get unstuck faster',
                'slug' => 'how-to-ask-for-help',
                'body' => "When a Step or Checkpoint does not work, include these four things:\n\n- The Build and Step you are on.\n- What you expected to happen.\n- What happened instead.\n- The exact error text, pasted as text if you can.\n\nA screenshot is useful, but the error text is what someone can search and fix. Keep it short; you can always add more detail in a reply.",
                'pinned' => true,
            ],
            [
                'space' => 'show-your-work',
                'title' => 'What did you finish this week?',
                'slug' => 'what-did-you-finish-this-week',
                'body' => "Finished a Build or a Checkpoint? Share it here.\n\nTell us:\n\n- What you built.\n- One thing that finally made sense.\n- One thing you would do differently next time.\n\nIf you published a Showcase, add the link. Learner-documented work is welcome; it does not have to be perfect.",
                'pinned' => false,
            ],
        ];

        if ($adminId === null) {
            return;
        }

        foreach ($threads as $thread) {
            $spaceId = $spaceIds[$thread['space']] ?? null;

            if ($spaceId === null) {
                continue;
            }

            DB::table('threads')->updateOrInsert(
                ['slug' => $thread['slug']],
                [
                    'space_id' => $spaceId,
                    'user_id' => $adminId,
                    'title' => $thread['title'],
                    'body' => $thread['body'],
                    'status' => 'published',
                    'is_pinned' => $thread['pinned'],
                    'last_activity_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }
    }

    public function down(): void
    {
        $spaceIds = DB::table('spaces')
            ->whereIn('slug', array_column($this->spaces, 'slug'))
            ->pluck('id');

        $threadIds = DB::table('threads')->whereIn('space_id', $spaceIds)->pluck('id');

        DB::table('thread_posts')->whereIn('thread_id', $threadIds)->delete();
        DB::table('threads')->whereIn('space_id', $spaceIds)->delete();
        DB::table('spaces')->whereIn('id', $spaceIds)->delete();
    }
};
