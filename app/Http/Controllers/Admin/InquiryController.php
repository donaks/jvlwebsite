<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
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

        $branchId = $request->integer('branch') ?: null;

        $inquiries = Inquiry::with(['plan.service', 'branch'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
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
                'branch' => $i->branch?->name,
                'plan' => $i->plan
                    ? trim(($i->plan->service?->short_label ?: $i->plan->service?->name).' · '.$i->plan->name.' '.$i->plan->speed)
                    : null,
                'created_at' => $i->created_at?->timezone(config('app.timezone'))->format('M j, Y g:i A'),
            ]);

        return Inertia::render('Admin/Inquiries', [
            'inquiries' => $inquiries,
            'statuses' => Inquiry::STATUSES,
            'status' => $status,
            'branches' => Branch::orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
            'branch' => $branchId,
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
