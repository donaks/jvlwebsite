<?php

namespace App\Http\Controllers;

use App\Mail\NewInquiry;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class InquiryController extends Controller
{
    /**
     * Save a "Get this plan" request from the public website,
     * then email it to the sales inbox (SITE_NOTIFY_EMAIL) if one is set.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'plan_id' => ['nullable', 'integer', 'exists:plans,id'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['address'] = $data['address'] ?? 'Not given — confirm on call';

        $inquiry = Inquiry::create($data + ['status' => 'new']);

        $recipients = array_filter(array_map('trim', explode(',', (string) config('site.notify_email'))));

        if ($recipients) {
            try {
                Mail::to($recipients)->send(new NewInquiry($inquiry));
            } catch (Throwable $e) {
                // The inquiry is already saved; a mail problem must not break the form.
                report($e);
            }
        }

        return back()->with('success', 'Thank you! Our team will call you soon to confirm coverage and installation.');
    }
}
