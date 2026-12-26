<?php

use App\Http\Controllers\Admin\AiSkills\AiSkillController;
use App\Http\Controllers\Admin\Credits\OverviewController as CreditsOverviewController;
use App\Http\Controllers\Admin\Credits\PackageController as CreditPackageController;
use App\Http\Controllers\Admin\Credits\WorkspaceCreditsController;
use App\Http\Controllers\AiMailing\GenerateMailingController;
use App\Http\Controllers\AiMailing\PreviewHtmlController;
use App\Http\Controllers\Campaigns\CampaignPreviewHtmlController;
use App\Http\Controllers\Auth\ApiTokenController;
use App\Http\Controllers\Credits\HistoryController as CreditsHistoryController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\Suppression\OverviewController as SuppressionOverviewController;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\OwnsCurrentWorkspace;
use App\Http\Middleware\RequireWorkspace;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Sendportal\Base\Facades\Sendportal;

// Registration routes are needed for invitees even when public signup is off.
$authRegistrationEnabled = (bool) config('sendportal-host.auth.register', false)
    || (bool) config('sendportal-host.auth.invite', false);

Auth::routes(
    [
        'verify' => $authRegistrationEnabled,
        'register' => $authRegistrationEnabled,
        'reset' => config('sendportal-host.auth.password_reset'),
    ]
);

Route::get('setup', 'SetupController@index')->name('setup');

// External HTTP cron (no session). GET and HEAD. Wrong/missing token → 404.
Route::get('cron/{token?}', CronController::class)
    ->where('token', '[^/]+')
    ->name('cron.run');

// Auth.
Route::middleware('auth')->namespace('Auth')->group(
    static function (Router $authRouter) {
        // Profile.
        $authRouter->middleware('verified')->name('profile.')->prefix('profile')->group(
            static function (
                Router $profileRouter
            ) {
                $profileRouter->get('/', 'ProfileController@show')->name('show');
                $profileRouter->get('/edit', 'ProfileController@edit')->name('edit');
                $profileRouter->put('/', 'ProfileController@update')->name('update');

                // Password
                $profileRouter->name('password.')->prefix('password')->group(
                    static function (
                        Router $passwordRouter
                    ) {
                        $passwordRouter->get('/edit', 'ChangePasswordController@edit')->name('edit');
                        $passwordRouter->put('/', 'ChangePasswordController@update')->name('update');
                    }
                );
            }
        );

        // API Tokens.
        $authRouter->middleware('verified')->name('api-tokens.')->prefix('api-tokens')->group(static function (Router $apiTokenRouter) {
            $apiTokenRouter->get('/', [ApiTokenController::class, 'index'])->name('index');
            $apiTokenRouter->post('/', [ApiTokenController::class, 'store'])->name('store');
            $apiTokenRouter->delete('{tokenid}', [ApiTokenController::class, 'destroy'])->name('destroy');
        });
    }
);

// Workspace User Management.
Route::namespace('Workspaces')
    ->middleware(['auth', 'verified', RequireWorkspace::class, OwnsCurrentWorkspace::class])
    ->name('users.')
    ->prefix('users')
    ->group(
        static function (Router $workspacesRouter) {
            $workspacesRouter->get('/', 'WorkspaceUsersController@index')->name('index');
            $workspacesRouter->post('/', 'WorkspaceUsersController@store')->name('store');
            $workspacesRouter->delete('{userId}', 'WorkspaceUsersController@destroy')->name('destroy');

            // Invitations.
            $workspacesRouter->name('invitations.')->prefix('invitations')
                ->group(
                    static function (Router $invitationsRouter) {
                        $invitationsRouter->post('/', 'WorkspaceInvitationsController@store')->name('store');
                        $invitationsRouter->delete('{invitation}', 'WorkspaceInvitationsController@destroy')
                            ->name('destroy');
                    }
                );
        }
    );

