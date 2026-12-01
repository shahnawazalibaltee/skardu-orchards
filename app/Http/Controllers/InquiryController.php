<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['contact', 'corporate_gift', 'wholesale'])],
            'name' => ['required', 'string', 'max:120'],
            'organization' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'location' => ['nullable', 'string', 'max:150'],
            'topic' => ['nullable', 'string', 'max:120'],
            'estimated_quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        Inquiry::create($data);

        return back()->with('success', 'Thank you — your message has been received by SKARDU ORCHARDS.');
    }

    public function subscribeNewsletter(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ]);

        NewsletterSubscriber::updateOrCreate(
            ['email' => strtolower($data['email'])],
            ['is_active' => true, 'subscribed_at' => now()]
        );

        return back()->with('success', 'You are on our Skardu seasonal harvest ledger.');
    }
}
