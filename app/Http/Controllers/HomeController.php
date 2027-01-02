<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Home page, migrated from the plain-PHP index.php.
     *
     * The remaining plain-PHP pages are linked as legacy pages until
     * each one is migrated into a route and Blade view of its own.
     */
    public function __invoke(): View
    {
        return view('home', [
            'title' => 'Resume & Portfolio Builder',
            'links' => [
                ['label' => 'Create Resume', 'url' => route('resume')],
                ['label' => 'Portfolio Templates', 'url' => 'templates.php'],
                ['label' => 'Ask AI Agent', 'url' => 'ai.php'],
                ['label' => 'My Profile', 'url' => 'profile.php'],
                ['label' => 'Settings', 'url' => 'settings.php'],
            ],
        ]);
    }
}
