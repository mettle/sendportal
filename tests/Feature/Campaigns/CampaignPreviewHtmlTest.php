<?php

declare(strict_types=1);

namespace Tests\Feature\Campaigns;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Sendportal\Base\Models\Campaign;
use Tests\TestCase;

class CampaignPreviewHtmlTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function campaign_preview_html_returns_saved_content(): void
    {
        $user = $this->createUserWithWorkspace();
        $this->loginUser($user);

        $workspaceId = (int) $user->currentWorkspaceId();

        $campaign = Campaign::query()->create([
            'workspace_id' => $workspaceId,
            'name' => 'Preview test',
            'subject' => 'Hello',
            'content' => '<html><body><table><tr><td>Visible mailing body</td></tr></table></body></html>',
            'status_id' => 1,
            'from_name' => 'Test',
            'from_email' => 'test@example.com',
        ]);

        $response = $this->get(route('campaigns.preview-html', $campaign->id));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $this->assertStringContainsString('Visible mailing body', $response->getContent());
    }

    #[Test]
    public function editor_preview_html_post_returns_posted_markup(): void
    {
        $user = $this->createUserWithWorkspace();
        $this->loginUser($user);

        $response = $this->post(route('ai-mailing.preview-html'), [
            'html' => '<html><body><p>Popup preview body</p></body></html>',
        ]);

        $response->assertOk();
        $this->assertStringContainsString('Popup preview body', $response->getContent());
    }

    #[Test]
    public function empty_unlayer_stub_shows_helpful_message(): void
    {
        $user = $this->createUserWithWorkspace();
        $this->loginUser($user);

        $workspaceId = (int) $user->currentWorkspaceId();

        $stub = '<!DOCTYPE html><html><head><style>@media only screen and (min-width: 520px) { .u-row { width: 500px !important; } }</style></head>'
            .'<body class="u_body"><div class="u-row-container"></div></body></html>';

        $campaign = Campaign::query()->create([
            'workspace_id' => $workspaceId,
            'name' => 'Empty stub',
            'subject' => 'Hello',
            'content' => $stub,
            'status_id' => 1,
            'from_name' => 'Test',
            'from_email' => 'test@example.com',
        ]);

        $response = $this->get(route('campaigns.preview-html', $campaign->id));

        $response->assertOk();
        $this->assertStringContainsString('empty Unlayer canvas', $response->getContent());
        $this->assertStringNotContainsString('u-row-container', $response->getContent());
    }
}
