@php
    if (old('tags') !== null) {
        $resolvedSelectedTags = collect(old('tags'))->mapWithKeys(static fn ($id) => [(int) $id => (int) $id]);
    } elseif (($selectedTags ?? null) instanceof \Illuminate\Support\Collection) {
        $resolvedSelectedTags = $selectedTags;
    } elseif (is_array($selectedTags ?? null)) {
        $resolvedSelectedTags = $selectedTags;
    } else {
        $resolvedSelectedTags = [];
    }

    $subscribedChecked = old('subscribed', empty(optional($subscriber ?? null)->unsubscribed_at));
@endphp

<x-sendportal.text-field name="email" :label="__('Email')" type="email" :value="old('email', optional($subscriber ?? null)->email)" />
<x-sendportal.text-field name="first_name" :label="__('First Name')" :value="old('first_name', optional($subscriber ?? null)->first_name)" />
<x-sendportal.text-field name="last_name" :label="__('Last Name')" :value="old('last_name', optional($subscriber ?? null)->last_name)" />
<x-sendportal.select-field name="tags[]" :label="__('Tags')" :options="$tags" :value="$resolvedSelectedTags" multiple />
<x-sendportal.checkbox-field name="subscribed" :label="__('Subscribed')" :checked="$subscribedChecked" />

@push('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.12/dist/css/bootstrap-select.min.css">
@endpush

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.12/dist/js/bootstrap-select.min.js"></script>
@endpush
