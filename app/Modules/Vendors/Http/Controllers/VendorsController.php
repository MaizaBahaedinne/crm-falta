<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Http\Controllers;

use App\Modules\Events\Models\EventVendor;
use App\Modules\Vendors\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class VendorsController
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('events.view'), 403);

        $ratings = EventVendor::query()
            ->whereNotNull('rating')
            ->selectRaw('vendor_id, avg(rating) as avg_rating, count(*) as rated_count')
            ->groupBy('vendor_id')
            ->get()
            ->keyBy('vendor_id');

        $vendors = Vendor::query()
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->string('q')->isNotEmpty(), function ($query) use ($request): void {
                $q = $request->string('q')->toString();
                $query->where(fn ($sub) => $sub
                    ->where('name', 'like', "%{$q}%")
                    ->orWhere('city', 'like', "%{$q}%"));
            })
            ->orderBy('name')
            ->get()
            ->map(fn (Vendor $vendor) => [
                'id' => $vendor->id,
                'name' => $vendor->name,
                'type' => $vendor->type,
                'contact_name' => $vendor->contact_name,
                'email' => $vendor->email,
                'phone' => $vendor->phone,
                'city' => $vendor->city,
                'is_active' => $vendor->is_active,
                'avg_rating' => $ratings->get($vendor->id)?->getAttribute('avg_rating'),
                'rated_count' => $ratings->get($vendor->id)?->getAttribute('rated_count') ?? 0,
            ]);

        return Inertia::render('vendors/Index', [
            'vendors' => $vendors,
            'types' => Vendor::TYPES,
            'filters' => $request->only(['q', 'type']),
            'can' => ['manage' => $request->user()->can('team.manage')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('team.manage'), 403);

        Vendor::query()->create($this->validated($request));

        return back()->with('success', 'Prestataire ajouté.');
    }

    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($request->user()->can('team.manage'), 403);

        $vendor->update($this->validated($request));

        return back()->with('success', 'Prestataire mis à jour.');
    }

    public function destroy(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($request->user()->can('team.manage'), 403);

        $vendor->delete();

        return back()->with('success', 'Prestataire archivé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(Vendor::TYPES)],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'city' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
