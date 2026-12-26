<?php

declare(strict_types=1);

namespace Tests\Feature\Subscribers;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\UnsubscribeEventType;
use Tests\TestCase;

class SuppressionSafeImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_import_skips_suppressed_emails_and_reports_counts(): void
    {
        [$workspace, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);

        $suppressed = Subscriber::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'suppressed@example.com',
            'first_name' => 'Stay',
            'unsubscribed_at' => now()->subDay(),
            'unsubscribe_event_id' => UnsubscribeEventType::BOUNCE,
        ]);

        $active = Subscriber::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'active@example.com',
            'first_name' => 'Old',
            'unsubscribed_at' => null,
        ]);

        $file = $this->createFakeCsvFile([
            ['', 'new@example.com', 'New', 'Person'],
            ['', 'suppressed@example.com', 'Changed', 'Name'],
            ['', 'active@example.com', 'Updated', 'Person'],
        ]);

        $response = $this->post(route('sendportal.subscribers.import.store'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('sendportal.subscribers.index'));
        $response->assertSessionHas(
            'success',
            'Imported 1 subscriber(s), updated 1 subscriber(s), skipped 1 suppressed subscriber(s) out of 3'
        );

        $this->assertDatabaseHas('sendportal_subscribers', [
            'workspace_id' => $workspace->id,
            'email' => 'new@example.com',
        ]);

        $this->assertSame('Stay', $suppressed->fresh()->first_name);
        $this->assertNotNull($suppressed->fresh()->unsubscribed_at);
        $this->assertSame(UnsubscribeEventType::BOUNCE, $suppressed->fresh()->unsubscribe_event_id);

        $this->assertSame('Updated', $active->fresh()->first_name);
        $this->assertNull($active->fresh()->unsubscribed_at);
    }

    public function test_import_page_mentions_suppression_policy(): void
    {
        [, $user] = $this->createUserAndWorkspace();
        $this->loginUser($user);

        $response = $this->get(route('sendportal.subscribers.import'));

        $response->assertOk();
        $response->assertSee(__('Addresses that are already unsubscribed, bounced or complained stay suppressed. Matching rows are skipped and counted in the import summary.'));
    }

    /**
     * @param  array<int, array<int, string|int>>  $rows
     */
    protected function createFakeCsvFile(array $rows): UploadedFile
    {
        $rows = array_map(
            static function ($row) {
                return implode(',', $row);
            },
            $rows
        );

        array_unshift($rows, implode(',', ['id', 'email', 'first_name', 'last_name']));

        return UploadedFile::fake()->createWithContent('subscribers.csv', implode("\n", $rows));
    }
}
