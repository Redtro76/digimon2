@php
    $callAttempts = $this->getCallAttempts();
    $isCurrentServiceCalling = $this->isCurrentServiceCalling;
    $showCallAttemptForm = $this->showCallAttemptForm;
    $finalCallAttemptKey = $callAttempts->sortByDesc('attempt')->first()?->getKey();
    $activeCallAttemptKey = $isCurrentServiceCalling ? $finalCallAttemptKey : null;
    $hasNoContactNumber = $this->getRecord()->forecast_status === 'no_contact_number';
@endphp

<style>
    .service-call-attempt-list {
        display: grid;
        gap: 0.875rem;
    }

    .service-call-attempt-card {
        display: grid;
        gap: 1rem;
        padding: 1rem;
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        background: #ffffff;
        box-shadow: 0 1px 2px rgb(0 0 0 / 0.05);
    }

    .service-call-attempt-card-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
    }

    .service-call-attempt-heading {
        display: grid;
        gap: 0.45rem;
        min-width: 0;
    }

    .service-call-attempt-badges {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.4rem;
    }

    .service-call-attempt-pill {
        display: inline-flex;
        align-items: center;
        min-height: 1.5rem;
        padding: 0.2rem 0.55rem;
        border: 1px solid #d1d5db;
        border-radius: 999px;
        background: #f9fafb;
        color: #111827;
        font-size: 0.75rem;
        font-weight: 700;
        line-height: 1rem;
    }

    .service-call-attempt-pill.is-success {
        border-color: #bbf7d0;
        background: #f0fdf4;
        color: #166534;
    }

    .service-call-attempt-pill.is-danger {
        border-color: #fecaca;
        background: #fef2f2;
        color: #991b1b;
    }

    .service-call-attempt-pill.is-final {
        border-color: #fed7aa;
        background: #fff7ed;
        color: #9a3412;
    }

    .service-call-attempt-pill.is-active {
        border-color: #bfdbfe;
        background: #eff6ff;
        color: #1d4ed8;
    }

    .service-call-attempt-subresult {
        color: #374151;
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1.25rem;
    }

    .service-call-attempt-duration {
        display: grid;
        justify-items: end;
        gap: 0.15rem;
        min-width: 6.75rem;
        padding: 0.55rem 0.7rem;
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        background: #f9fafb;
    }

    .service-call-attempt-duration span {
        color: #6b7280;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        line-height: 1rem;
        text-transform: uppercase;
    }

    .service-call-attempt-duration strong {
        color: #111827;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        font-size: 0.95rem;
        font-weight: 800;
        line-height: 1.25rem;
    }

    .service-call-attempt-duration.is-active {
        border-color: #bfdbfe;
        background: #eff6ff;
    }

    .service-call-attempt-duration.is-active strong {
        color: #1d4ed8;
        font-family: inherit;
        font-size: 0.85rem;
    }

    .service-call-attempt-details {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.75rem;
    }

    .service-call-attempt-detail {
        display: grid;
        gap: 0.15rem;
        min-width: 0;
        padding: 0.7rem;
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        background: #f9fafb;
    }

    .service-call-attempt-detail dt {
        color: #6b7280;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        line-height: 1rem;
        text-transform: uppercase;
    }

    .service-call-attempt-detail dd {
        overflow-wrap: anywhere;
        color: #111827;
        font-size: 0.875rem;
        font-weight: 650;
        line-height: 1.25rem;
    }

    .service-call-attempt-remarks {
        display: grid;
        gap: 0.25rem;
        padding: 0.75rem;
        border-left: 3px solid #f59e0b;
        border-radius: 0.5rem;
        background: #fffbeb;
    }

    .service-call-attempt-remarks span {
        color: #92400e;
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.05em;
        line-height: 1rem;
        text-transform: uppercase;
    }

    .service-call-attempt-remarks p {
        color: #451a03;
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1.35rem;
        white-space: pre-line;
    }

    .dark .service-call-attempt-card {
        border-color: #374151;
        background: #111827;
        box-shadow: none;
    }

    .dark .service-call-attempt-pill {
        border-color: #4b5563;
        background: #1f2937;
        color: #f9fafb;
    }

    .dark .service-call-attempt-pill.is-success {
        border-color: #14532d;
        background: #052e16;
        color: #bbf7d0;
    }

    .dark .service-call-attempt-pill.is-danger {
        border-color: #7f1d1d;
        background: #450a0a;
        color: #fecaca;
    }

    .dark .service-call-attempt-pill.is-final {
        border-color: #9a3412;
        background: #431407;
        color: #fed7aa;
    }

    .dark .service-call-attempt-pill.is-active {
        border-color: #1e40af;
        background: #172554;
        color: #bfdbfe;
    }

    .dark .service-call-attempt-subresult {
        color: #d1d5db;
    }

    .dark .service-call-attempt-duration,
    .dark .service-call-attempt-detail {
        border-color: #374151;
        background: #0f172a;
    }

    .dark .service-call-attempt-duration span,
    .dark .service-call-attempt-detail dt {
        color: #9ca3af;
    }

    .dark .service-call-attempt-duration strong,
    .dark .service-call-attempt-detail dd {
        color: #f9fafb;
    }

    .dark .service-call-attempt-duration.is-active {
        border-color: #1e40af;
        background: #172554;
    }

    .dark .service-call-attempt-duration.is-active strong {
        color: #bfdbfe;
    }

    .dark .service-call-attempt-remarks {
        border-left-color: #f59e0b;
        background: #1f1a0b;
    }

    .dark .service-call-attempt-remarks span {
        color: #fbbf24;
    }

    .dark .service-call-attempt-remarks p {
        color: #fef3c7;
    }

    @media (max-width: 640px) {
        .service-call-attempt-card-top,
        .service-call-attempt-details {
            grid-template-columns: 1fr;
        }

        .service-call-attempt-card-top {
            display: grid;
        }

        .service-call-attempt-duration {
            justify-items: start;
        }
    }
