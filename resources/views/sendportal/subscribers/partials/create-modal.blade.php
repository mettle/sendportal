<div class="modal fade" id="create-subscriber-modal" tabindex="-1" role="dialog"
     aria-labelledby="create-subscriber-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <form action="{{ route('sendportal.subscribers.store') }}" method="POST" class="form-horizontal">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title" id="create-subscriber-modal-title">{{ __('Create Subscriber') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    @include('sendportal::subscribers.partials.form', [
                        'subscriber' => null,
                        'tags' => $tags,
                        'selectedTags' => [],
                    ])
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
