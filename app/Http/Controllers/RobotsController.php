<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

final class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $sitemap = rtrim((string) config('app.url'), '/').'/sitemap.xml';

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /studio',
            'Disallow: /me',
            'Disallow: /settings',
            'Disallow: /checkout',
            'Disallow: /generate',
            'Disallow: /learn',
            'Disallow: /mentor',
            'Disallow: /api',
            'Disallow: /account',
            'Disallow: /auth',
            'Disallow: /welcome',
            'Disallow: /push',
            'Disallow: /webhooks',
            'Disallow: /notifications',
            '',
            'Sitemap: '.$sitemap,
        ];

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
