<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class NewsletterSubscribeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        if ($request->filled('website')) {
            return back()->with('newsletter_status', 'You are subscribed. Watch your inbox for learning tips.');
        }

        $validated = $request->validate([
            'newsletter_email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = Str::lower(trim($validated['newsletter_email']));

        $subscriber = NewsletterSubscriber::query()->firstOrCreate(
            ['email' => $email],
            [
                'source' => 'footer',
                'subscribed_at' => now(),
                'ip_address' => $request->ip(),
            ],
        );

        if (! $subscriber->wasRecentlyCreated && $subscriber->unsubscribed_at !== null) {
            $subscriber->forceFill([
                'unsubscribed_at' => null,
                'subscribed_at' => now(),
                'ip_address' => $request->ip(),
            ])->save();
        }

        return back()->with(
            'newsletter_status',
            $subscriber->wasRecentlyCreated
                ? 'You are subscribed. Watch your inbox for learning tips.'
                : 'You are already subscribed. Watch your inbox for learning tips.',
        );
    }
}
