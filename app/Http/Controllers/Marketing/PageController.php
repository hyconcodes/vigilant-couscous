<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Support\Content\MarkdownRenderer;
use App\Support\PlatformSettings;
use App\Support\Seo\PageMeta;
use App\Support\Seo\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

final class PageController extends Controller
{
    private const LEGAL_LAST_UPDATED = '19 December 2026';

    public function howItWorks(PlatformSettings $platform): View
    {
        $brand = $platform->name();

        PageMeta::share(
            'How it works: '.$brand,
            'From your first goal to your first Showcase, '.$brand.' breaks learning into small Steps with real checkpoints.',
        );

        $faqs = [
            [
                'q' => 'Do I need to know how to code?',
                'a' => 'No. The Zero Path starts from the beginning. Each Step gives you the next small action.',
            ],
            [
                'q' => 'How long is a Step?',
                'a' => 'Most Steps take about ten minutes. You can finish one in a short break and come back later.',
            ],
            [
                'q' => 'Can I stop and come back?',
                'a' => 'Yes. Your progress and saved answers stay with your account, so you can pick up where you left off.',
            ],
        ];

        return view('public.how-it-works', [
            'brand' => $brand,
            'faqs' => $faqs,
            'schemas' => [Schema::faq($faqs)],
        ]);
    }

    public function pricing(PlatformSettings $platform): View
    {
        $brand = $platform->name();

        PageMeta::share(
            'Pricing: '.$brand,
            'A Day Pass or Week Pass unlocks every '.$brand.' Build, Course, Playlist and Path. Your first Build is free.',
        );

        $faqs = [
            [
                'q' => 'How does a pass work?',
                'a' => 'Pay once for a Day Pass or a Week Pass. You get full access to everything until it ends. When you want to learn again, pick another.',
            ],
            [
                'q' => 'Do passes renew automatically?',
                'a' => 'No. A pass ends when its time is up and nothing is charged again unless you buy another.',
            ],
            [
                'q' => 'What stays free?',
                'a' => 'Your first Build, free preview Steps, public Path overviews and public Showcases. Your own Showcases and Portfolio are never locked.',
            ],
            [
                'q' => 'Can I learn on my phone?',
                'a' => 'Yes. The experience works on a phone first. For serious coding later, a laptop helps, even a shared one.',
            ],
        ];

        return view('public.pricing', [
            'brand' => $brand,
            'plans' => Plan::query()->active()->orderBy('sort_order')->get(),
            'available' => (bool) config('features.pass_checkout', true),
            'faqs' => $faqs,
            'schemas' => [Schema::faq($faqs)],
        ]);
    }

    public function contact(PlatformSettings $platform): View
    {
        $brand = $platform->name();
        $email = $this->contactEmail($platform);

        PageMeta::share(
            'Contact: '.$brand,
            'Contact the '.$brand.' team for help with learning, publishing, passes or your account.',
        );

        return view('public.contact', [
            'brand' => $brand,
            'contactEmail' => $email,
            'bodyHtml' => MarkdownRenderer::toHtml($this->legalFile('contact')),
        ]);
    }

    public function about(PlatformSettings $platform): View
    {
        $brand = $platform->name();
        $markdown = $this->legalFile('about');
        $toc = $this->legalToc($markdown);
        $socialLinks = $platform->socialLinks();

        if ($socialLinks !== []) {
            $toc[] = ['id' => 'find-us', 'title' => 'Find us online'];
        }

        PageMeta::share(
            'About: '.$brand,
            $brand.' helps beginners start from zero and learn by building small, real projects with a Portfolio they can share.',
        );

        return view('public.about', [
            'brand' => $brand,
            'description' => 'A project-based learning platform. Start from zero, build real things in small Steps, and share the proof in a Portfolio.',
            'bodyHtml' => $this->legalHtml($markdown),
            'toc' => $toc,
            'socialLinks' => $socialLinks,
        ]);
    }

    public function terms(PlatformSettings $platform): View
    {
        return $this->legal(
            $platform,
            'terms',
            'Terms',
            'Terms of Service',
            'The rules for using Praxcamp, and what you and we agree to.',
        );
    }

    public function privacy(PlatformSettings $platform): View
    {
        return $this->legal(
            $platform,
            'privacy',
            'Privacy',
            'Privacy Policy',
            'What Praxcamp collects, how we use it, and the choices you have.',
        );
    }

    private function legal(PlatformSettings $platform, string $file, string $title, string $heading, string $description): View
    {
        $brand = $platform->name();
        $markdown = $this->legalFile($file);
        $bodyHtml = $this->legalHtml($markdown);

        PageMeta::share($title.': '.$brand, $description);

        return view('public.legal', [
            'brand' => $brand,
            'title' => $heading,
            'description' => $description,
            'bodyHtml' => $bodyHtml,
            'toc' => $this->legalToc($markdown),
            'lastUpdated' => self::LEGAL_LAST_UPDATED,
            'contactEmail' => $this->contactEmail($platform),
        ]);
    }

    /**
     * @return list<array{id: string, title: string}>
     */
    private function legalToc(string $markdown): array
    {
        preg_match_all('/^##\s+(.+)$/m', $markdown, $matches);

        return collect($matches[1] ?? [])
            ->map(fn (string $title): array => [
                'id' => $this->legalAnchor($title),
                'title' => trim($title),
            ])
            ->values()
            ->all();
    }

    private function legalAnchor(string $title): string
    {
        $title = preg_replace('/^\d+\.\s*/', '', trim($title)) ?? $title;

        return Str::slug($title);
    }

    private function legalHtml(string $markdown): string
    {
        $html = MarkdownRenderer::toHtml($markdown);
        $used = [];

        return preg_replace_callback('/<h2>(.*?)<\/h2>/s', function (array $match) use (&$used): string {
            $title = trim(strip_tags($match[1]));
            $base = $this->legalAnchor($title);
            $id = $base;
            $suffix = 2;

            while (in_array($id, $used, true)) {
                $id = $base.'-'.$suffix;
                $suffix++;
            }

            $used[] = $id;

            return '<h2 id="'.e($id).'">'.$match[1].'</h2>';
        }, $html) ?? $html;
    }

    private function contactEmail(PlatformSettings $platform): ?string
    {
        $email = config('legal.contact_email') ?: $platform->contactEmail();

        return is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    private function legalFile(string $name): string
    {
        $path = resource_path('legal/'.$name.'.md');

        return is_file($path) ? (string) file_get_contents($path) : '[YOUR LEGAL TEXT]';
    }
}
