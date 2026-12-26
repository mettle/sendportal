<?php

declare(strict_types=1);

namespace App\Providers;

use App\AiMailing\Models\AiSkill;
use App\Credits\Observers\CampaignCreditObserver;
use App\Credits\Observers\MessageCreditObserver;
use App\Credits\Services\CreditQuotaService;
use App\Credits\Services\CreditService;
use App\Http\Controllers\Subscribers\SubscribersImportController as AppSubscribersImportController;
use App\Listeners\Webhooks\HandleSesWebhook as AppHandleSesWebhook;
use App\Livewire\Setup;
use App\Models\ApiToken;
use App\Models\SesBounce;
use App\Models\User;
use App\Services\Campaigns\CampaignBounceOverviewService;
use App\Services\Webhooks\EmailWebhookService as AppEmailWebhookService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use RuntimeException;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Http\Controllers\Subscribers\SubscribersImportController as CoreSubscribersImportController;
use Sendportal\Base\Interfaces\QuotaServiceInterface;
use Sendportal\Base\Listeners\Webhooks\HandleSesWebhook as CoreHandleSesWebhook;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Models\Template;
use Sendportal\Base\Services\Webhooks\EmailWebhookService as CoreEmailWebhookService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CreditService::class);

        $this->app->bind(QuotaServiceInterface::class, CreditQuotaService::class);

        // Suppression-safe CSV import (never re-subscribes bounced/complained/unsubscribed).
        $this->app->bind(CoreSubscribersImportController::class, AppSubscribersImportController::class);

        $this->app->bind(CoreEmailWebhookService::class, AppEmailWebhookService::class);
        $this->app->bind(CoreHandleSesWebhook::class, AppHandleSesWebhook::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrap();

        // App-layer SendPortal view overrides (Unlayer editor, etc.)
        $this->app['view']->prependNamespace(
            'sendportal',
            resource_path('views/sendportal')
        );

        Campaign::observe(CampaignCreditObserver::class);
        Message::observe(MessageCreditObserver::class);

        View::composer('layouts.header.creditsBalance', function ($view) {
            $available = null;

            if (auth()->check() && auth()->user()->currentWorkspaceId()) {
                $available = app(CreditService::class)
                    ->available((int) auth()->user()->currentWorkspaceId());
            }

            $view->with('creditAvailable', $available);
        });

        View::composer('sendportal::campaigns.reports.index', function ($view) {
            $campaign = $view->getData()['campaign'] ?? null;
            $overview = [
                'sent' => 0,
                'hard_bounces' => 0,
                'soft_bounces' => 0,
                'complaints' => 0,
                'hard_bounce_rate' => 0.0,
                'soft_bounce_rate' => 0.0,
                'complaint_rate' => 0.0,
            ];

            if ($campaign instanceof Campaign) {
                $overview = app(CampaignBounceOverviewService::class)->forCampaign($campaign);
            }

            $view->with('bounceOverview', $overview);
        });

        View::composer('sendportal::subscribers.show', function ($view) {
            $subscriber = $view->getData()['subscriber'] ?? null;
            $bounceType = null;
            $softBounceCount = 0;

            if ($subscriber instanceof Subscriber && Schema::hasTable('sendportal_ses_bounces')) {
                $latestBounce = SesBounce::query()
                    ->where('workspace_id', $subscriber->workspace_id)
                    ->where('subscriber_id', $subscriber->id)
                    ->orderByDesc('bounced_at')
                    ->orderByDesc('id')
                    ->first();

                $bounceType = $latestBounce?->bounce_type;
                $softBounceCount = SesBounce::query()
                    ->where('workspace_id', $subscriber->workspace_id)
                    ->where('subscriber_id', $subscriber->id)
                    ->where('bounce_type', SesBounce::TRANSIENT)
                    ->count();
            }

            $view->with([
                'sesBounceTypeLabel' => SesBounce::labelFor($bounceType),
                'sesSoftBounceCount' => $softBounceCount,
            ]);
        });

        View::composer('sendportal::partials.unlayer-editor', function ($view) {
            $skills = collect();
            $defaultId = null;

            if (Schema::hasTable('ai_skills')) {
                $skills = AiSkill::query()
                    ->orderByDesc('is_default')
                    ->orderBy('name')
                    ->get(['id', 'name', 'is_default']);

                $defaultId = $skills->firstWhere('is_default', true)?->id;
            }

            $view->with([
                'aiSkills' => $skills,
                'aiSkillsDefaultId' => $defaultId,
            ]);
        });

        Sendportal::setCurrentWorkspaceIdResolver(
            static function () {
                /** @var User $user */
                $user = auth()->user();
                $request = request();
                $workspaceId = null;

                if ($user && $user->currentWorkspaceId()) {
                    $workspaceId = $user->currentWorkspaceId();
                } elseif ($request && (($apiToken = $request->bearerToken()) || ($apiToken = $request->get('api_token')))) {
                    $workspaceId = ApiToken::resolveWorkspaceId($apiToken);
                }

                if (! $workspaceId) {
                    throw new RuntimeException('Current Workspace ID Resolver must not return a null value.');
                }

                return $workspaceId;
            }
        );

        Sendportal::setSidebarHtmlContentResolver(
            static function () {
                return view('layouts.sidebar.manageUsersMenuItem')->render();
            }
        );

        Sendportal::setHeaderHtmlContentResolver(
            static function () {
                return view('layouts.header.userManagementHeader')->render();
            }
        );

        Livewire::component('setup', Setup::class);

        $this->persistUnlayerDesign(Template::class);
        $this->persistUnlayerDesign(Campaign::class);
    }

    /**
     * Persist Unlayer design JSON from the request onto SendPortal models.
     *
     * Core FormRequests only validate `content`; this keeps design JSON in sync
     * without patching vendor controllers.
     *
     * @param  class-string  $modelClass
     */
    private function persistUnlayerDesign(string $modelClass): void
    {
        $modelClass::saving(static function ($model): void {
            $request = request();

            if (! $request || ! $request->exists('unlayer_design')) {
                return;
            }

            $design = $request->input('unlayer_design');

            $model->unlayer_design = ($design === null || $design === '') ? null : $design;
        });
    }
}
