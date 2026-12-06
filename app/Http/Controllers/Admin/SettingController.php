<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Settings', [
            'settings' => Setting::site(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'advisory_enabled' => ['boolean'],
            'advisory_text' => ['nullable', 'string', 'max:200', 'required_if:advisory_enabled,true'],
            'messenger_url' => ['nullable', 'url', 'max:255'],
        ]);

        Setting::put('advisory_enabled', $request->boolean('advisory_enabled') ? '1' : '0');
        Setting::put('advisory_text', $data['advisory_text'] ?? '');
        Setting::put('messenger_url', $data['messenger_url'] ?? '');

        return back()->with('success', 'Settings saved.');
    }
}
