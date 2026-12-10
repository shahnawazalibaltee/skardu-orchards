<?php

namespace App\Http\Controllers;

use App\Mail\AdminNewInquiryMail;
use App\Models\Inquiry;
use App\Models\NewsletterSubscriber;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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

        $inquiry = Inquiry::create($data);

        $recipientKey = in_array($inquiry->type, ['wholesale', 'corporate_gift'], true) ? 'trade_email' : 'contact_email';
        $notifyEmail = trim((string) SettingService::get($recipientKey, SettingService::get('contact_email', '')));
        if ($notifyEmail !== '') {
            try {
                Mail::to($notifyEmail)->send(new AdminNewInquiryMail($inquiry));
            } catch (\Throwable $e) {
                Log::warning("Admin inquiry alert email failed for inquiry #{$inquiry->id}: {$e->getMessage()}");
            }
        }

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
