<style>
    .service-call-panel {
        display: grid;
        gap: 0.875rem;
        width: 100%;
    }

    .service-call-topline {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .service-call-heading {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #111827;
        font-size: 0.875rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .service-call-heading svg {
        width: 1.125rem;
        height: 1.125rem;
        color: #9ca3af;
    }

    .service-call-copy {
        margin: 0.35rem 0 0;
        color: #6b7280;
        font-size: 0.8125rem;
        line-height: 1.25rem;
    }

    .service-call-status {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.55rem;
        border: 1px solid #e5e7eb;
        border-radius: 999px;
        background: #f9fafb;
        color: #4b5563;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1rem;
        white-space: nowrap;
    }

    .service-call-status.processing {
        border-color: #facc15;
        background: #fff7ed;
        color: #92400e;
    }

    .service-call-status.blocked {
        border-color: #fecaca;
        background: #fef2f2;
        color: #991b1b;
    }

    .service-active-call {
        display: grid;
        gap: 0.7rem;
        padding: 0.875rem 1rem;
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        background: #ffffff;
        text-decoration: none;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    .service-active-call:hover,
    .service-active-call:focus-visible {
        border-color: #f59e0b;
        box-shadow: 0 0 0 3px rgb(245 158 11 / 0.14);
        outline: none;
    }

    .service-active-call-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        width: fit-content;
        padding: 0.15rem 0.45rem;
        border: 1px solid #fed7aa;
        border-radius: 0.35rem;
        background: #fff7ed;
        color: #9a3412;
        font-size: 0.75rem;
        line-height: 1rem;
    }

    .service-active-call-dot {
        width: 0.5rem;
        height: 0.5rem;
        border-radius: 999px;
        background: #f97316;
    }

    .service-active-call-name {
        color: #111827;
        font-size: 0.875rem;
        font-weight: 700;
        line-height: 1.25rem;
        text-transform: uppercase;
    }

    .service-active-call-meta {
        display: grid;
        gap: 0.125rem;
        color: #111827;
        font-size: 0.8125rem;
        line-height: 1.15rem;
    }

    .service-active-call-meta-label {
        font-weight: 700;
    }

    .service-call-next {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.75rem 0.875rem;
        border: 1px solid #fde68a;
        border-left: 4px solid #f59e0b;
        border-radius: 0.5rem;
        background: #fffbeb;
        color: #78350f;
        text-decoration: none;
    }

    .service-call-next-label {
        display: block;
        color: #a16207;
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        line-height: 1rem;
        text-transform: uppercase;
    }

    .service-call-next-name {
        display: block;
        margin-top: 0.125rem;
        color: #111827;
        font-size: 0.875rem;
        font-weight: 700;
        line-height: 1.2rem;
    }

    .service-call-next-arrow {
        color: #b45309;
        font-size: 1rem;
        font-weight: 800;
    }

    .service-call-main {
        display: grid;
        grid-template-columns: minmax(12rem, 15rem) minmax(0, 1fr);
        align-items: center;
        gap: 0.875rem;
    }

    .service-call-clock {
        padding: 0.875rem 1rem;
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        background: #ffffff;
    }

    .service-call-clock-label {
        color: #6b7280;
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        line-height: 1rem;
        text-transform: uppercase;
    }

    .service-call-clock-value {
        margin-top: 0.25rem;
        color: #111827;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        font-size: 2rem;
        font-weight: 800;
        line-height: 2.25rem;
    }

    .service-call-controls {
        display: grid;
        gap: 0.5rem;
    }

    .service-call-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        min-height: 2.5rem;
        padding: 0.625rem 1rem;
        border: 0;
        border-radius: 0.5rem;
        color: #ffffff;
        cursor: pointer;
        font-size: 0.875rem;
        font-weight: 700;
        line-height: 1.25rem;
        transition: background-color 150ms ease;
    }

    .service-call-button:hover {
        filter: brightness(0.98);
    }

    .service-call-button:disabled {
        cursor: not-allowed;
        opacity: 0.6;
    }

    .service-call-button.start {
        background: #f59e0b;
        color: #111827;
    }

    .service-call-button.end {
        background: #dc2626;
    }

    .service-call-note {
        color: #6b7280;
        font-size: 0.75rem;
        line-height: 1rem;
        text-align: left;
    }

    .dark .service-call-heading {
        color: #f9fafb;
    }

    .dark .service-call-heading svg {
        color: #9ca3af;
    }

    .dark .service-call-copy,
    .dark .service-call-note {
        color: #9ca3af;
    }

    .dark .service-call-status {
        border-color: #374151;
        background: #111827;
        color: #e5e7eb;
    }

    .dark .service-call-status.processing {
        border-color: #92400e;
        background: #451a03;
        color: #fcd34d;
    }

    .dark .service-call-status.blocked {
        border-color: #7f1d1d;
        background: #450a0a;
        color: #fecaca;
    }

    .dark .service-active-call {
        border-color: #374151;
        background: #111827;
    }

    .dark .service-active-call-badge {
        border-color: #9a3412;
        background: #431407;
        color: #fed7aa;
    }

    .dark .service-active-call-name,
    .dark .service-active-call-meta {
        color: #f9fafb;
    }

    .dark .service-call-next {
        border-color: #92400e;
        border-left-color: #f59e0b;
        background: #1f1a0b;
        color: #fcd34d;
    }

    .dark .service-call-next-label {
        color: #fbbf24;
    }

    .dark .service-call-next-name {
        color: #f9fafb;
    }

    .dark .service-call-next-arrow {
        color: #fbbf24;
    }

    .dark .service-call-clock {
        border-color: #374151;
        background: #111827;
    }

    .dark .service-call-clock-label {
        color: #9ca3af;
    }

    .dark .service-call-clock-value {
        color: #f9fafb;
    }

    @media (max-width: 900px) {
        .service-call-topline,
        .service-call-next,
        .service-call-main {
            align-items: stretch;
            grid-template-columns: 1fr;
        }
    }
</style>

<div
    x-on:service-calling-state-requested.window="dispatchCallingState()"
    x-data="{
        currentServiceCustomerName: @js($currentServiceCustomerName),
        currentServicePlateNumber: @js($currentServicePlateNumber),
        currentServiceUrl: @js($currentServiceUrl),
        serviceUrlTemplate: @js($serviceUrlTemplate),
        serviceRecordKey: @js((string) $serviceRecordKey),
        nextServiceUrl: @js($nextServiceUrl),
        nextServiceLabel: @js($nextServiceLabel),
        activeCallState: @js($activeCallState),
        activeCallCustomerName: @js($currentServiceCustomerName),
        activeCallPlateNumber: @js($currentServicePlateNumber),
        activeCallUrl: @js($currentServiceUrl),
        seconds: 0,
        running: false,
        blocked: false,
        isCurrentServiceCalling: $wire.entangle('isCurrentServiceCalling'),
        canEndCall: $wire.entangle('canFinalizeCurrentCallAttempt'),
        timer: null,
        init() {
            this.applyCallState(this.activeCallState);
        },
        async startCalling() {
            if (this.running || this.blocked) {
                return;
            }

            const state = await $wire.startCurrentCallAttempt();
            this.applyCallState(state);
        },
        startInterval(startedAt) {
            this.stopInterval();
            this.seconds = Math.floor((Date.now() - startedAt) / 1000);

            this.timer = window.setInterval(() => {
                this.seconds = Math.floor((Date.now() - startedAt) / 1000);
            }, 1000);
        },
        stopInterval() {
            if (this.timer) {
                window.clearInterval(this.timer);
            }

            this.timer = null;
        },
        resetTimerState() {
            this.stopInterval();
            this.running = false;
            this.seconds = 0;
        },
        async stopAndContinue() {
            if (! this.canEndCall) {
                return;
            }

            const result = await $wire.finalizeCurrentCallAttempt();

            this.applyCallState(result.activeCallState);

            if (result.nextUrl) {
                window.location.assign(result.nextUrl);

                return;
            }
        },
        getServiceUrl(serviceRecordKey) {
            return this.serviceUrlTemplate.replace('__SERVICE_RECORD_KEY__', encodeURIComponent(serviceRecordKey));
        },
        applyCallState(state) {
            if (! state || (! state.running && ! state.blocked)) {
                this.resetTimerState();
                this.blocked = false;
                this.activeCallCustomerName = this.currentServiceCustomerName;
                this.activeCallPlateNumber = this.currentServicePlateNumber;
                this.activeCallUrl = this.currentServiceUrl;
                this.dispatchCallingState();

                return;
            }

            this.running = Boolean(state.running);
            this.blocked = Boolean(state.blocked);
            this.activeCallCustomerName = state.customerName || this.currentServiceCustomerName;
            this.activeCallPlateNumber = state.plateNumber || this.currentServicePlateNumber;
            this.activeCallUrl = state.serviceUrl || this.getServiceUrl(state.serviceRecordKey || this.serviceRecordKey);

            if (this.running && state.startedAt) {
                this.startInterval(state.startedAt);
            } else {
                this.stopInterval();
                this.seconds = 0;
            }

            this.dispatchCallingState();
        },
        dispatchCallingState() {
            this.isCurrentServiceCalling = this.running && ! this.blocked;

            window.dispatchEvent(new CustomEvent('service-calling-state-changed', {
                detail: {
                    running: this.running && ! this.blocked,
                    serviceRecordKey: this.serviceRecordKey,
                    startedAt: this.running ? Date.now() - (this.seconds * 1000) : null,
                    endedAt: null,
                },
            }));
        },
        formattedTime() {
            const hours = String(Math.floor(this.seconds / 3600)).padStart(2, '0');
            const minutes = String(Math.floor((this.seconds % 3600) / 60)).padStart(2, '0');
            const seconds = String(this.seconds % 60).padStart(2, '0');

            return `${hours}:${minutes}:${seconds}`;
        },
    }"
    class="service-call-panel"
