<?php

use App\Http\Controllers\Admin\BugScreenshotController;
use App\Http\Controllers\AdminSubscriberExportController;
use App\Http\Controllers\BachsWebhookController;
use App\Http\Controllers\BethConversationController;
use App\Http\Controllers\BethStreamController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\Marketing\GoalCaptureController;
use App\Http\Controllers\Marketing\HomeController;
use App\Http\Controllers\Marketing\PageController;
use App\Http\Controllers\Marketing\SelectPlanController;
use App\Http\Controllers\NewsletterSubscribeController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StepEvidenceController;
use App\Http\Middleware\EnsureSecondFactorIsEnabled;
use App\Support\Auth\LoginDestination;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::post('/webhooks/bachs', BachsWebhookController::class)
    ->middleware('throttle:webhooks')
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('webhooks.bachs');

Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
    ->middleware('throttle:google-redirect')
    ->name('auth.google.redirect');

Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->middleware('throttle:google-callback')
    ->name('auth.google.callback');

Route::livewire('/two-factor-challenge', 'pages::auth.two-factor')
    ->middleware('guest')
    ->name('two-factor.login');

// Fortify asks for this route when a confirm-password protected endpoint is
// reached without a fresh confirmation. Send the person to Security instead.
Route::get('/user/confirm-password', fn () => redirect()->route('security.show'))
    ->middleware('auth')
    ->name('password.confirm');

Route::livewire('/welcome/profile', 'pages::welcome.profile')
    ->middleware('auth')
    ->name('welcome.profile');

Route::livewire('/verify-email', 'pages::auth.verify-email')
    ->name('verification.notice');

Route::livewire('/account/create-password', 'pages::account.create-password')
    ->middleware('auth')
    ->name('account.create-password');

Route::post('/goal', GoalCaptureController::class)
    ->middleware('throttle:20,1')
    ->name('goal.capture');

Route::post('/plans/{plan}/select', SelectPlanController::class)
    ->middleware('throttle:20,1')
    ->name('plans.select');

Route::post('/newsletter', NewsletterSubscribeController::class)
    ->middleware('throttle:10,1')
    ->name('newsletter.subscribe');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');

Route::get('/', HomeController::class)->name('home');
Route::get('/how-it-works', [PageController::class, 'howItWorks'])->name('how-it-works');
Route::redirect('/become-a-mentor', '/', 301);
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');

Route::get('/about', [PageController::class, 'about'])->name('about');
Route::livewire('/explore', 'pages::explore.index')->name('explore');
Route::livewire('/community', 'pages::community.index')->name('community.index');
Route::livewire('/community/{space:slug}', 'pages::community.space')->name('community.space');
Route::livewire('/community/{space:slug}/{thread:slug}', 'pages::community.thread')->name('community.thread');
Route::livewire('/builds/{build:slug}', 'pages::builds.show')->name('builds.show');
Route::livewire('/courses/{course:slug}', 'pages::courses.show')->name('courses.show');
Route::livewire('/playlists/{playlist:slug}', 'pages::playlists.show')->name('playlists.show');
Route::livewire('/paths/{path:slug}', 'pages::paths.show')->name('paths.show');
Route::livewire('/u/{user:username}', 'pages::portfolio.show')->name('portfolio.show');
Route::livewire('/u/{user:username}/{showcase:slug}', 'pages::portfolio.showcase')->name('portfolio.showcase');
Route::livewire('/learn/{build:slug}/{step?}', 'pages::learn.show')->name('learn.show');

Route::get('/learn/{build:slug}/evidence/{step}/{block}', StepEvidenceController::class)
    ->middleware('auth')
    ->name('learn.evidence');

