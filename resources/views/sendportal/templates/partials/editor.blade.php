@include('sendportal::partials.unlayer-editor', [
    'content' => old('content', $template->content ?? null),
    'design' => old('unlayer_design', $template->unlayer_design ?? null),
])
