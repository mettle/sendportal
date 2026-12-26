<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Credits;

use App\Credits\Services\CreditService;
use App\Http\Controllers\Controller;
use App\Models\Workspace;
use Illuminate\Contracts\View\View;

class OverviewController extends Controller
{
    public function __invoke(CreditService $credits): View
    {
        $workspaces = Workspace::query()
            ->with('owner')
            ->orderBy('name')
            ->get()
            ->map(function (Workspace $workspace) use ($credits) {
                return [
                    'workspace' => $workspace,
                    'balance' => $credits->balance($workspace->id),
                    'held' => $credits->held($workspace->id),
                    'available' => $credits->available($workspace->id),
                ];
            });

        return view('admin.credits.overview', [
            'workspaces' => $workspaces,
        ]);
    }
}
