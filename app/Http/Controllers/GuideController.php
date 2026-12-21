<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The how-to guide at /guide. Its text is resources/content/guide.md:
 * edit that file, commit, push and deploy to change the page.
 */
class GuideController extends Controller
{
    public function __invoke(): Response
    {
        $markdown = file_get_contents(resource_path('content/guide.md'));

        return Inertia::render('Guide', [
            'siteName' => config('games.site_name'),
            'html' => Str::markdown($markdown, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]),
            'updated' => date('j F Y', filemtime(resource_path('content/guide.md'))),
        ]);
    }
}
