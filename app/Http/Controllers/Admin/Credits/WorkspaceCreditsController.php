<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Credits;

use App\Credits\Exceptions\InsufficientCreditsException;
use App\Credits\Models\CreditLedger;
use App\Credits\Models\CreditPackage;
use App\Credits\Services\CreditService;
use App\Http\Controllers\Controller;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;

class WorkspaceCreditsController extends Controller
{
    public function show(Workspace $workspace, CreditService $credits): View
    {
        $ledger = CreditLedger::query()
            ->where('workspace_id', $workspace->id)
            ->with('creator')
            ->latest()
            ->paginate(25);

        $packages = CreditPackage::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('admin.credits.detail', [
            'workspace' => $workspace,
            'ledger' => $ledger,
            'packages' => $packages,
            'balance' => $credits->balance($workspace->id),
            'held' => $credits->held($workspace->id),
            'available' => $credits->available($workspace->id),
        ]);
    }

    public function assignPackage(Request $request, Workspace $workspace, CreditService $credits): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', Rule::exists('credit_packages', 'id')->where('is_active', true)],
        ]);

        $package = CreditPackage::query()->findOrFail($data['package_id']);

        $credits->assignPackage($workspace->id, $package, $request->user()->id);

        return redirect()
            ->route('admin.credits.show', $workspace)
            ->with('success', __('Package assigned: :credits credits.', [
                'credits' => number_format($package->credits, 0, ',', '.'),
            ]));
    }

    public function adjust(Request $request, Workspace $workspace, CreditService $credits): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'not_in:0'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        try {
            $credits->adjust(
                $workspace->id,
                (int) $data['amount'],
                $data['description'],
                $request->user()->id
            );
        } catch (InsufficientCreditsException $exception) {
            return back()->withErrors($exception->getMessage());
        }

        return redirect()
            ->route('admin.credits.show', $workspace)
            ->with('success', __('Credit adjustment saved.'));
    }
}
