@if(! empty($bounceOverview))
    <div class="card mb-4" data-testid="campaign-bounce-overview">
        <div class="card-header card-header-accent">
            <div class="card-header-inner">
                {{ __('Bounces and complaints') }}
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 col-sm-6 mb-md-0 mb-3">
                    <a href="{{ route('sendportal.campaigns.reports.bounces', $campaign->id) }}"
                       class="text-decoration-none text-reset">
                        <div class="widget flex-row align-items-center align-items-stretch">
                            <div class="col-8 py-4 rounded-right">
                                <div class="h2 m-0">{{ $bounceOverview['hard_bounces'] }}</div>
                                <div class="text-uppercase">{{ __('Hard bounces') }}</div>
                                <div class="text-muted">{{ number_format($bounceOverview['hard_bounce_rate'] * 100, 1) }}% {{ __('Hard bounce rate') }}</div>
                            </div>
                            <div class="col-4 d-flex align-items-center justify-content-center rounded-left">
                                <em class="fas fa-ban fa-2x color-gray-400"></em>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-4 col-sm-6 mb-md-0 mb-3">
                    <a href="{{ route('sendportal.campaigns.reports.bounces', $campaign->id) }}"
                       class="text-decoration-none text-reset">
                        <div class="widget flex-row align-items-center align-items-stretch">
                            <div class="col-8 py-4 rounded-right">
                                <div class="h2 m-0">{{ $bounceOverview['soft_bounces'] }}</div>
                                <div class="text-uppercase">{{ __('Soft bounces') }}</div>
                                <div class="text-muted">{{ number_format($bounceOverview['soft_bounce_rate'] * 100, 1) }}% {{ __('Soft bounce rate') }}</div>
                            </div>
                            <div class="col-4 d-flex align-items-center justify-content-center rounded-left">
                                <em class="fas fa-exclamation-triangle fa-2x color-gray-400"></em>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-4 col-sm-6 mb-md-0 mb-3">
                    <a href="{{ route('sendportal.campaigns.reports.recipients', $campaign->id) }}"
                       class="text-decoration-none text-reset">
                        <div class="widget flex-row align-items-center align-items-stretch">
                            <div class="col-8 py-4 rounded-right">
                                <div class="h2 m-0">{{ $bounceOverview['complaints'] }}</div>
                                <div class="text-uppercase">{{ __('Spam complaints') }}</div>
                                <div class="text-muted">{{ number_format($bounceOverview['complaint_rate'] * 100, 1) }}% {{ __('Spam complaint rate') }}</div>
                            </div>
                            <div class="col-4 d-flex align-items-center justify-content-center rounded-left">
                                <em class="fas fa-flag fa-2x color-gray-400"></em>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endif
