<?php

namespace App\Http\Controllers;

use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\Showcase;
use App\Models\Space;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Http\Response;

final class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = collect();

        $add = function (string $url, ?string $lastModified = null) use ($urls): void {
            $urls->push([
                'loc' => $url,
                'lastmod' => $lastModified,
            ]);
        };

        $add(route('home'));
        $add(route('how-it-works'));
        $add(route('pricing'));
        $add(route('become-a-mentor'));
        $add(route('about'));
        $add(route('contact'));
        $add(route('terms'));
        $add(route('privacy'));
        $add(route('explore'));
        $add(route('community.index'));

        Space::query()
            ->active()
            ->get()
            ->each(fn (Space $space) => $add(route('community.space', $space), $space->updated_at?->toAtomString()));

        Thread::query()
            ->published()
            ->with('space')
            ->whereHas('space', fn ($query) => $query->active())
            ->get()
            ->each(fn (Thread $thread) => $add(route('community.thread', [
                'space' => $thread->space,
                'thread' => $thread,
            ]), $thread->updated_at?->toAtomString()));

        Build::query()
            ->published()
            ->where('visibility', Visibility::Public->value)
            ->get()
            ->each(fn (Build $build) => $add(route('builds.show', $build), $build->updated_at?->toAtomString()));

        Course::query()
            ->published()
            ->get()
            ->each(fn (Course $course) => $add(route('courses.show', $course), $course->updated_at?->toAtomString()));

        Playlist::query()
            ->published()
            ->get()
            ->each(fn (Playlist $playlist) => $add(route('playlists.show', $playlist), $playlist->updated_at?->toAtomString()));

        Path::query()
            ->published()
            ->get()
            ->each(fn (Path $path) => $add(route('paths.show', $path), $path->updated_at?->toAtomString()));

        User::query()
            ->whereHas('showcases', fn ($query) => $query->publiclyListed())
            ->get()
            ->each(fn (User $user) => $add(route('portfolio.show', $user->username), $user->updated_at?->toAtomString()));

        Showcase::query()
            ->publiclyListed()
            ->with('user')
            ->get()
            ->each(fn (Showcase $showcase) => $add(route('portfolio.showcase', [
                'user' => $showcase->user->username,
                'showcase' => $showcase,
            ]), $showcase->updated_at?->toAtomString()));

        return response()->view('sitemap', ['urls' => $urls->unique('loc')->values()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
