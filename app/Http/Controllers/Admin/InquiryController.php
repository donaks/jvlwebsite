<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InquiryController extends Controller
{
    public function index(Request $request): Response
    {
        $status = in_array($request->query('status'), Inquiry::STATUSES, true) ? $request->query('status') : null;

        $inquiries = Inquiry::with('plan.service')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Inquiry $i) => [
                'id' => $i->id,
                'name' => $i->name,
                'phone' => $i->phone,
                'email' => $i->email,
                'address' => $i->address,
                'message' => $i->message,
                'status' => $i->status,
                'plan' => $i->plan
                    ? trim(($i->plan->service?->short_label ?: $i->plan->service?->name).' · '.$i->plan->name.' '.$i->plan->speed)
                    : null,
                'created_at' => $i->created_at?->timezone(config('app.timezone'))->format('M j, Y g:i A'),
            ]);

        return Inertia::render('Admin/Inquiries', [
            'inquiries' => $inquiries,
            'statuses' => Inquiry::STATUSES,
            'status' => $status,
            'newCount' => Inquiry::where('status', 'new')->count(),
        ]);
    }

    public function update(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Inquiry::STATUSES)],
        ]);

        $inquiry->update($data);

        return back()->with('success', 'Inquiry updated.');
    }

    public function destroy(Inquiry $inquiry): RedirectResponse
    {
        $inquiry->delete();

        return back()->with('success', 'Inquiry deleted.');
    }
}
