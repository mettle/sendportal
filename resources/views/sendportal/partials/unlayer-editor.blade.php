{{--
    Shared content editor for Templates / Campaigns.

    Modes:
      - Unlayer: drag-and-drop embed; on save exports HTML + design JSON
      - HTML: plain textarea (raw HTML paste); on save updates content only
        and leaves unlayer_design unchanged so you can switch back

    Expected variables:
      - $content: existing HTML (string|null)
      - $design: existing Unlayer design JSON (string|array|null)
--}}

@php
    $projectId = (int) config('unlayer.project_id');
    $editorHeight = config('unlayer.editor_height', '700px');
    $displayMode = config('unlayer.display_mode', 'email');

    $rawDesign = $design ?? null;
    if (is_string($rawDesign) && $rawDesign !== '') {
        $decodedDesign = json_decode($rawDesign, true);
        $initialDesign = json_last_error() === JSON_ERROR_NONE ? $decodedDesign : null;
    } elseif (is_array($rawDesign)) {
        $initialDesign = $rawDesign;
    } else {
        $initialDesign = null;
    }

    $hasDesign = $initialDesign !== null;
    $designFieldValue = old('unlayer_design', is_string($rawDesign) ? $rawDesign : ($rawDesign ? json_encode($rawDesign) : ''));
    $contentValue = old('content', $content ?? '');
@endphp

@push('css')
    <style>
        .editor-mode-toggle .btn.active {
            pointer-events: none;
        }

        #unlayer-editor-container {
            width: 100%;
            height: {{ $editorHeight }};
            min-height: 600px;
            border: 1px solid #dee2e6;
            background: #f8f9fa;
        }

        #id-field-content-html {
            min-height: 420px;
            resize: both;
            font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            font-size: 0.875rem;
        }

        .html-view-toggle .btn.active {
            pointer-events: none;
        }

        /* Iframes ignore CSS resize; wrap so the pane gets a bottom-right handle like the textarea. */
        .html-preview-resizer {
            resize: both;
            overflow: auto;
            width: 100%;
            max-width: 100%;
            min-width: 240px;
            height: 520px;
            min-height: 200px;
            border: 1px solid #ced4da;
            background: #fff;
        }

        .html-preview-resizer #html-live-preview {
            display: block;
            width: 100%;
            height: 100%;
            min-height: 100%;
            border: 0;
            background: #fff;
        }

        #html-preview-pane.is-split {
            margin-top: 0.75rem;
        }

        .editor-mode-note {
            font-size: 0.875rem;
            color: #6c757d;
        }

        .ai-mailing-panel {
            border: 1px solid #dee2e6;
            background: #f8f9fa;
            padding: 1rem 1.25rem;
            border-radius: 0.25rem;
        }

        .ai-mailing-panel .ai-mailing-preview {
            width: 100%;
            min-height: 280px;
            height: 320px;
            border: 1px solid #ced4da;
            background: #fff;
        }

        .ai-mailing-status {
            font-size: 0.875rem;
        }

        .ai-mailing-status.is-error {
            color: #c82333;
        }

        .ai-mailing-status.is-ok {
            color: #1e7e34;
        }
    </style>
@endpush

