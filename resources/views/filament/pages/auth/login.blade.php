<div class="min-h-screen bg-zinc-950 text-zinc-950">
    <div class="grid min-h-screen lg:grid-cols-[1.08fr_0.92fr]">
        <section class="relative hidden overflow-hidden px-14 py-12 text-white lg:flex lg:flex-col">
            <div class="absolute inset-0 bg-[linear-gradient(135deg,#111827_0%,#083344_50%,#18181b_100%)]"></div>
            <div class="absolute inset-x-0 bottom-0 h-52 bg-[linear-gradient(0deg,rgba(245,158,11,0.22),transparent)]"></div>

            <div class="relative z-10 flex flex-col items-start gap-5">
                <div class="flex items-center gap-4">
                    <img src="{{ asset('storage/Logo/logos.png') }}" alt="{{ config('app.name', 'DIGIMON') }}" class="h-16 w-auto object-contain drop-shadow-[0_10px_24px_rgba(0,0,0,0.35)]">
                    <div class="space-y-1">
                        <p class="text-sm font-semibold uppercase tracking-wide text-amber-200">{{ __('DIGIMON 2.0') }}</p>
                        <p class="text-sm text-zinc-300">{{ __('Dealer service operations') }}</p>
                    </div>
                </div>

                <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-4 py-2 text-sm text-amber-100">
                    <span class="h-2 w-2 rounded-full bg-amber-300"></span>
                    {{ __('Live dealer workspace') }}
                </div>
            </div>

            <div class="relative z-10 flex flex-1 flex-col justify-center gap-8">
                <div class="max-w-xl space-y-5">
                    <div class="space-y-3">
                        <h1 class="text-4xl font-semibold leading-tight text-white">
                            {{ __('Forecast calls, MRAS assignments, and service outcomes in one cockpit.') }}
                        </h1>
                        <p class="max-w-lg text-base leading-7 text-zinc-300">
                            {{ __('Track uploaded service forecasts, keep dealer admins scoped to their branch, and move every customer follow-up through a clear workflow.') }}
                        </p>
                    </div>
                </div>

                <div class="grid max-w-2xl grid-cols-[1fr_0.8fr] gap-4">
                    <section class="rounded-xl border border-white/12 bg-white/10 p-5 shadow-2xl shadow-black/25 backdrop-blur">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm font-medium text-zinc-300">{{ __('Today\'s forecast queue') }}</p>
                                <p class="mt-1 text-3xl font-semibold text-white">128</p>
                            </div>
                            <span class="rounded-full border border-amber-300/30 bg-amber-300/15 px-3 py-1 text-sm font-medium text-amber-100">
                                {{ __('Active') }}
                            </span>
                        </div>

                        <div class="mt-6 space-y-3">
                            <div class="grid grid-cols-[1fr_auto] items-center gap-3 rounded-lg bg-white/10 p-3">
                                <div>
                                    <p class="text-sm font-medium text-white">{{ __('Toyota North Edsa') }}</p>
                                    <p class="text-xs text-zinc-300">{{ __('Service reminders uploaded') }}</p>
                                </div>
                                <span class="text-sm font-semibold text-amber-100">46</span>
                            </div>
                            <div class="grid grid-cols-[1fr_auto] items-center gap-3 rounded-lg bg-white/10 p-3">
                                <div>
                                    <p class="text-sm font-medium text-white">{{ __('Service Center') }}</p>
                                    <p class="text-xs text-zinc-300">{{ __('Ready for MRAS assignment') }}</p>
                                </div>
                                <span class="text-sm font-semibold text-teal-100">32</span>
                            </div>
                            <div class="grid grid-cols-[1fr_auto] items-center gap-3 rounded-lg bg-white/10 p-3">
                                <div>
                                    <p class="text-sm font-medium text-white">{{ __('Follow-ups') }}</p>
                                    <p class="text-xs text-zinc-300">{{ __('Call attempts in progress') }}</p>
                                </div>
                                <span class="text-sm font-semibold text-sky-100">50</span>
                            </div>
                        </div>
                    </section>

                    <div class="flex flex-col gap-4">
                        <section class="rounded-xl border border-white/12 bg-white/10 p-5 backdrop-blur">
                            <p class="text-sm font-medium text-zinc-300">{{ __('Booked services') }}</p>
                            <div class="mt-4 flex items-end gap-2">
                                <div class="h-16 w-7 rounded-t bg-amber-300"></div>
                                <div class="h-10 w-7 rounded-t bg-teal-300"></div>
                                <div class="h-20 w-7 rounded-t bg-sky-300"></div>
                                <div class="h-12 w-7 rounded-t bg-white/70"></div>
                            </div>
                            <p class="mt-4 text-2xl font-semibold text-white">74%</p>
                        </section>

                        <section class="rounded-xl border border-white/12 bg-white/10 p-5 backdrop-blur">
                            <p class="text-sm font-medium text-zinc-300">{{ __('Access scope') }}</p>
                            <div class="mt-4 space-y-2 text-sm">
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-zinc-300">{{ __('Service Admin') }}</span>
                                    <span class="font-medium text-amber-100">{{ __('Dealer') }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-zinc-300">{{ __('MRAS') }}</span>
                                    <span class="font-medium text-sky-100">{{ __('Assigned') }}</span>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </section>

        <main class="flex min-h-screen items-center justify-center bg-zinc-50 px-6 py-10 dark:bg-zinc-950 sm:px-8">
            <div class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-8 shadow-2xl shadow-zinc-950/10 dark:border-zinc-800 dark:bg-zinc-900">
                @if ($this->usingRememberedLoginProfile())
                    @php($rememberedLoginUser = $this->rememberedLoginUser())
                    @php($lastSignedInAt = $rememberedLoginUser->lastSignedInAt())

                    <div class="mb-8 flex flex-col items-center gap-5 text-center">
                        <div class="flex size-36 items-center justify-center rounded-full border-4 border-white bg-amber-100 text-4xl font-bold text-amber-700 shadow-2xl shadow-amber-200/60 ring-1 ring-amber-200 dark:border-zinc-900 dark:bg-amber-400/10 dark:text-amber-200 dark:shadow-black/30 dark:ring-amber-400/20">
                            {{ $rememberedLoginUser->initials() }}
                        </div>

                        <div class="space-y-2">
                            <p class="text-sm font-bold uppercase tracking-wide text-amber-600 dark:text-amber-300">{{ __('Welcome back') }}</p>
                            <h2 class="text-3xl font-semibold text-zinc-950 dark:text-white">{{ $rememberedLoginUser->name }}</h2>
                            <p class="text-base text-zinc-600 dark:text-zinc-400">
                                @if ($lastSignedInAt)
                                    {{ __('Last signed in :time', ['time' => $lastSignedInAt->diffForHumans()]) }}
                                @else
                                    {{ __('Ready to continue your session') }}
                                @endif
                            </p>
                        </div>

                        <a
                            href="{{ filament()->getLoginUrl(['another_profile' => 1]) }}"
                            class="flex min-h-11 w-full items-center justify-center rounded-lg border border-zinc-300 px-4 text-sm font-semibold text-zinc-950 transition hover:bg-zinc-50 dark:border-zinc-700 dark:text-white dark:hover:bg-zinc-800"
                        >
                            {{ __('Use another profile') }}
                        </a>
                    </div>
                @else
                    <div class="mb-8 flex flex-col items-center text-center">
                        <img src="{{ asset('storage/Logo/logos.png') }}" alt="{{ config('app.name', 'DIGIMON') }}" class="h-28 w-auto object-contain drop-shadow-[0_10px_24px_rgba(0,0,0,0.18)] dark:drop-shadow-[0_10px_24px_rgba(0,0,0,0.45)]">

                        <div class="mt-4 inline-flex items-center gap-2 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                            {{ __('Dealer service workspace') }}
                        </div>

                        <h2 class="mt-5 text-3xl font-semibold text-zinc-950 dark:text-white">{{ __('Welcome back') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                            {{ __('Sign in to manage forecast calls, assignments, and customer service outcomes.') }}
                        </p>
                    </div>
                @endif

                {{ $this->content }}

                @if (filament()->hasRegistration())
                    <p class="mt-6 text-center text-sm text-zinc-600 dark:text-zinc-400">
                        {{ __('Need an account?') }}
                        <a href="{{ filament()->getRegistrationUrl() }}" class="font-semibold text-amber-600 hover:text-amber-500 dark:text-amber-300 dark:hover:text-amber-200">
                            {{ __('Sign up') }}
                        </a>
                    </p>
                @endif
            </div>
        </main>
    </div>

    <x-filament-actions::modals />
</div>
