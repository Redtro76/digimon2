<x-layouts::auth.split :title="__('Log in')">
    <div class="flex flex-col gap-7">
        @if ($rememberedLoginUser)
            @php($lastSignedInAt = $rememberedLoginUser->lastSignedInAt())

            <div class="flex flex-col items-center gap-5 text-center">
                <div class="flex size-36 items-center justify-center rounded-full border-4 border-white bg-amber-100 text-4xl font-bold text-amber-700 shadow-2xl shadow-amber-200/60 ring-1 ring-amber-200 dark:border-zinc-900 dark:bg-amber-400/10 dark:text-amber-200 dark:shadow-black/30 dark:ring-amber-400/20">
                    {{ $rememberedLoginUser->initials() }}
                </div>

                <div class="space-y-2">
                    <p class="text-sm font-bold uppercase tracking-wide text-amber-600 dark:text-amber-300">{{ __('Welcome back') }}</p>
                    <flux:heading size="xl" level="1">{{ $rememberedLoginUser->name }}</flux:heading>
                    <flux:subheading class="text-base">
                        @if ($lastSignedInAt)
                            {{ __('Last signed in :time', ['time' => $lastSignedInAt->diffForHumans()]) }}
                        @else
                            {{ __('Ready to continue your session') }}
                        @endif
                    </flux:subheading>
                </div>

                <flux:button
                    :href="route('login', ['another_profile' => 1])"
                    variant="outline"
                    class="w-full"
                >
                    {{ __('Use another profile') }}
                </flux:button>
            </div>

            <x-auth-session-status class="text-center" :status="session('status')" />

            <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
                @csrf

                <input type="hidden" name="login" value="{{ old('login', $rememberedLoginUser->email) }}">

                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autofocus
                    autocomplete="current-password"
                    :placeholder="__('Enter your password')"
                    viewable
                />

                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                        {{ __('Continue') }}
                    </flux:button>
                </div>
            </form>
        @else
            <div class="space-y-4">
                <div class="inline-flex w-fit items-center gap-2 rounded-full border border-zinc-200 bg-white px-3 py-1 text-xs font-medium text-zinc-600 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    {{ __('Dealer service workspace') }}
                </div>

                <div class="space-y-2">
                    <flux:heading size="xl" level="1">{{ __('Welcome back') }}</flux:heading>
                    <flux:subheading class="text-base">
                        {{ __('Sign in to manage forecast calls, MRAS assignments, and dealer-scoped service work.') }}
                    </flux:subheading>
                </div>
            </div>

            <x-auth-session-status class="text-center" :status="session('status')" />

            <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5">
                @csrf

                <flux:input
                    name="login"
                    :label="__('Username or email address')"
                    :value="old('login')"
                    type="text"
                    required
                    autofocus
                    autocomplete="username"
                    :placeholder="__('Username or email address')"
                />

                <div class="relative pt-1">
                    <flux:input
                        name="password"
                        :label="__('Password')"
                        type="password"
                        required
                        autocomplete="current-password"
                        :placeholder="__('Password')"
                        viewable
                    />

                    @if (Route::has('password.request'))
                        <flux:link class="absolute top-1 text-sm end-0" :href="route('password.request')" wire:navigate>
                            {{ __('Forgot your password?') }}
                        </flux:link>
                    @endif
                </div>

                <div class="flex items-center justify-between gap-4">
                    <flux:checkbox name="remember" :label="__('Remember me')" :checked="old('remember')" />

                    <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">
                        {{ __('Protected access') }}
                    </span>
                </div>

                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                        {{ __('Enter dashboard') }}
                    </flux:button>
                </div>
            </form>

            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 dark:border-zinc-800 dark:bg-zinc-900/70">
                    <div class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Calls') }}</div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('tracked') }}</div>
                </div>
                <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 dark:border-zinc-800 dark:bg-zinc-900/70">
                    <div class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('MRAS') }}</div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('assigned') }}</div>
                </div>
                <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 dark:border-zinc-800 dark:bg-zinc-900/70">
                    <div class="text-sm font-semibold text-zinc-950 dark:text-white">{{ __('Dealers') }}</div>
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('scoped') }}</div>
                </div>
            </div>

            <div class="space-x-1 text-center text-sm text-zinc-600 rtl:space-x-reverse dark:text-zinc-400">
                <span>{{ __('Don\'t have an account?') }}</span>
                <flux:link :href="route('register')" wire:navigate>{{ __('Sign up') }}</flux:link>
            </div>
        @endif
    </div>
</x-layouts::auth.split>