// Workspace Management.
Route::namespace('Workspaces')->middleware(
    [
        'auth',
        'verified',
        RequireWorkspace::class,
    ]
)->group(
    static function (Router $workspaceRouter) {
        $workspaceRouter->resource('workspaces', 'WorkspacesController')->except(
            [
                'create',
                'show',
                'destroy',
            ]
        );

        // Workspace Switching.
        $workspaceRouter->get('workspaces/{workspace}/switch', 'SwitchWorkspaceController@switch')
            ->name('workspaces.switch');

        // Invitations.
        $workspaceRouter->post('workspaces/invitations/{invitation}/accept', 'PendingInvitationController@accept')
            ->name('workspaces.invitations.accept');
        $workspaceRouter->post('workspaces/invitations/{invitation}/reject', 'PendingInvitationController@reject')
            ->name('workspaces.invitations.reject');
    }
);

Route::middleware(['auth', 'verified', RequireWorkspace::class])->group(
    static function () {
        Sendportal::webRoutes();

        // Alias: mailing lists are Tags in SendPortal core (`/tags`).
        Route::get('lists', static fn () => redirect()->route('sendportal.tags.index'))
            ->name('lists.index');

        Route::get('credits', CreditsHistoryController::class)->name('credits.history');
        Route::get('suppression', SuppressionOverviewController::class)->name('suppression.overview');

        // Claude AI mailing — generate email HTML from a brief (never auto-sends).
        Route::post('ai-mailing/generate', GenerateMailingController::class)
            ->middleware('throttle:10,1')
            ->name('ai-mailing.generate');

        // Same-origin HTML documents for reliable preview iframes / popups.
        Route::post('ai-mailing/preview-html', PreviewHtmlController::class)
            ->middleware('throttle:30,1')
            ->name('ai-mailing.preview-html');

        Route::get('campaigns/{id}/preview-html', CampaignPreviewHtmlController::class)
            ->name('campaigns.preview-html');
    }
);

Route::middleware(['auth', 'verified', EnsureUserIsAdmin::class])
    ->prefix('admin/credits')
    ->name('admin.credits.')
    ->group(static function (Router $router) {
        $router->get('/', CreditsOverviewController::class)->name('overview');

        $router->get('packages', [CreditPackageController::class, 'index'])->name('packages.index');
        $router->get('packages/create', [CreditPackageController::class, 'create'])->name('packages.create');
        $router->post('packages', [CreditPackageController::class, 'store'])->name('packages.store');
        $router->get('packages/{package}/edit', [CreditPackageController::class, 'edit'])->name('packages.edit');
        $router->put('packages/{package}', [CreditPackageController::class, 'update'])->name('packages.update');
        $router->delete('packages/{package}', [CreditPackageController::class, 'destroy'])->name('packages.destroy');

        $router->get('workspaces/{workspace}', [WorkspaceCreditsController::class, 'show'])->name('show');
        $router->post('workspaces/{workspace}/packages', [WorkspaceCreditsController::class, 'assignPackage'])->name('assign-package');
        $router->post('workspaces/{workspace}/adjustments', [WorkspaceCreditsController::class, 'adjust'])->name('adjust');
    });

Route::middleware(['auth', 'verified', EnsureUserIsAdmin::class])
    ->prefix('admin/ai-skills')
    ->name('admin.ai-skills.')
    ->group(static function (Router $router) {
        $router->get('/', [AiSkillController::class, 'index'])->name('index');
        $router->get('create', [AiSkillController::class, 'create'])->name('create');
        $router->post('/', [AiSkillController::class, 'store'])->name('store');
        $router->get('{aiSkill}/edit', [AiSkillController::class, 'edit'])->name('edit');
        $router->put('{aiSkill}', [AiSkillController::class, 'update'])->name('update');
        $router->delete('{aiSkill}', [AiSkillController::class, 'destroy'])->name('destroy');
    });

Sendportal::publicWebRoutes();
