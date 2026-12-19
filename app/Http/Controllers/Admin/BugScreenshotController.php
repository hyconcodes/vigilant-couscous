<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BugReport;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a bug screenshot from private storage to a superadmin only.
 */
final class BugScreenshotController extends Controller
{
    public function __invoke(BugReport $bugReport): StreamedResponse
    {
        Gate::authorize('access-admin');

        abort_unless($bugReport->hasScreenshot(), 404);

        $disk = Storage::disk('local');
        $path = (string) $bugReport->screenshot_path;

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
