<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-neutral-950">
        <div class="relative grid min-h-dvh flex-col items-center justify-center px-6 py-6 sm:px-8 lg:max-w-none lg:grid-cols-[1.08fr_0.92fr] lg:px-0 lg:py-0">
            <div class="relative hidden h-full min-h-dvh flex-col overflow-hidden bg-zinc-950 p-10 text-white lg:flex dark:border-e dark:border-neutral-800">
                <div class="absolute inset-0 bg-[linear-gradient(135deg,#111827_0%,#083344_52%,#18181b_100%)]"></div>
                <div class="absolute inset-x-0 bottom-0 h-44 bg-[linear-gradient(0deg,rgba(20,184,166,0.18),transparent)]"></div>

                <a href="{{ route('home') }}" class="relative z-20 flex items-center gap-3 text-lg font-semibold" wire:navigate>
                    <span class="flex h-11 w-11 items-center justify-center rounded-lg border border-white/15 bg-white/10">
                        <x-app-logo-icon class="h-7 fill-current text-white" />
                    </span>
                    {{ config('app.name', 'Laravel') }}
                </a>

                <div class="relative z-20 flex flex-1 flex-col justify-center gap-8">
                    <div class="max-w-xl space-y-5">
                        <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-sm text-teal-100">
                            <span class="h-2 w-2 rounded-full bg-teal-300"></span>
                            {{ __('Live dealer operations') }}
                        </div>

                        <div class="space-y-3">
                            <h2 class="max-w-lg text-4xl font-semibold leading-tight text-white">
                                {{ __('Forecast calls, assignments, and service outcomes in one command view.') }}
                            </h2>
                            <p class="max-w-xl text-base leading-7 text-zinc-300">
                                {{ __('Keep every dealer team aligned from upload to customer contact, with scoped access for service admins and clear MRAS handoffs.') }}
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
                                <div class="rounded-full border border-emerald-300/30 bg-emerald-300/15 px-3 py-1 text-sm font-medium text-emerald-100">
                                    {{ __('Live') }}
                                </div>
                            </div>

                            <div class="mt-6 space-y-3">
                                <div class="grid grid-cols-[1fr_auto] items-center gap-3 rounded-lg bg-white/10 p-3">
                                    <div>
                                        <p class="text-sm font-medium text-white">{{ __('Toyota North Edsa') }}</p>
                                        <p class="text-xs text-zinc-300">{{ __('Service reminders uploaded') }}</p>
                                    </div>
                                    <span class="text-sm font-semibold text-teal-100">46</span>
                                </div>
                                <div class="grid grid-cols-[1fr_auto] items-center gap-3 rounded-lg bg-white/10 p-3">
                                    <div>
                                        <p class="text-sm font-medium text-white">{{ __('Service Center') }}</p>
                                        <p class="text-xs text-zinc-300">{{ __('Ready for MRAS assignment') }}</p>
                                    </div>
                                    <span class="text-sm font-semibold text-amber-100">32</span>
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
                                    <div class="h-16 w-7 rounded-t bg-teal-300"></div>
                                    <div class="h-10 w-7 rounded-t bg-amber-300"></div>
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
                                        <span class="font-medium text-teal-100">{{ __('Dealer') }}</span>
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
            </div>
            <div class="w-full lg:p-8">
                <div class="mx-auto flex w-full max-w-md flex-col justify-center space-y-6">
                    <a href="{{ route('home') }}" class="z-20 flex flex-col items-center gap-2 font-medium lg:hidden" wire:navigate>
                        <span class="flex h-9 w-9 items-center justify-center rounded-md">
                            <x-app-logo-icon class="size-9 fill-current text-black dark:text-white" />
                        </span>

                        <span class="sr-only">{{ config('app.name', 'Laravel') }}</span>
                    </a>
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
