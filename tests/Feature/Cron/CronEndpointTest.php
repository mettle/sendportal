<?php

declare(strict_types=1);

namespace Tests\Feature\Cron;

use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CronEndpointTest extends TestCase
{
    private const SECRET = 'test-cron-secret-value';

    public function setUp(): void
    {
        parent::setUp();

        config(['sendportal-host.cron_secret' => self::SECRET]);
    }

    #[Test]
    public function missing_token_returns_not_found(): void
    {
        $this->get('/cron')->assertNotFound();
        $this->get('/cron?token=')->assertNotFound();
    }

    #[Test]
    public function wrong_token_returns_not_found(): void
    {
        $this->get('/cron/wrong-token')->assertNotFound();
        $this->get('/cron?token=wrong-token')->assertNotFound();
    }

    #[Test]
    public function empty_configured_secret_returns_not_found(): void
    {
        config(['sendportal-host.cron_secret' => '']);

        $this->get('/cron/'.self::SECRET)->assertNotFound();
    }

    #[Test]
    public function valid_path_token_runs_schedule_and_queue_then_returns_ok(): void
    {
        $this->expectCronArtisanCalls();

        $response = $this->get('/cron/'.self::SECRET);

        $response->assertOk();
        $this->assertSame('ok', $response->getContent());
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
    }

    #[Test]
    public function valid_query_token_returns_ok(): void
    {
        $this->expectCronArtisanCalls();

        $response = $this->get('/cron?token='.self::SECRET);

        $response->assertOk();
        $this->assertSame('ok', $response->getContent());
    }

    #[Test]
    public function valid_head_request_returns_ok(): void
    {
        $this->expectCronArtisanCalls();

        $this->call('HEAD', '/cron/'.self::SECRET)->assertOk();
    }

    #[Test]
    public function guest_can_hit_cron_without_login(): void
    {
        $this->expectCronArtisanCalls();

        $this->get('/cron/'.self::SECRET)->assertOk();
    }

    private function expectCronArtisanCalls(): void
    {
        $artisan = Artisan::partialMock();

        $artisan->shouldReceive('call')
            ->once()
            ->with('schedule:run')
            ->andReturn(0);

        $artisan->shouldReceive('call')
            ->once()
            ->with('queue:work', [
                '--stop-when-empty' => true,
                '--max-time' => 50,
            ])
            ->andReturn(0);
    }
}