Route::post('/logout', function (Request $request) {
    Auth::logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

Route::middleware(['auth', 'verified', 'profile.complete', EnsureSecondFactorIsEnabled::class])->group(function (): void {
    Route::get('/after-login', function () {
        return redirect(app(LoginDestination::class)->for(request()->user()));
    })->name('after-login');

    Route::livewire('/start', 'pages::quiz.show')->name('quiz.show');
    Route::livewire('/account/billing', 'pages::account.billing.index')->name('account.billing');
    Route::livewire('/checkout/{order}', 'pages::checkout.show')->name('checkout.show');
    Route::livewire('/showcases/{build:slug}', 'pages::showcases.edit')->name('showcases.edit');
    Route::livewire('/generate', 'pages::generate.show')->name('generate');
    Route::get('/beth/conversations', [BethConversationController::class, 'index'])->name('beth.conversations.index');
    Route::get('/beth/conversations/{conversation}', [BethConversationController::class, 'show'])->name('beth.conversations.show');
    Route::post('/beth/stream', BethStreamController::class)->name('beth.stream');
    Route::post('/push/subscribe', [PushSubscriptionController::class, 'store'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');
    Route::livewire('/me', 'pages::me')->name('me');
    Route::livewire('/report-bug', 'pages::report-bug')->name('bugs.create');
    Route::livewire('/me/playlists/{personalPlaylist}', 'pages::playlist')->name('playlists.personal.show');
    Route::livewire('/settings', 'pages::settings.index')->name('settings');
    Route::livewire('/settings/security', 'pages::settings.security')->name('security.show');
    Route::livewire('/mentor/apply', 'pages::mentor.apply')->name('mentor.apply');
});

Route::middleware(['auth', 'verified', 'profile.complete', EnsureSecondFactorIsEnabled::class, 'can:access-studio'])->prefix('studio')->name('studio.')->group(function (): void {
    Route::livewire('/', 'pages::studio.dashboard')->name('dashboard');
    Route::livewire('/builds/create', 'pages::studio.builds.create')->name('builds.create');
    Route::livewire('/builds/{build:id}/edit', 'pages::studio.builds.edit')->name('builds.edit');
    Route::livewire('/builds/{build:id}/preview', 'pages::studio.builds.preview')->name('builds.preview');
    Route::livewire('/courses/create', 'pages::studio.courses.create')->name('courses.create');
    Route::livewire('/courses/{course:id}/edit', 'pages::studio.courses.edit')->name('courses.edit');
    Route::livewire('/playlists/create', 'pages::studio.playlists.create')->name('playlists.create');
    Route::livewire('/playlists/{playlist:id}/edit', 'pages::studio.playlists.edit')->name('playlists.edit');
    Route::livewire('/paths/create', 'pages::studio.paths.create')->name('paths.create');
    Route::livewire('/paths/{path:id}/edit', 'pages::studio.paths.edit')->name('paths.edit');
    Route::livewire('/guide', 'pages::studio.guide')->name('guide');
});

Route::middleware(['auth', 'verified', 'profile.complete', EnsureSecondFactorIsEnabled::class, 'can:access-admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::livewire('/', 'pages::admin.dashboard')->name('dashboard');
    Route::livewire('/applications', 'pages::admin.mentor-applications.index')->name('applications.index');
    Route::livewire('/settings', 'pages::admin.settings.index')->name('settings');
    Route::livewire('/plans', 'pages::admin.plans.index')->name('plans.index');
    Route::livewire('/passes', 'pages::admin.passes.index')->name('passes.index');
    Route::livewire('/reviews', 'pages::admin.reviews.index')->name('reviews.index');
    Route::livewire('/content', 'pages::admin.content.index')->name('content.index');
    Route::livewire('/topics', 'pages::admin.topics.index')->name('topics.index');
    Route::livewire('/reports', 'pages::admin.reports.index')->name('reports.index');
    Route::livewire('/spaces', 'pages::admin.spaces.index')->name('spaces.index');
    Route::livewire('/ai-usage', 'pages::admin.ai-usage.index')->name('ai-usage.index');
    Route::livewire('/subscribers', 'pages::admin.subscribers.index')->name('subscribers.index');
    Route::get('/subscribers/export', AdminSubscriberExportController::class)->name('subscribers.export');
    Route::livewire('/emails', 'pages::admin.emails.index')->name('emails.index');
    Route::livewire('/audit-log', 'pages::admin.audit-log.index')->name('audit-log');
    Route::livewire('/ops', 'pages::admin.ops')->name('ops');
    Route::livewire('/metrics', 'pages::admin.metrics')->name('metrics');
    Route::livewire('/bugs', 'pages::admin.bugs.index')->name('bugs.index');
    Route::livewire('/bugs/{bugReport}', 'pages::admin.bugs.show')->name('bugs.show');
    Route::get('/bugs/{bugReport}/screenshot', BugScreenshotController::class)->name('bugs.screenshot');
    Route::livewire('/users', 'pages::admin.users.index')->name('users.index');
    Route::livewire('/users/{userId}', 'pages::admin.users.show')->name('users.show');

    // Maintenance helpers. Superadmin only, never public.
    Route::get('/run-migrate', function () {
        Artisan::call('migrate', ['--force' => true]);

        return '<pre>'.Artisan::output().'</pre>';
    })->name('run-migrate');

    Route::get('/migrate-status', function () {
        Artisan::call('migrate:status');

        return '<pre>'.Artisan::output().'</pre>';
    })->name('migrate-status');

    Route::get('/optimize-clear', function () {
        Artisan::call('optimize:clear');

        return '<pre>'.Artisan::output().'</pre>';
    })->name('optimize-clear');
});
