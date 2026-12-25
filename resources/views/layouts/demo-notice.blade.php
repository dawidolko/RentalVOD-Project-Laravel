{{-- The public demo says what it is under the header of every page, and why a refused action did nothing. --}}
@if (config('demo.enabled'))
    <p class="rv-demo-notice">{{ __('demo_notice') }}</p>
    @if (session('demo_refused'))
        <div class="rv-page">
            <div class="alert alert-info" role="alert">{{ __('demo_refused') }}</div>
        </div>
    @endif
@endif