<div class="form-group row" id="ai-mailing-row">
    <label class="control-label col-sm-2">{{ __('AI mailing') }}</label>
    <div class="col-sm-10">
        <div class="ai-mailing-panel">
            <p class="editor-mode-note mb-3">
                {{ __('Describe the mailing briefly. Claude generates email-safe HTML you can preview and insert. Nothing is sent automatically.') }}
            </p>

            <div class="form-group mb-3">
                <label for="ai-mailing-brief" class="sr-only">{{ __('Brief') }}</label>
                <textarea
                    id="ai-mailing-brief"
                    class="form-control"
                    rows="4"
                    maxlength="4000"
                    placeholder="{{ __('e.g. Spring sale for existing customers: 20% off outdoor gear, CTA to shop page, warm friendly tone') }}"
                ></textarea>
            </div>

            <div class="form-row">
                <div class="form-group col-md-3 mb-3">
                    <label for="ai-mailing-tone" class="small mb-1">{{ __('Tone') }}</label>
                    <select id="ai-mailing-tone" class="form-control form-control-sm">
                        <option value="">{{ __('Default') }}</option>
                        <option value="professional">{{ __('Professional') }}</option>
                        <option value="friendly">{{ __('Friendly') }}</option>
                        <option value="urgent">{{ __('Urgent') }}</option>
                        <option value="playful">{{ __('Playful') }}</option>
                    </select>
                </div>
                <div class="form-group col-md-3 mb-3">
                    <label for="ai-mailing-language" class="small mb-1">{{ __('Language') }}</label>
                    <select id="ai-mailing-language" class="form-control form-control-sm">
                        <option value="en">English</option>
                        <option value="nl">Nederlands</option>
                    </select>
                </div>
                <div class="form-group col-md-3 mb-3">
                    <label for="ai-mailing-skill" class="small mb-1">{{ __('Skill') }}</label>
                    <select id="ai-mailing-skill" class="form-control form-control-sm">
                        <option value="">{{ __('None (prompt only)') }}</option>
                        @foreach (($aiSkills ?? collect()) as $aiSkill)
                            <option
                                value="{{ $aiSkill->id }}"
                                @selected(($aiSkillsDefaultId ?? null) === $aiSkill->id)
                            >{{ $aiSkill->name }}@if($aiSkill->is_default) ({{ __('default') }})@endif</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-3 mb-3 d-flex align-items-end">
                    <button type="button" class="btn btn-sm btn-primary" id="ai-mailing-generate">
                        {{ __('Generate') }}
                    </button>
                </div>
            </div>

            <p id="ai-mailing-status" class="ai-mailing-status mb-2" hidden></p>

            <div id="ai-mailing-result" hidden>
                <div class="form-group mb-2">
                    <label for="ai-mailing-subject" class="small mb-1">{{ __('Suggested subject') }}</label>
                    <input type="text" id="ai-mailing-subject" class="form-control form-control-sm" readonly>
                </div>
                <div class="mb-2">
                    <span class="small text-muted">{{ __('Preview') }}</span>
                    <iframe id="ai-mailing-preview" class="ai-mailing-preview mt-1" title="{{ __('AI mailing preview') }}"></iframe>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <button type="button" class="btn btn-sm btn-success" id="ai-mailing-insert">
                        {{ __('Insert into HTML editor') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="ai-mailing-apply-subject">
                        {{ __('Apply subject') }}
                    </button>
                </div>
                <p class="editor-mode-note mt-2 mb-0">
                    {{ __('Insert switches to HTML mode and replaces the content textarea. Review before saving. Unlayer design JSON is left unchanged.') }}
                </p>
            </div>
        </div>
    </div>
</div>

<div class="form-group row">
    <label class="control-label col-sm-2">{{ __('Editor') }}</label>
    <div class="col-sm-10">
        <div class="btn-group btn-group-sm editor-mode-toggle" role="group" aria-label="{{ __('Editor mode') }}">
            <button type="button" class="btn btn-outline-primary" data-editor-mode="unlayer" id="btn-mode-unlayer" @if($projectId <= 0) disabled @endif>
                {{ __('Unlayer') }}
            </button>
            <button type="button" class="btn btn-outline-primary" data-editor-mode="html" id="btn-mode-html">
                {{ __('HTML') }}
            </button>
        </div>
        @if ($projectId <= 0)
            <p class="editor-mode-note mt-2 mb-0">
                {{ __('Set UNLAYER_PROJECT_ID in your .env to enable the Unlayer drag-and-drop builder.') }}
            </p>
        @endif
    </div>
</div>

<div class="form-group row form-group-content" id="unlayer-mode-panel" hidden>
    <label class="control-label col-sm-2">{{ __('Email Builder') }}</label>
    <div class="col-sm-10">
        <div id="unlayer-editor-container"></div>
        <p class="editor-mode-note mt-2 mb-0">
            {{ __('Unlayer mode saves HTML for sending and design JSON so you can re-edit later.') }}
        </p>
    </div>
</div>

<div class="form-group row form-group-content" id="html-mode-panel" hidden>
    <label for="id-field-content-html" class="control-label col-sm-2">{{ __('Content') }}</label>
    <div class="col-sm-10">
        <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 0.5rem;">
            <div class="btn-group btn-group-sm html-view-toggle" role="group" aria-label="{{ __('HTML view') }}">
                <button type="button" class="btn btn-outline-secondary" data-html-view="code" id="btn-html-view-code">
                    {{ __('Code') }}
                </button>
                <button type="button" class="btn btn-outline-secondary" data-html-view="preview" id="btn-html-view-preview">
                    {{ __('Preview') }}
                </button>
                <button type="button" class="btn btn-outline-secondary" data-html-view="both" id="btn-html-view-both">
                    {{ __('Both') }}
                </button>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btn-html-open-preview">
                {{ __('Open in new window') }}
            </button>
            <span class="editor-mode-note mb-0" data-html-preview-build="v6-preview-route">{{ __('Live preview — updates as you type. If empty, use Open in new window.') }}</span>
        </div>

        <div id="html-code-pane">
            <textarea id="id-field-content-html" class="form-control" name="content" cols="50" rows="20">{{ $contentValue }}</textarea>
        </div>
        <div id="html-preview-pane" hidden>
            {{--
              Trusted admin HTML mode: no sandbox. Blob URL is the primary load path
              (more reliable than srcdoc alone for full email documents); srcdoc is fallback.
              Outer .html-preview-resizer provides the same corner resize handle as the textarea.
            --}}
            <div class="html-preview-resizer">
                <iframe
                    id="html-live-preview"
                    title="{{ __('HTML mailing preview') }}"
                    referrerpolicy="no-referrer"
                ></iframe>
            </div>
        </div>

        <p class="editor-mode-note mt-2 mb-0">
            {{ __('HTML mode saves the textarea into content only. Existing Unlayer design JSON is left unchanged so you can switch back; it is not updated from pasted HTML.') }}
        </p>
    </div>
</div>

<textarea id="id-field-unlayer-design" class="d-none" name="unlayer_design" aria-hidden="true">{{ $designFieldValue }}</textarea>
<input type="hidden" name="editor_mode" id="id-field-editor-mode" value="unlayer">

@push('js')
    @if ($projectId > 0)
        <script src="https://editor.unlayer.com/embed.js"></script>
    @endif
    <script>
        (function () {
            var projectId = {{ $projectId }};
            var hasDesign = @json($hasDesign);
            var initialDesign = @json($initialDesign);
            var contentField = document.getElementById('id-field-content-html');
            var designField = document.getElementById('id-field-unlayer-design');
            var modeField = document.getElementById('id-field-editor-mode');
            var form = contentField ? contentField.closest('form') : null;
            var unlayerPanel = document.getElementById('unlayer-mode-panel');
            var htmlPanel = document.getElementById('html-mode-panel');
            var btnUnlayer = document.getElementById('btn-mode-unlayer');
            var btnHtml = document.getElementById('btn-mode-html');
            var htmlCodePane = document.getElementById('html-code-pane');
            var htmlPreviewPane = document.getElementById('html-preview-pane');
            var htmlLivePreview = document.getElementById('html-live-preview');
            var btnHtmlViewCode = document.getElementById('btn-html-view-code');
            var btnHtmlViewPreview = document.getElementById('btn-html-view-preview');
            var btnHtmlViewBoth = document.getElementById('btn-html-view-both');
            var storageKey = 'sendportal-editor-mode:' + (form && form.getAttribute('action') ? form.getAttribute('action') : window.location.pathname);
            var htmlViewStorageKey = 'sendportal-html-view:' + (form && form.getAttribute('action') ? form.getAttribute('action') : window.location.pathname);
            var currentMode = null;
            var currentHtmlView = 'both';
            var unlayerReady = false;
            var unlayerInitialized = false;
            var submitting = false;
            var previewTimer = null;
            var lastPreviewHtml = null;
            var previewBlobUrl = null;
            var btnHtmlOpenPreview = document.getElementById('btn-html-open-preview');

            function rememberedMode() {
                try {
                    return window.localStorage.getItem(storageKey);
                } catch (e) {
                    return null;
                }
            }

            function rememberMode(mode) {
                try {
                    window.localStorage.setItem(storageKey, mode);
                } catch (e) {
                    // ignore quota / private mode
                }
            }

            function defaultMode() {
                if (!projectId) {
                    return 'html';
                }

                // Saved Unlayer design → open the builder.
                if (hasDesign) {
                    return 'unlayer';
                }

                // Existing HTML and no design JSON → HTML is the source of truth
                // (avoid landing in Unlayer then wiping pasted mailings on switch).
                if (contentField && contentField.value.trim().length > 0) {
                    return 'html';
                }

                var remembered = rememberedMode();
                if (remembered === 'unlayer' || remembered === 'html') {
                    return remembered;
                }

                return 'unlayer';
            }

            function setToggleState(mode) {
                [btnUnlayer, btnHtml].forEach(function (btn) {
                    if (!btn) {
                        return;
                    }
                    var active = btn.getAttribute('data-editor-mode') === mode;
                    btn.classList.toggle('active', active);
                    btn.classList.toggle('btn-primary', active);
                    btn.classList.toggle('btn-outline-primary', !active);
                });
            }

            function rememberedHtmlView() {
                try {
                    return window.localStorage.getItem(htmlViewStorageKey);
                } catch (e) {
                    return null;
                }
            }

            function rememberHtmlView(view) {
                try {
                    window.localStorage.setItem(htmlViewStorageKey, view);
                } catch (e) {
                    // ignore quota / private mode
                }
            }

            function revokePreviewBlob() {
                if (previewBlobUrl) {
                    try {
                        URL.revokeObjectURL(previewBlobUrl);
                    } catch (e) {
                        // ignore
                    }
                    previewBlobUrl = null;
                }
            }

            function loadHtmlIntoIframe(iframe, html) {
                if (!iframe) {
                    return;
                }

                var doc = html || '';

                // Prefer the srcdoc JS property (handles full email docs without blob
                // lifecycle quirks). Blob URL is a fallback only.
                try {
                    revokePreviewBlob();
                    iframe.removeAttribute('src');
                    iframe.srcdoc = doc;
                    return;
                } catch (e) {
                    // continue to blob fallback
                }

                try {
                    revokePreviewBlob();
                    var blob = new Blob([doc], { type: 'text/html;charset=utf-8' });
                    previewBlobUrl = URL.createObjectURL(blob);
                    iframe.removeAttribute('srcdoc');
                    iframe.src = previewBlobUrl;
                } catch (e2) {
                    revokePreviewBlob();
                    iframe.removeAttribute('src');
                    try {
                        iframe.srcdoc = doc;
                    } catch (e3) {
                        // ignore
                    }
                }
            }

            function refreshHtmlPreview(force) {
                if (!htmlLivePreview || !contentField) {
                    return;
                }

                var html = contentField.value || '';
                if (!force && html === lastPreviewHtml) {
                    return;
                }

                lastPreviewHtml = html;
                loadHtmlIntoIframe(htmlLivePreview, html);
            }

            function openHtmlPreviewWindow() {
                if (!contentField) {
                    return;
                }

                var html = contentField.value || '';
                if (!html.trim()) {
                    window.alert(@json(__('Nothing to preview — the HTML editor is empty.')));
                    return;
                }

                // Same-origin POST → new tab. More reliable than blob:/about:blank+document.write.
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = previewHtmlUrl;
                form.target = '_blank';
                form.style.display = 'none';

                var token = document.createElement('input');
                token.type = 'hidden';
                token.name = '_token';
                token.value = csrfToken;
                form.appendChild(token);

                var field = document.createElement('textarea');
                field.name = 'html';
                field.value = html;
                form.appendChild(field);

                document.body.appendChild(form);
                form.submit();
                document.body.removeChild(form);
            }

            function scheduleHtmlPreview() {
                if (previewTimer) {
                    window.clearTimeout(previewTimer);
                }
                previewTimer = window.setTimeout(function () {
                    previewTimer = null;
                    refreshHtmlPreview();
                }, 300);
            }

            function setHtmlView(view) {
                if (view !== 'code' && view !== 'preview' && view !== 'both') {
                    view = 'both';
                }

                currentHtmlView = view;
                rememberHtmlView(view);

                [btnHtmlViewCode, btnHtmlViewPreview, btnHtmlViewBoth].forEach(function (btn) {
                    if (!btn) {
                        return;
                    }
                    var active = btn.getAttribute('data-html-view') === view;
                    btn.classList.toggle('active', active);
                    btn.classList.toggle('btn-secondary', active);
                    btn.classList.toggle('btn-outline-secondary', !active);
                });

                if (htmlCodePane) {
                    htmlCodePane.hidden = view === 'preview';
                }
                if (htmlPreviewPane) {
                    htmlPreviewPane.hidden = view === 'code';
                    htmlPreviewPane.classList.toggle('is-split', view === 'both');
                }

                if (view !== 'code') {
                    refreshHtmlPreview();
                }
            }

            function ensureUnlayer() {
                if (!projectId || unlayerInitialized || typeof unlayer === 'undefined') {
                    return;
                }

                unlayerInitialized = true;

                try {
                    unlayer.init({
                        id: 'unlayer-editor-container',
                        projectId: projectId,
                        displayMode: @json($displayMode),
                        mergeTags: [
                            { name: 'Email', value: '@{{email}}', sample: 'subscriber@example.com' },
                            { name: 'First Name', value: '@{{first_name}}', sample: 'Ada' },
                            { name: 'Last Name', value: '@{{last_name}}', sample: 'Lovelace' },
                            { name: 'Unsubscribe URL', value: '@{{unsubscribe_url}}', sample: 'https://example.com/unsubscribe' },
                            { name: 'Webview URL', value: '@{{webview_url}}', sample: 'https://example.com/webview' },
                            { name: 'Content (template slot)', value: '@{{content}}', sample: '' }
                        ]
                    });

                    unlayer.addEventListener('editor:ready', function () {
                        unlayerReady = true;
                        if (initialDesign) {
                            unlayer.loadDesign(initialDesign);
                        }
                    });
                } catch (e) {
                    unlayerInitialized = false;
                }
            }

            function setMode(mode, options) {
                options = options || {};

                if (mode === 'unlayer' && !projectId) {
                    mode = 'html';
                }

                currentMode = mode;
                modeField.value = mode;
                setToggleState(mode);
                rememberMode(mode);

                if (mode === 'unlayer') {
                    htmlPanel.hidden = true;
                    unlayerPanel.hidden = false;
                    try {
                        ensureUnlayer();
                    } catch (e) {
                        // Unlayer init must not break HTML preview handlers.
                    }
                } else {
                    unlayerPanel.hidden = true;
                    htmlPanel.hidden = false;
                    setHtmlView(currentHtmlView);

                    // Pull Unlayer canvas HTML only when it is the source of truth:
                    // empty textarea, or a saved Unlayer design exists. Never overwrite
                    // existing pasted/saved HTML when there is no design JSON — that was
                    // wiping Seyntex-style mailings and leaving a blank preview.
                    var existingHtml = (contentField.value || '').trim();
                    var shouldExportFromUnlayer = options.fromUnlayer
                        && unlayerReady
                        && typeof unlayer !== 'undefined'
                        && (!existingHtml || hasDesign);

                    if (shouldExportFromUnlayer) {
                        unlayer.exportHtml(function (data) {
                            if (data && typeof data.html === 'string') {
                                contentField.value = data.html;
                                refreshHtmlPreview(true);
                            }
                        });
                    } else {
                        refreshHtmlPreview(true);
                    }
                }
            }

            if (btnUnlayer) {
                btnUnlayer.addEventListener('click', function () {
                    setMode('unlayer');
                });
            }

            if (btnHtml) {
                btnHtml.addEventListener('click', function () {
                    setMode('html', { fromUnlayer: currentMode === 'unlayer' });
                });
            }

            [btnHtmlViewCode, btnHtmlViewPreview, btnHtmlViewBoth].forEach(function (btn) {
                if (!btn) {
                    return;
                }
                btn.addEventListener('click', function () {
                    setHtmlView(btn.getAttribute('data-html-view'));
                });
            });

            if (btnHtmlOpenPreview) {
                btnHtmlOpenPreview.addEventListener('click', function () {
                    openHtmlPreviewWindow();
                });
            }

            if (contentField) {
                contentField.addEventListener('input', scheduleHtmlPreview);
                contentField.addEventListener('change', scheduleHtmlPreview);
            }

            window.addEventListener('beforeunload', revokePreviewBlob);

            var rememberedView = rememberedHtmlView();
            if (rememberedView === 'code' || rememberedView === 'preview' || rememberedView === 'both') {
                currentHtmlView = rememberedView;
            }

            setMode(defaultMode());

            if (form) {
                form.addEventListener('submit', function (event) {
                    if (submitting) {
                        return;
                    }

                    // HTML mode: content textarea already has the value; keep design JSON as-is.
                    // Never let an empty Unlayer canvas overwrite pasted/AI HTML on save.
                    if (currentMode !== 'unlayer') {
                        if (modeField) {
                            modeField.value = 'html';
                        }
                        return;
                    }

                    if (!projectId || typeof unlayer === 'undefined') {
                        return;
                    }

                    event.preventDefault();

                    unlayer.exportHtml(function (data) {
                        var exported = (data && typeof data.html === 'string') ? data.html : '';
                        var existing = (contentField.value || '').trim();
                        var exportedLooksEmpty = !exported.trim()
                            || (exported.indexOf('u_body') !== -1 && exported.replace(/<[^>]+>/g, '').replace(/\s+/g, ' ').trim().length < 80);

                        // Protect AI/pasted HTML if Unlayer export is an empty stub.
                        if (existing && exportedLooksEmpty && !hasDesign) {
                            if (modeField) {
                                modeField.value = 'html';
                            }
                            submitting = true;
                            if (typeof form.requestSubmit === 'function') {
                                form.requestSubmit();
                            } else {
                                form.submit();
                            }
                            return;
                        }

                        contentField.value = exported;
                        designField.value = data.design ? JSON.stringify(data.design) : '';
                        submitting = true;

                        if (typeof form.requestSubmit === 'function') {
                            form.requestSubmit();
                        } else {
                            form.submit();
                        }
                    });
                });
            }

            // --- AI mailing panel (generate → preview → insert HTML) ---
            var aiBrief = document.getElementById('ai-mailing-brief');
            var aiTone = document.getElementById('ai-mailing-tone');
            var aiLanguage = document.getElementById('ai-mailing-language');
            var aiSkill = document.getElementById('ai-mailing-skill');
            var aiGenerate = document.getElementById('ai-mailing-generate');
            var aiStatus = document.getElementById('ai-mailing-status');
            var aiResult = document.getElementById('ai-mailing-result');
            var aiSubject = document.getElementById('ai-mailing-subject');
            var aiPreview = document.getElementById('ai-mailing-preview');
            var aiInsert = document.getElementById('ai-mailing-insert');
            var aiApplySubject = document.getElementById('ai-mailing-apply-subject');
            var lastAiHtml = '';
            var generateUrl = @json(route('ai-mailing.generate'));
            var previewHtmlUrl = @json(route('ai-mailing.preview-html'));
            var csrfToken = @json(csrf_token());

            function setAiStatus(message, kind) {
                if (!aiStatus) {
                    return;
                }
                if (!message) {
                    aiStatus.hidden = true;
                    aiStatus.textContent = '';
                    aiStatus.classList.remove('is-error', 'is-ok');
                    return;
                }
                aiStatus.hidden = false;
                aiStatus.textContent = message;
                aiStatus.classList.toggle('is-error', kind === 'error');
                aiStatus.classList.toggle('is-ok', kind === 'ok');
            }

            function campaignSubjectField() {
                return document.querySelector('input[name="subject"]');
            }

            if (aiGenerate) {
                aiGenerate.addEventListener('click', function () {
                    var brief = aiBrief ? aiBrief.value.trim() : '';
                    if (brief.length < 10) {
                        setAiStatus(@json(__('Enter a brief of at least 10 characters.')), 'error');
                        return;
                    }

                    aiGenerate.disabled = true;
                    var usingSkill = !!(aiSkill && aiSkill.value);
                    setAiStatus(
                        usingSkill
                            ? @json(__('Generating with Claude skill… this can take 1–3 minutes. Keep this tab open.'))
                            : @json(__('Generating with Claude…')),
                        null
                    );
                    if (aiResult) {
                        aiResult.hidden = true;
                    }

                    var controller = (typeof AbortController !== 'undefined') ? new AbortController() : null;
                    // Browser-side ceiling above nginx/PHP skill budget (~360s).
                    var fetchTimeoutMs = usingSkill ? 390000 : 120000;
                    var timeoutId = controller ? setTimeout(function () {
                        controller.abort();
                    }, fetchTimeoutMs) : null;

                    fetch(generateUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            brief: brief,
                            tone: aiTone ? aiTone.value : '',
                            language: aiLanguage ? aiLanguage.value : 'en',
                            skill_id: aiSkill && aiSkill.value ? parseInt(aiSkill.value, 10) : null
                        }),
                        signal: controller ? controller.signal : undefined
                    }).then(function (response) {
                        return response.text().then(function (raw) {
                            var data = null;
                            if (raw) {
                                try {
                                    data = JSON.parse(raw);
                                } catch (parseErr) {
                                    data = null;
                                }
                            }

                            if (!data) {
                                var gatewayHint = (response.status === 504 || response.status === 502 || response.status === 408)
                                    ? @json(__('Gateway/proxy timed out while waiting for Claude. Wait a moment and try again.'))
                                    : (@json(__('Server returned a non-JSON response')) + ' (HTTP ' + String(response.status || '?') + ').');
                                throw new Error(gatewayHint);
                            }

                            return { ok: response.ok, status: response.status, data: data };
                        });
                    }).then(function (result) {
                        if (!result.ok) {
                            var msg = (result.data && result.data.message)
                                ? result.data.message
                                : (result.data && result.data.errors && result.data.errors.brief)
                                    ? result.data.errors.brief[0]
                                    : @json(__('Generation failed.'));
                            setAiStatus(msg, 'error');
                            return;
                        }

                        lastAiHtml = result.data.html || '';
                        if (aiSubject) {
                            aiSubject.value = result.data.subject || '';
                        }
                        if (aiPreview) {
                            try {
                                aiPreview.removeAttribute('src');
                                aiPreview.srcdoc = lastAiHtml;
                            } catch (e) {
                                try {
                                    var aiBlob = new Blob([lastAiHtml], { type: 'text/html;charset=utf-8' });
                                    aiPreview.removeAttribute('srcdoc');
                                    aiPreview.src = URL.createObjectURL(aiBlob);
                                } catch (e2) {
                                    // ignore
                                }
                            }
                        }
                        if (aiResult) {
                            aiResult.hidden = false;
                        }
                        setAiStatus(@json(__('Preview ready. Insert when it looks good.')), 'ok');
                    }).catch(function (err) {
                        var message;
                        if (err && err.name === 'AbortError') {
                            message = @json(__('Request timed out while generating. Skill runs can take a few minutes — try again.'));
                        } else if (err && err.message) {
                            message = err.message;
                        } else {
                            message = @json(__('Network error while generating. If you used a skill, wait and retry — long runs can hit proxy timeouts.'));
                        }
                        setAiStatus(message, 'error');
                    }).finally(function () {
                        if (timeoutId) {
                            clearTimeout(timeoutId);
                        }
                        aiGenerate.disabled = false;
                    });
                });
            }

            if (aiInsert) {
                aiInsert.addEventListener('click', function () {
                    if (!lastAiHtml || !contentField) {
                        setAiStatus(@json(__('Nothing to insert yet. Generate first.')), 'error');
                        return;
                    }

                    setMode('html');
                    contentField.value = lastAiHtml;
                    refreshHtmlPreview(true);
                    setAiStatus(@json(__('Inserted into the HTML editor. Review, then save.')), 'ok');
                });
            }

            if (aiApplySubject) {
                aiApplySubject.addEventListener('click', function () {
                    var subjectInput = campaignSubjectField();
                    var suggested = aiSubject ? aiSubject.value.trim() : '';
                    if (!subjectInput) {
                        setAiStatus(@json(__('No subject field on this form (templates have none).')), 'error');
                        return;
                    }
                    if (!suggested) {
                        setAiStatus(@json(__('No suggested subject yet.')), 'error');
                        return;
                    }
                    subjectInput.value = suggested;
                    setAiStatus(@json(__('Subject applied.')), 'ok');
                });
            }
        })();
    </script>
@endpush