>
    <div class="service-call-topline">
        <div>
            <div class="service-call-heading">
                <x-filament::icon
                    alias="heroicon-o-clock"
                    icon="heroicon-o-clock"
                />

                <span>Calling Timer</span>
            </div>

            <p class="service-call-copy">
                Track the active call before moving to the next queued service.
            </p>
        </div>

        <span
            class="service-call-status"
            x-bind:class="running ? 'processing' : (blocked ? 'blocked' : '')"
            x-text="running ? 'Processing' : (blocked ? 'Locked' : 'Idle')"
        ></span>
    </div>

    <a
        class="service-active-call"
        x-bind:href="activeCallUrl"
        x-bind:title="`Open current calling service: ${activeCallCustomerName || 'N/A'}`"
        x-show="blocked"
    >
        <div class="service-active-call-badge">
            <span class="service-active-call-dot"></span>
            <span>Processing</span>
        </div>

        <div
            class="service-active-call-name"
            x-text="activeCallCustomerName || 'N/A'"
        ></div>

        <div class="service-active-call-meta">
            <span class="service-active-call-meta-label">Plate Number</span>
            <span x-text="activeCallPlateNumber || 'N/A'"></span>
        </div>
    </a>

    <template x-if="nextServiceUrl">
        <a
            :href="nextServiceUrl"
            class="service-call-next"
            x-bind:title="nextServiceLabel"
        >
            <span>
                <span class="service-call-next-label">Next service</span>
                <span
                    class="service-call-next-name"
                    x-text="nextServiceLabel.replace(/^Next: /, '')"
                ></span>
            </span>

            <span class="service-call-next-arrow">-></span>
        </a>
    </template>

    <template x-if="! nextServiceUrl">
        <div class="service-call-next">
            <span>
                <span class="service-call-next-label">Next service</span>
                <span class="service-call-next-name" x-text="nextServiceLabel"></span>
            </span>
        </div>
    </template>

    <div class="service-call-main">
        <div class="service-call-clock">
            <div class="service-call-clock-label">
                Elapsed Time
            </div>

            <div
                class="service-call-clock-value"
                x-text="formattedTime()"
            ></div>
        </div>

        <div class="service-call-controls">
            <button
                type="button"
                class="service-call-button start"
                x-show="! running"
                x-bind:disabled="blocked"
                x-on:click="startCalling"
            >
                Start Calling
            </button>

            <button
                type="button"
                class="service-call-button end"
                x-show="running"
                x-bind:disabled="! canEndCall"
                x-on:click="stopAndContinue"
                x-text="nextServiceUrl ? 'End Call and Next' : 'End Call'"
            ></button>

            <p class="service-call-note">
                <span
                    x-show="! blocked"
                    x-text="running && ! canEndCall ? 'Fill up the pending result before ending the active call.' : (nextServiceUrl ? 'The next record opens automatically when the active call ends.' : 'This is the last service in the queue.')"
                ></span>
                <span x-show="blocked">Finish the active call before starting another service.</span>
            </p>
        </div>
    </div>
</div>
