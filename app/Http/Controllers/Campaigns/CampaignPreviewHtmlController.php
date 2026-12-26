<?php

declare(strict_types=1);

namespace App\Http\Controllers\Campaigns;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Repositories\Campaigns\CampaignTenantRepositoryInterface;

/**
 * Same-origin HTML document for campaign preview iframes / new windows.
 * Avoids blank srcdoc/blob rendering for full email documents.
 */
class CampaignPreviewHtmlController extends Controller
{
    public function __invoke(
        int $id,
        CampaignTenantRepositoryInterface $campaigns
    ): Response {
        /** @var Campaign $campaign */
        $campaign = $campaigns->find(Sendportal::currentWorkspaceId(), $id);

        $html = (string) ($campaign->merged_content ?? '');

        if (trim($html) === '') {
            $html = '<!doctype html><html><body style="font-family:sans-serif;padding:1.5rem;color:#c82333">'
                .'<p>'.e(__('This campaign has no HTML content saved yet.')).'</p>'
                .'</body></html>';
        } elseif ($this->looksLikeEmptyUnlayerStub($html)) {
            $html = '<!doctype html><html><body style="font-family:sans-serif;padding:1.5rem;color:#333">'
                .'<p><strong>'.e(__('This campaign’s saved HTML looks like an empty Unlayer canvas.')).'</strong></p>'
                .'<p>'.e(__('Go back to Edit, switch to HTML mode, insert/paste your mailing, then Save and continue again.')).'</p>'
                .'</body></html>';
        }

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function looksLikeEmptyUnlayerStub(string $html): bool
    {
        if (! str_contains($html, 'u_body') && ! str_contains($html, 'u-row-container')) {
            return false;
        }

        // Empty Unlayer exports are mostly <style>/media-query CSS with no visible copy.
        $withoutAssets = preg_replace('#<(style|script)[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($withoutAssets)) ?? '');

        return $text === '';
    }
}
