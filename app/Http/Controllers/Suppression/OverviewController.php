<?php

declare(strict_types=1);

namespace App\Http\Controllers\Suppression;

use App\Http\Controllers\Controller;
use App\Services\Suppression\SuppressionOverviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OverviewController extends Controller
{
    public function __invoke(Request $request, SuppressionOverviewService $suppression): View
    {
        $workspaceId = (int) $request->user()->currentWorkspaceId();
        $filter = $request->string('filter')->toString() ?: 'all';

        if (! in_array($filter, ['all', 'bounced', 'complained', 'unsubscribed'], true)) {
            $filter = 'all';
        }

        $counts = $suppression->counts($workspaceId);
        $signals = $suppression->messageSignals($workspaceId);
        $subscribers = $suppression->paginate($workspaceId, $filter);

        return view('suppression.overview', [
            'counts' => $counts,
            'signals' => $signals,
            'subscribers' => $subscribers,
            'filter' => $filter,
            'suppression' => $suppression,
        ]);
    }
}