</style>

<div
    class="space-y-4"
    x-data
    x-init="$nextTick(() => window.dispatchEvent(new CustomEvent('service-calling-state-requested')))"
    wire:service-calling-state-changed.window="syncCallingState($event.detail.running, $event.detail.serviceRecordKey, $event.detail.startedAt, $event.detail.endedAt)"
>
    @error('callAttempt')
        <div class="rounded-lg border border-danger-200 bg-danger-50 px-3 py-2 text-sm font-medium text-danger-700">
            {{ $message }}
        </div>
    @enderror

    @if ($hasNoContactNumber && $callAttempts->isEmpty() && ! $showCallAttemptForm)
        <div class="rounded-xl border border-warning-200 bg-warning-50 px-6 py-8 text-center shadow-sm dark:border-warning-800 dark:bg-warning-950">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white text-warning-600 shadow-sm dark:bg-warning-900 dark:text-warning-300">
                <x-filament::icon
                    alias="heroicon-o-exclamation-triangle"
                    icon="heroicon-o-exclamation-triangle"
                    class="h-6 w-6"
                />
            </div>

            <div class="mt-4 space-y-2">
                <h3 class="text-base font-semibold text-warning-900 dark:text-warning-100">This customer has no mobile number</h3>
                <p class="mx-auto max-w-sm text-sm text-warning-700 dark:text-warning-200">
                    Call attempts are unavailable until a valid mobile number is added to the customer information.
                </p>
            </div>

            @if ($this->canSkipNoContactNumberService())
                <button
                    type="button"
                    wire:click="skipNoContactNumberService"
                    class="mt-5 inline-flex items-center gap-2 rounded-lg bg-warning-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-warning-600 focus:outline-none focus:ring-2 focus:ring-warning-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900"
                >
                    <x-filament::icon
                        alias="heroicon-o-forward"
                        icon="heroicon-o-forward"
                        class="h-4 w-4"
                    />
                    <span>Skip this customer</span>
                </button>
            @endif
        </div>
    @elseif ($callAttempts->isEmpty() && ! $showCallAttemptForm)
        <div class="rounded-xl border border-gray-200 bg-white px-6 py-8 text-center shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-warning-50 text-warning-500 dark:bg-warning-950">
                <x-filament::icon
                    alias="heroicon-o-phone-arrow-up-right"
                    icon="heroicon-o-phone-arrow-up-right"
                    class="h-6 w-6"
                />
            </div>

            <div class="mt-4 space-y-2">
                <h3 class="text-base font-semibold text-gray-950 dark:text-white">No Called Attempt</h3>
                <p class="mx-auto max-w-sm text-sm text-gray-500 dark:text-gray-400">
                    This record does not have a saved call attempt yet.
                </p>
            </div>
        </div>
    @endif

    @if ($callAttempts->isNotEmpty())
        <div class="service-call-attempt-list">
            @foreach ($callAttempts as $callAttempt)
                @php
                    $resultBadgeClass = match ($callAttempt->call_result) {
                        'successful' => 'is-success',
                        'unsuccessful' => 'is-danger',
                        default => 'is-active',
                    };
                    $isActiveCallAttempt = $callAttempt->getKey() === $activeCallAttemptKey;
                    $startedAt = $callAttempt->start_call_date ?? $callAttempt->started_at;
                    $endedAt = $callAttempt->end_call_date ?? $callAttempt->ended_at;
                @endphp

                <div
                    wire:key="call-attempt-{{ $callAttempt->getKey() }}"
                    class="service-call-attempt-card"
                >
                    <div class="service-call-attempt-card-top">
                        <div class="service-call-attempt-heading">
                            <div class="service-call-attempt-badges">
                                <span class="service-call-attempt-pill">
                                    {{ $callAttempt->attemptLabel() }}
                                </span>

                                <span class="service-call-attempt-pill {{ $resultBadgeClass }}">
                                    {{ $callAttempt->call_result ? \Illuminate\Support\Str::headline($callAttempt->call_result) : 'Pending result' }}
                                </span>

                                @if ($isActiveCallAttempt)
                                    <span class="service-call-attempt-pill is-active">
                                        Processing
                                    </span>
                                @endif

                                @if ($callAttempt->getKey() === $finalCallAttemptKey)
                                    <span class="service-call-attempt-pill is-final">
                                        Final
                                    </span>
                                @endif
                            </div>

                            <div class="service-call-attempt-subresult">
                                {{ $callAttempt->subResultCategory?->name ?? 'N/A' }}
                            </div>
                        </div>

                        <div @class(['service-call-attempt-duration', 'is-active' => $isActiveCallAttempt])>
                            <span>{{ $isActiveCallAttempt ? 'Status' : 'Duration' }}</span>
                            <strong>
                                {{ $isActiveCallAttempt ? 'In progress' : $callAttempt->durationForHumans() }}
                            </strong>
                        </div>
                    </div>

                    <dl class="service-call-attempt-details">
                        <div class="service-call-attempt-detail">
                            <dt>Start Call</dt>
                            <dd>{{ $startedAt?->format('M d, Y h:i A') ?? 'N/A' }}</dd>
                        </div>

                        @if (! $isActiveCallAttempt && $endedAt)
                            <div class="service-call-attempt-detail">
                                <dt>End Call</dt>
                                <dd>{{ $endedAt->format('M d, Y h:i A') }}</dd>
                            </div>
                        @endif

                        <div class="service-call-attempt-detail">
                            <dt>MRAS</dt>
                            <dd>{{ $callAttempt->mrasUser?->getFilamentName() ?? 'N/A' }}</dd>
                        </div>

                        @if ($callAttempt->call_back_or_schedule_date)
                            <div class="service-call-attempt-detail">
                                <dt>Call Back / Schedule</dt>
                                <dd>{{ $callAttempt->call_back_or_schedule_date->format('M d, Y') }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if (filled($callAttempt->remarks))
                        <div class="service-call-attempt-remarks">
                            <span>Remarks</span>
                            <p>{{ $callAttempt->remarks }}</p>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
