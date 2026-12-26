<?php

declare(strict_types=1);

namespace App\Http\Controllers\Credits;

use App\Credits\Models\CreditLedger;
use App\Credits\Services\CreditService;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function __invoke(Request $request, CreditService $credits): View
    {
        $workspaceId = (int) $request->user()->currentWorkspaceId();

        $ledger = CreditLedger::query()
            ->where('workspace_id', $workspaceId)
            ->latest()
            ->paginate(25);

        return view('credits.history', [
            'ledger' => $ledger,
            'balance' => $credits->balance($workspaceId),
            'held' => $credits->held($workspaceId),
            'available' => $credits->available($workspaceId),
        ]);
    }
}
