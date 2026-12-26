<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

/**
 * Secret HTTP cron for hosts without crontab (e.g. one.com + cron-job.org).
 */
class CronController extends Controller
{
    public function __invoke(Request $request, ?string $token = null): Response
    {
        $secret = (string) config('sendportal-host.cron_secret', '');
        $provided = (string) ($token ?? $request->query('token', ''));

        if ($secret === '' || $provided === '' || strlen($provided) !== strlen($secret) || ! hash_equals($secret, $provided)) {
            abort(404);
        }

        Artisan::call('schedule:run');
        Artisan::call('queue:work', [
            '--stop-when-empty' => true,
            '--max-time' => 50,
        ]);

        return response('ok', 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
