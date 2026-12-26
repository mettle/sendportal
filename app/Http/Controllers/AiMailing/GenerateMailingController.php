<?php

declare(strict_types=1);

namespace App\Http\Controllers\AiMailing;

use App\Http\Controllers\Controller;
use App\Http\Requests\AiMailing\GenerateMailingRequest;
use App\Services\AiMailing\ClaudeMailingGenerator;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use Throwable;

class GenerateMailingController extends Controller
{
    public function __invoke(
        GenerateMailingRequest $request,
        ClaudeMailingGenerator $generator
    ): JsonResponse {
        // Skill generate can exceed default PHP request budgets on Herd/nginx.
        @set_time_limit(360);
        @ini_set('max_execution_time', '360');
        @ini_set('default_socket_timeout', '360');

        try {
            $result = $generator->generate($request->mailingInput());
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => __('AI mailing failed unexpectedly. Check the logs.'),
            ], 500);
        }

        return response()->json([
            'subject' => $result['subject'],
            'html' => $result['html'],
        ]);
    }
}
