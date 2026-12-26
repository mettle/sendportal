<?php

declare(strict_types=1);

namespace Tests\Unit\Credits;

use App\Credits\Exceptions\InsufficientCreditsException;
use App\Credits\Models\CreditPackage;
use App\Credits\Services\CreditService;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\CampaignStatus;
use Tests\TestCase;

class CreditServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_balance_accounts_for_holds(): void
    {
        $workspace = Workspace::factory()->create();
        $service = app(CreditService::class);

        $package = CreditPackage::query()->create([
            'credits' => 1000,
            'price_cents' => 5000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $service->assignPackage($workspace->id, $package);

        $this->assertSame(1000, $service->available($workspace->id));

        $service->reserve($workspace->id, 42, 250);

        $this->assertSame(750, $service->available($workspace->id));
        $this->assertSame(1000, $service->balance($workspace->id));
        $this->assertSame(250, $service->held($workspace->id));
    }

    public function test_reserve_fails_when_insufficient(): void
    {
        $workspace = Workspace::factory()->create();
        $service = app(CreditService::class);

        $this->expectException(InsufficientCreditsException::class);

        $service->reserve($workspace->id, 99, 1);
    }

    public function test_settle_writes_consume_ledger_entry(): void
    {
        $workspace = Workspace::factory()->create();
        $service = app(CreditService::class);

        $package = CreditPackage::query()->create([
            'credits' => 500,
            'price_cents' => 5000,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $service->assignPackage($workspace->id, $package);

        $campaign = Campaign::query()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Settle test campaign',
            'status_id' => CampaignStatus::STATUS_QUEUED,
            'subject' => 'Hello',
            'content' => 'Body',
            'from_name' => 'Test',
            'from_email' => 'test@example.com',
            'is_open_tracking' => true,
            'is_click_tracking' => true,
            'send_to_all' => true,
            'save_as_draft' => false,
        ]);

        $service->reserve($workspace->id, $campaign->id, 100);
        $service->recordConsumption($campaign->id);
        $service->recordConsumption($campaign->id);

        $campaign->update(['status_id' => CampaignStatus::STATUS_SENT]);

        $this->assertSame(1, $service->settleDueHolds());
        $this->assertSame(498, $service->balance($workspace->id));
        $this->assertSame(0, $service->held($workspace->id));
    }
}
