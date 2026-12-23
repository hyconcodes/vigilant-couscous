<?php

use App\Enums\BuildStatus;
use App\Enums\Role;
use App\Models\AdminEmail;
use App\Models\AuditLog;
use App\Models\Build;
use App\Models\Course;
use App\Models\MentorApplication;
use App\Models\NewsletterSubscriber;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public int $pendingApplications = 0;

    public int $mentors = 0;

    public int $learners = 0;

    public int $auditEntries = 0;

    public int $pendingReviews = 0;

    public int $subscribers = 0;

    public int $sentEmails = 0;

    public function mount(): void
    {
        Gate::authorize('access-admin');

        $this->pendingApplications = MentorApplication::query()->pending()->count();
        $this->mentors = User::query()->where('role', Role::Mentor)->count();
        $this->learners = User::query()->where('role', Role::Learner)->count();
        $this->auditEntries = AuditLog::query()->count();
        $this->subscribers = NewsletterSubscriber::query()->active()->count();
        $this->sentEmails = AdminEmail::query()->count();
        $this->pendingReviews = collect([Build::class, Course::class, Playlist::class, Path::class])
            ->sum(fn (string $modelClass): int => $modelClass::query()->where('status', BuildStatus::PendingReview)->count());
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Admin</h1>
            <p class="text-muted">Review applications, control platform settings and inspect admin actions.</p>
        </div>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <a href="{{ route('admin.applications.index') }}" wire:navigate class="card p-5 transition hover:shadow-lift">
            <p class="text-sm text-muted">Pending applications</p>
            <p class="mt-2 text-3xl font-bold tabular-nums">{{ $pendingApplications }}</p>
            <p class="mt-2 text-sm font-medium text-brand-fg">Review queue</p>
        </a>
        <a href="{{ route('admin.reviews.index') }}" wire:navigate class="card p-5 transition hover:shadow-lift">
            <p class="text-sm text-muted">Content reviews</p>
            <p class="mt-2 text-3xl font-bold tabular-nums">{{ $pendingReviews }}</p>
            <p class="mt-2 text-sm font-medium text-brand-fg">Review queue</p>
        </a>
        <div class="card p-5">
            <p class="text-sm text-muted">Mentors</p>
            <p class="mt-2 text-3xl font-bold tabular-nums">{{ $mentors }}</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-muted">Learners</p>
            <p class="mt-2 text-3xl font-bold tabular-nums">{{ $learners }}</p>
        </div>
        <a href="{{ route('admin.audit-log') }}" wire:navigate class="card p-5 transition hover:shadow-lift">
            <p class="text-sm text-muted">Audit entries</p>
            <p class="mt-2 text-3xl font-bold tabular-nums">{{ $auditEntries }}</p>
            <p class="mt-2 text-sm font-medium text-brand-fg">Open log</p>
        </a>
    </div>

    <div class="mt-8 grid gap-4 md:grid-cols-2">
        <a href="{{ route('admin.applications.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Mentor applications</h2>
                <p class="mt-1 text-sm text-muted">Approve or reject learners who want to publish.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.settings') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Platform settings</h2>
                <p class="mt-1 text-sm text-muted">Name, logo, contact email, free previews and quotas.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.users.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">People</h2>
                <p class="mt-1 text-sm text-muted">Every learner and mentor: sign-in, verification, content and AI activity.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.metrics') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Metrics</h2>
                <p class="mt-1 text-sm text-muted">Growth, revenue, AI, email and community charts.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.bugs.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Bug reports</h2>
                <p class="mt-1 text-sm text-muted">What learners reported, with screenshots and error output.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.ops') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Server health</h2>
                <p class="mt-1 text-sm text-muted">CPU, memory, disk, TLS, queue and logs for this host.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.plans.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Plans and prices</h2>
                <p class="mt-1 text-sm text-muted">Edit Day, Week and Flex Pass duration and NGN price.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.passes.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Passes</h2>
                <p class="mt-1 text-sm text-muted">See active and queued passes, grant access or revoke a pass.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.reviews.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Content review</h2>
                <p class="mt-1 text-sm text-muted">Approve, decline with a note, or ban a mentor.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.content.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">All content</h2>
                <p class="mt-1 text-sm text-muted">Every Build, Course, Playlist and Path, with learners and progress.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.reports.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Reports</h2>
                <p class="mt-1 text-sm text-muted">Review reported comments, threads and replies.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.spaces.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Community spaces</h2>
                <p class="mt-1 text-sm text-muted">Create and open or close topic spaces.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.ai-usage.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">AI usage</h2>
                <p class="mt-1 text-sm text-muted">Generation log, token counts, latency and failures.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.topics.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Topics</h2>
                <p class="mt-1 text-sm text-muted">Group Builds and Courses by topic.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.emails.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Compose email</h2>
                <p class="mt-1 text-sm text-muted">Send a branded message to users, mentors or subscribers. {{ $sentEmails }} sent.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
        <a href="{{ route('admin.subscribers.index') }}" wire:navigate class="card flex items-center justify-between gap-4 p-5 transition hover:shadow-lift">
            <div>
                <h2 class="text-lg font-bold">Learning tips subscribers</h2>
                <p class="mt-1 text-sm text-muted">{{ $subscribers }} active from the public footer.</p>
            </div>
            <span aria-hidden="true">→</span>
        </a>
    </div>
</div>
