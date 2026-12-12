<?php

use App\Support\Seo\PageMeta;
use Livewire\Component;

new class extends Component
{
    public string $version = '';

    public function mount(): void
    {
        $this->version = (string) config('legal.terms_version');

        PageMeta::share(
            'Terms: Praxcamp',
            'The terms for using Praxcamp, buying passes, publishing content and sharing Showcases.',
        );
    }
};
?>

<div class="mx-auto max-w-[760px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">Legal</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Terms of use</h1>
        <p class="text-muted">Version {{ $version }}. Last updated 11 December 2026.</p>
    </div>

    <article class="lesson mt-8 space-y-5 text-muted">
        <section>
            <h2 class="text-xl font-bold text-fg">1. What Praxcamp is</h2>
            <p>Praxcamp is a project-based learning platform. Learners work through Builds made of small Steps, document their work in Showcases, and publish a Portfolio. Approved Mentors and the superadmin publish learning content.</p>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">2. Accounts</h2>
            <p>You can sign in with Google or with an email address and password. You are responsible for keeping your sign-in method secure. Do not share your account or use someone else’s account.</p>
            <p>You must give accurate profile details. Your username is public and appears in your Portfolio link. You can change it once.</p>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">3. Passes and payments</h2>
            <p>Access to pass-only content is sold as a Day Pass or Week Pass. Prices and durations are shown before checkout. Passes do not renew automatically. A new pass starts after your current pass ends.</p>
            <p>Payments are processed by Bachs.io. We do not store your card or bank details. A payment is confirmed only after Bachs confirms it to our server. Refunds and pass revocation are handled by the superadmin according to the refund policy in force at the time.</p>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">4. Free content and previews</h2>
            <p>Some Builds are free. Mentors may mark a limited number of Steps as free previews. Public Path overviews and public Showcases stay open. Your own Showcases, Portfolio and saved Checkpoint answers are never locked.</p>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">5. Content and conduct</h2>
            <p>Do not upload harmful, illegal, hateful or misleading content. Do not attack the platform, other learners or third-party systems. Do not use Praxcamp for medical, legal or financial advice. Mentors must follow the Publisher guide and submit content for review where required.</p>
            <p>We may remove content, restrict accounts or ban accounts that break these terms or put other people at risk.</p>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">6. Your work</h2>
            <p>You keep ownership of the work you create. By publishing a Showcase, you allow Praxcamp to display it on your Portfolio and in public areas you chose. You can make a Showcase private or unlisted at any time.</p>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">7. Changes</h2>
            <p>We may update these terms. If a change is material, we will ask you to accept the new version before you continue using the platform.</p>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">8. Contact</h2>
            <p>Questions about these terms? Use the Contact page or email {{ app(\App\Support\PlatformSettings::class)->contactEmail() ?? 'hello@praxcamp.app' }}.</p>
        </section>
    </article>
</div>
