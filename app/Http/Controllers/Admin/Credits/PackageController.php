<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Credits;

use App\Credits\Models\CreditPackage;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;

class PackageController extends Controller
{
    public function index(): View
    {
        $packages = CreditPackage::query()
            ->orderBy('sort_order')
            ->orderBy('credits')
            ->get();

        return view('admin.credits.packages.index', compact('packages'));
    }

    public function create(): View
    {
        return view('admin.credits.packages.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        CreditPackage::query()->create($data);

        return redirect()
            ->route('admin.credits.packages.index')
            ->with('success', __('Credit package created.'));
    }

    public function edit(CreditPackage $package): View
    {
        return view('admin.credits.packages.edit', compact('package'));
    }

    public function update(Request $request, CreditPackage $package): RedirectResponse
    {
        $package->update($this->validated($request, $package));

        return redirect()
            ->route('admin.credits.packages.index')
            ->with('success', __('Credit package updated.'));
    }

    public function destroy(CreditPackage $package): RedirectResponse
    {
        $package->delete();

        return redirect()
            ->route('admin.credits.packages.index')
            ->with('success', __('Credit package deleted.'));
    }

    private function validated(Request $request, ?CreditPackage $package = null): array
    {
        $data = $request->validate([
            'credits' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('credit_packages', 'credits')->ignore($package?->id),
            ],
            'price_cents' => ['required', 'integer', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
