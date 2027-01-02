<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResumeController extends Controller
{
    /** Resume fields kept in the session draft, as in the legacy resume.php. */
    private const FIELDS = [
        'name', 'title', 'email', 'phone', 'location',
        'summary', 'skills', 'experience', 'education',
    ];

    public function show(Request $request): View
    {
        $resume = array_merge(
            array_fill_keys(self::FIELDS, ''),
            array_intersect_key((array) $request->session()->get('resume', []), array_flip(self::FIELDS)),
        );

        return view('resume', [
            'resume' => $resume,
            'skills' => array_values(array_filter(array_map('trim', explode(',', $resume['skills'])))),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'location' => ['nullable', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'skills' => ['nullable', 'string', 'max:1000'],
            'experience' => ['nullable', 'string', 'max:5000'],
            'education' => ['nullable', 'string', 'max:2000'],
        ]);

        $resume = array_merge(array_fill_keys(self::FIELDS, ''), array_map(
            static fn ($value) => trim((string) $value),
            $validated,
        ));
        $request->session()->put('resume', $resume);

        return redirect()->route('resume')->with('saved', true);
    }
}
