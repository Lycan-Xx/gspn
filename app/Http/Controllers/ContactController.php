<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Notifications\NewEnquiryNotification;
use App\Rules\Turnstile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class ContactController extends Controller
{
    public function show(): View
    {
        return view('pages.contact');
    }

    public function store(Request $request): RedirectResponse
    {
        // Honeypot: real people never see or fill the "website" field
        if (filled($request->input('website'))) {
            return redirect()->route('contact')->with('status', 'sent');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'cf-turnstile-response' => [new Turnstile],
        ]);

        $enquiry = Enquiry::create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'subject' => $data['subject'],
            'message' => $data['message'],
            'ip' => $request->ip(),
        ]);

        if ($inbox = config('gspn.admin_inbox')) {
            Notification::route('mail', $inbox)->notify(new NewEnquiryNotification($enquiry));
        }

        return redirect()->route('contact')->with('status', 'sent');
    }
}
