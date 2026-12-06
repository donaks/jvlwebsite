<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Promotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PromotionController extends Controller
{
    public function index(): Response
    {
        $promotions = Promotion::with('branch')
            ->orderBy('sort_order')
            ->latest('id')
            ->get()
            ->map(fn (Promotion $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'caption' => $p->caption,
                'link_url' => $p->link_url,
                'branch_id' => $p->branch_id,
                'branch' => $p->branch?->name,
                'is_active' => $p->is_active,
                'sort_order' => $p->sort_order,
                'image_url' => $p->imageUrl(),
            ]);

        return Inertia::render('Admin/Promotions', [
            'promotions' => $promotions,
            'branches' => Branch::orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, imageRequired: true);
        $data['image_path'] = $request->file('image')->store('promotions', 'public');

        Promotion::create($data);

        return back()->with('success', 'Promo added.');
    }

    /**
     * Sent as POST (multipart) so a new image can be uploaded with the changes.
     */
    public function update(Request $request, Promotion $promotion): RedirectResponse
    {
        $data = $this->validated($request, imageRequired: false);

        if ($request->hasFile('image')) {
            $old = $promotion->image_path;
            $data['image_path'] = $request->file('image')->store('promotions', 'public');
            Storage::disk('public')->delete($old);
        }

        $promotion->update($data);

        return back()->with('success', 'Promo updated.');
    }

    public function toggle(Promotion $promotion): RedirectResponse
    {
        $promotion->update(['is_active' => ! $promotion->is_active]);

        return back()->with('success', $promotion->is_active ? 'Promo is now live on the website.' : 'Promo hidden from the website.');
    }

    public function destroy(Promotion $promotion): RedirectResponse
    {
        Storage::disk('public')->delete($promotion->image_path);
        $promotion->delete();

        return back()->with('success', 'Promo deleted.');
    }

    private function validated(Request $request, bool $imageRequired): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:255'],
            'link_url' => ['nullable', 'url', 'max:500'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => [$imageRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        unset($data['image']);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['branch_id'] = $data['branch_id'] ?? null;

        return $data;
    }
}
