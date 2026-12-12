<?php

use App\Support\Seo\PageMeta;
use Livewire\Component;

new class extends Component
{
    public function mount(): void
    {
        PageMeta::share(
            'Privacy: Praxcamp',
            'How Praxcamp collects, uses and protects your account, learning and payment data.',
        );
    }
};
?>

<div class="mx-auto max-w-[760px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">Legal</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Privacy Policy</h1>
        <p class="text-muted">Last updated 11 December 2026.</p>
    </div>

    <article class="lesson mt-8 space-y-5 text-muted">
        <section>
            <h2 class="text-xl font-bold text-fg">1. What we collect</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>Account details: name, username, email, country and profile details you add.</li>
                <li>Sign-in details: a password hash if you create a password, and your Google account ID and email if you connect Google.</li>
                <li>Learning activity: enrollments, Step progress, Checkpoint answers and Showcases you publish.</li>
                <li>Payments: order status, plan, amount and the Bachs reference. We do not store card or bank details.</li>
                <li>Technical data needed to run the service, such as session data, security logs and push subscription details.</li>
            </ul>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">2. Google sign-in</h2>
            <p>When you use Google, we ask only for your basic profile and email: openid, email and profile. We do not request access to Gmail, Drive or other Google services. We do not store Google access or refresh tokens.</p>
            <p>If Google provides a profile picture, we download a copy to our own storage and serve that copy. We do not hotlink Google images. You can replace it with your own upload in Settings.</p>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">3. How we use data</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>To create and secure your account.</li>
                <li>To save your progress and show your Portfolio.</li>
                <li>To confirm pass payments and provide access.</li>
                <li>To send service messages such as receipts, password setup links and security notices.</li>
                <li>To review content, prevent abuse and keep the platform safe.</li>
            </ul>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">4. Sharing</h2>
            <p>We use Bachs.io to process payments, an email provider to send account email, and infrastructure providers to host the service and files. We do not sell your personal data. We may share data when the law requires it or to protect the platform and its users.</p>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">5. Retention</h2>
            <p>We keep account and learning data while your account is open. Payment and security records may be kept longer where needed for accounting, fraud prevention or legal reasons. Learning event data is aggregated or deleted according to the retention setting in force.</p>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">6. Your choices</h2>
            <p>You can edit your profile, change your username once, replace or remove your avatar, disconnect Google when you have another way to sign in, and choose whether a Showcase is public, unlisted or private. You can contact us to request access, correction or deletion of your account data.</p>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">7. Security</h2>
            <p>Passwords are stored as hashes. We verify Bachs webhooks, keep secrets in environment configuration, and limit access to admin tools. No online service can promise perfect security, but we work to protect your data and fix problems quickly.</p>
        </section>

        <section>
            <h2 class="text-xl font-bold text-fg">8. Contact</h2>
            <p>Privacy questions? Use the Contact page or email {{ app(\App\Support\PlatformSettings::class)->contactEmail() ?? 'hello@praxcamp.app' }}.</p>
        </section>
    </article>
</div>
