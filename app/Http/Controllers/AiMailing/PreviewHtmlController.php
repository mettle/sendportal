<?php

declare(strict_types=1);

namespace App\Http\Controllers\AiMailing;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Accepts unsaved editor HTML and returns it as a same-origin document
 * for “Open in new window” (form target=_blank). Avoids blank blob/about:blank popups.
 */
class PreviewHtmlController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $html = (string) $request->input('html', '');

        if (trim($html) === '') {
            $html = '<!doctype html><html><body style="font-family:sans-serif;padding:1.5rem">'
                .'<p>'.e(__('Nothing to preview — the HTML editor is empty.')).'</p>'
                .'</body></html>';
        }

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
