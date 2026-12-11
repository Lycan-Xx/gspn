<?php

namespace App\Http\Controllers;

use App\Models\Lga;
use App\Models\PtdfAlumniResponse;
use App\Rules\Turnstile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The "Adamawa PTDF Scholars Alumni" form: public, no account needed, server-rendered.
 */
class PtdfAlumniController extends Controller
{
    public function show(): View
    {
        return view('pages.ptdf-alumni', [
            'lgas' => Lga::orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Honeypot: real people never see or fill the "website" field
        if (filled($request->input('website'))) {
            return redirect()->route('ptdf-alumni')->with('status', 'sent');
        }

        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'local_government' => ['nullable', 'string', 'max:100'],
            'scholarship_year' => ['nullable', 'string', 'max:60'],
            'university' => ['nullable', 'string', 'max:200'],
            'course_of_study' => ['nullable', 'string', 'max:200'],
            'area_of_specialization' => ['nullable', 'string', 'max:200'],
            'professional_bio' => ['nullable', 'string', 'max:3000'],
            'tag_support_areas' => ['nullable', 'string', 'max:2000'],
            'phone' => ['required', 'string', 'min:7', 'max:40', 'regex:/^[0-9+()\-\s,\/]+$/'],
            'email' => ['required', 'email', 'max:190'],
            'city_country' => ['nullable', 'string', 'max:150'],
            'organisation' => ['nullable', 'string', 'max:200'],
            'position' => ['nullable', 'string', 'max:150'],
            'consent' => ['accepted'],
            'cf-turnstile-response' => [new Turnstile],
        ], [
            'phone.regex' => 'Enter a phone number using digits, spaces and +.',
            'consent.accepted' => 'Please agree so we can store your answers.',
        ], array_map('mb_strtolower', PtdfAlumniResponse::QUESTIONS));

        unset($data['consent'], $data['cf-turnstile-response']);

        PtdfAlumniResponse::create([
            ...array_map(fn ($value) => is_string($value) ? (trim($value) ?: null) : $value, $data),
            'email' => mb_strtolower(trim($data['email'])),
            'ip' => $request->ip(),
        ]);

        return redirect()->route('ptdf-alumni')->with('status', 'sent');
    }
}
