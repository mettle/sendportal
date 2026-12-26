<?php

declare(strict_types=1);

namespace App\Credits\Services;

use App\Credits\Exceptions\InsufficientCreditsException;
use App\Credits\Models\CreditHold;
use App\Credits\Models\CreditLedger;
use App\Credits\Models\CreditPackage;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;

class CreditService
{
    public function balance(int $workspaceId): int
    {
        return (int) CreditLedger::query()
            ->where('workspace_id', $workspaceId)
            ->sum('amount');
    }

    public function held(int $workspaceId): int
    {
        return (int) CreditHold::query()
            ->where('workspace_id', $workspaceId)
            ->where('status', CreditHold::STATUS_ACTIVE)
            ->get()
            ->sum(fn (CreditHold $hold) => $hold->remaining());
    }

    public function available(int $workspaceId, bool $lock = false): int
    {
        if (! $lock) {
            return $this->balance($workspaceId) - $this->held($workspaceId);
        }

        return (int) DB::transaction(function () use ($workspaceId) {
            $balance = (int) CreditLedger::query()
                ->where('workspace_id', $workspaceId)
                ->lockForUpdate()
                ->sum('amount');

            $holds = CreditHold::query()
                ->where('workspace_id', $workspaceId)
                ->where('status', CreditHold::STATUS_ACTIVE)
                ->lockForUpdate()
                ->get();

            $held = $holds->sum(fn (CreditHold $hold) => $hold->remaining());

            return $balance - $held;
        });
    }

    public function reserve(int $workspaceId, int $campaignId, int $amount): CreditHold
    {
        if ($amount < 1) {
            throw new InsufficientCreditsException('Cannot reserve fewer than 1 credit.');
        }

        return DB::transaction(function () use ($workspaceId, $campaignId, $amount) {
            $existing = CreditHold::query()
                ->where('campaign_id', $campaignId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->status === CreditHold::STATUS_ACTIVE) {
                    return $existing;
                }

                throw new InsufficientCreditsException('Credits for this campaign were already settled.');
            }

            $balance = (int) CreditLedger::query()
                ->where('workspace_id', $workspaceId)
                ->lockForUpdate()
                ->sum('amount');

            $held = CreditHold::query()
                ->where('workspace_id', $workspaceId)
                ->where('status', CreditHold::STATUS_ACTIVE)
                ->lockForUpdate()
                ->get()
                ->sum(fn (CreditHold $hold) => $hold->remaining());

            if ($amount > ($balance - $held)) {
                throw new InsufficientCreditsException(
                    __('The number of subscribers for this campaign exceeds your SES quota')
                );
            }

            return CreditHold::query()->create([
                'workspace_id' => $workspaceId,
                'campaign_id' => $campaignId,
                'amount' => $amount,
                'consumed' => 0,
                'status' => CreditHold::STATUS_ACTIVE,
            ]);
        });
    }

    public function recordConsumption(int $campaignId): void
    {
        DB::transaction(function () use ($campaignId) {
            /** @var CreditHold|null $hold */
            $hold = CreditHold::query()
                ->where('campaign_id', $campaignId)
                ->where('status', CreditHold::STATUS_ACTIVE)
                ->lockForUpdate()
                ->first();

            if (! $hold) {
                return;
            }

            if ($hold->consumed >= $hold->amount) {
                return;
            }

            $hold->increment('consumed');
        });
    }

    public function settleDueHolds(): int
    {
        $settled = 0;

        $holdIds = CreditHold::query()
            ->where('status', CreditHold::STATUS_ACTIVE)
            ->whereHas('campaign', function ($query) {
                $query->whereIn('status_id', [
                    CampaignStatus::STATUS_SENT,
                    CampaignStatus::STATUS_CANCELLED,
                ]);
            })
            ->pluck('id');

        foreach ($holdIds as $holdId) {
            if ($this->settleHold((int) $holdId)) {
                $settled++;
            }
        }

        return $settled;
    }

    public function settleHold(int $holdId): bool
    {
        return DB::transaction(function () use ($holdId) {
            /** @var CreditHold|null $hold */
            $hold = CreditHold::query()->lockForUpdate()->find($holdId);

            if (! $hold || $hold->status !== CreditHold::STATUS_ACTIVE) {
                return false;
            }

            /** @var Campaign|null $campaign */
            $campaign = Campaign::query()->find($hold->campaign_id);

            if (! $campaign || ! in_array($campaign->status_id, [
                CampaignStatus::STATUS_SENT,
                CampaignStatus::STATUS_CANCELLED,
            ], true)) {
                return false;
            }

            $consumed = min($hold->consumed, $hold->amount);

            if ($consumed > 0) {
                CreditLedger::query()->create([
                    'workspace_id' => $hold->workspace_id,
                    'type' => CreditLedger::TYPE_CONSUME,
                    'amount' => -$consumed,
                    'description' => __('Credits used for campaign :name', ['name' => $campaign->name]),
                    'reference_type' => Campaign::class,
                    'reference_id' => $campaign->id,
                    'created_by' => null,
                ]);
            }

            $hold->update([
                'status' => $consumed > 0 ? CreditHold::STATUS_SETTLED : CreditHold::STATUS_RELEASED,
            ]);

            return true;
        });
    }

    public function assignPackage(int $workspaceId, CreditPackage $package, ?int $createdBy = null): CreditLedger
    {
        return DB::transaction(function () use ($workspaceId, $package, $createdBy) {
            CreditLedger::query()
                ->where('workspace_id', $workspaceId)
                ->lockForUpdate()
                ->sum('amount');

            return CreditLedger::query()->create([
                'workspace_id' => $workspaceId,
                'type' => CreditLedger::TYPE_PURCHASE,
                'amount' => $package->credits,
                'description' => __('Credit package :credits credits', ['credits' => number_format($package->credits, 0, ',', '.')]),
                'reference_type' => CreditPackage::class,
                'reference_id' => $package->id,
                'created_by' => $createdBy,
            ]);
        });
    }

    public function adjust(int $workspaceId, int $amount, string $description, ?int $createdBy = null): CreditLedger
    {
        if ($amount === 0) {
            throw new \InvalidArgumentException('Adjustment amount cannot be zero.');
        }

        return DB::transaction(function () use ($workspaceId, $amount, $description, $createdBy) {
            if ($amount < 0) {
                $available = $this->available($workspaceId, true);

                if (abs($amount) > $available) {
                    throw new InsufficientCreditsException(
                        __('Adjustment would leave the workspace with a negative available balance.')
                    );
                }
            } else {
                CreditLedger::query()
                    ->where('workspace_id', $workspaceId)
                    ->lockForUpdate()
                    ->sum('amount');
            }

            return CreditLedger::query()->create([
                'workspace_id' => $workspaceId,
                'type' => CreditLedger::TYPE_ADJUSTMENT,
                'amount' => $amount,
                'description' => $description,
                'created_by' => $createdBy,
            ]);
        });
    }
}
