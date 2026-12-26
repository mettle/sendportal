<?php

declare(strict_types=1);

namespace App\Credits\Observers;

use App\Credits\Exceptions\InsufficientCreditsException;
use App\Credits\Services\CreditService;
use Illuminate\Support\Facades\Log;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;

class CampaignCreditObserver
{
    public function __construct(private readonly CreditService $credits)
    {
    }

    public function updated(Campaign $campaign): void
    {
        if (! $campaign->wasChanged('status_id')) {
            return;
        }

        if ((int) $campaign->status_id !== CampaignStatus::STATUS_QUEUED) {
            return;
        }

        $amount = max(1, (int) $campaign->unsent_count);

        try {
            $this->credits->reserve((int) $campaign->workspace_id, (int) $campaign->id, $amount);
        } catch (InsufficientCreditsException $exception) {
            Log::warning('Failed to reserve credits for campaign; reverting to draft.', [
                'campaign_id' => $campaign->id,
                'workspace_id' => $campaign->workspace_id,
                'amount' => $amount,
                'message' => $exception->getMessage(),
            ]);

            $campaign->forceFill([
                'status_id' => CampaignStatus::STATUS_DRAFT,
                'scheduled_at' => null,
            ])->saveQuietly();
        }
    }
}
