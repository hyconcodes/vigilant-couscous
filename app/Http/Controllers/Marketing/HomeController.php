<?php

namespace App\Http\Controllers\Marketing;

use App\Enums\AccessType;
use App\Enums\Visibility;
use App\Http\Controllers\Controller;
use App\Models\Build;
use App\Models\Plan;
use App\Models\Showcase;
use App\Support\PlatformSettings;
use App\Support\Seo\PageMeta;
use App\Support\Seo\Schema;
use Illuminate\Contracts\View\View;

final class HomeController extends Controller
{
    public function __invoke(PlatformSettings $platform): View
    {
        $brand = $platform->name();

        PageMeta::share(
            $brand.': Start from Zero. Learn by Building',
            $brand.' helps beginners start from zero and learn by building real projects across web, apps, data, marketing, cybersecurity and AI. Get help from Beth and share your portfolio.',
        );

        $plans = Plan::query()->active()->orderBy('sort_order')->get();

        $freeBuilds = Build::query()
            ->published()
            ->where('access', AccessType::Free->value)
            ->where('visibility', Visibility::Public->value)
            ->withSum('steps', 'est_minutes')
            ->latest('published_at')
            ->limit(3)
            ->get();

        $exampleShowcase = Showcase::query()
            ->publiclyListed()
            ->with('user')
            ->latest('published_at')
            ->first();

        $faqs = [
            [
                'q' => 'How does a pass work?',
                'a' => 'Pay once for a Day Pass, a Week Pass, or a Flex Pass with the hours you choose. You get full access to everything until it ends. When you want to learn again, pick another.',
            ],
            [
                'q' => 'Do passes renew automatically?',
                'a' => 'No. A pass ends when its time is up and nothing is charged again unless you buy another.',
            ],
            [
                'q' => 'What stays free?',
                'a' => 'Your first Build, free preview Steps, public Path overviews and public Showcases. Your own Showcases and Portfolio are never locked, even without a pass.',
            ],
            [
                'q' => 'Who helps when I am stuck?',
                'a' => 'Beth, the learning companion, can explain the part you are on, break it down, or walk you through it step by step.',
            ],
            [
                'q' => 'Can I learn on my phone?',
                'a' => 'Yes. It is built to work well on a phone first. For serious coding later a laptop helps, even a shared one.',
            ],
        ];

        return view('public.home', [
            'brand' => $brand,
            'plans' => $plans,
            'freeBuilds' => $freeBuilds,
            'exampleShowcase' => $exampleShowcase,
            'showPasswordBanner' => $this->showPasswordBanner(),
            'faqs' => $faqs,
            'steps' => [
                ['title' => 'Tell us your goal', 'body' => 'A short quiz on what you want and where you are today.'],
                ['title' => 'Follow your Path', 'body' => 'Beginners start on the Zero Path, one small step at a time.'],
                ['title' => 'Build and get help', 'body' => 'Do real checkpoints. Ask Beth when you are stuck.'],
                ['title' => 'Share your Showcase', 'body' => 'Turn what you built into a page you can show anyone.'],
            ],
            'available' => (bool) config('features.pass_checkout', true),
            'schemas' => [Schema::organization(), Schema::website(), Schema::faq($faqs)],
        ]);
    }

    private function showPasswordBanner(): bool
    {
        $user = auth()->user();

        if (! $user || $user->hasPassword() || ! $user->password_setup_sent_at) {
            return false;
        }

        return $user->password_setup_sent_at->gte(now()->subDays(7));
    }
}
