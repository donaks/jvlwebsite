<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    /**
     * Save a "Get this plan" request from the public website.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['required', 'string', 'max:255'],
            'plan_id' => ['nullable', 'integer', 'exists:plans,id'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        Inquiry::create($data + ['status' => 'new']);

        return back()->with('success', 'Thank you! Our team will call you soon to confirm coverage and installation.');
    }
}
