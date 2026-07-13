<div>
    @if ($activityGroups->isEmpty())
        <div class="grid justify-items-center gap-3 px-4 py-12 text-center">
            <div class="flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-white/5 dark:text-gray-500">
                <x-filament::icon icon="heroicon-o-bell-slash" class="size-6" />
            </div>
            <div class="grid gap-1">
                <p class="font-medium text-gray-950 dark:text-white">No activity yet</p>
                <p class="text-sm text-gray-500 dark:text-gray-400">New account and vehicle activity will appear here.</p>
            </div>
        </div>
    @else
        <div class="activity-feed-scrollbar grid max-h-96 gap-7 overflow-y-auto pr-2">
            @foreach ($activityGroups as $date => $group)
                <section wire:key="activity-group-{{ $date }}" class="grid gap-4" aria-labelledby="activity-date-{{ $date }}">
                    <h3 id="activity-date-{{ $date }}" class="text-center text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ $group['label'] }}
                    </h3>

                    <ol class="relative grid gap-1 before:absolute before:top-5 before:bottom-5 before:left-5 before:w-px before:bg-gray-200 dark:before:bg-gray-700">
                        @foreach ($group['activities'] as $activity)
                            @php
                                $type = \App\Enums\LogActivities::tryFrom($activity->event ?? '');
                                $isAuthenticationEvent = in_array($type, [
                                    \App\Enums\LogActivities::Login,
                                    \App\Enums\LogActivities::Logout,
                                    \App\Enums\LogActivities::Idle,
                                ], true);
                                $plateNumber = $activity->getProperty('vehicle_plate_number') ?? $activity->subject?->service?->vehicle_plate_number ?? 'N/A';
                                $attemptNumber = (int) ($activity->getProperty('attempt') ?? $activity->subject?->attempt ?? 0);
                                $attemptLabel = match ($attemptNumber) {
                                    1 => '1st attempt',
                                    2 => '2nd attempt',
                                    3 => '3rd attempt',
                                    default => $attemptNumber > 0 ? "{$attemptNumber}th attempt" : null,
                                };
                                $duration = $activity->getProperty('duration');
                                $idleDuration = $activity->getProperty('idle_duration');

                                if ($duration === null && $type === \App\Enums\LogActivities::ServiceCallCompleted && $activity->subject instanceof \App\Models\ServiceCallAttempt) {
                                    $seconds = $activity->subject->durationInSeconds();
                                    $hours = intdiv($seconds, 3600);
                                    $minutes = intdiv($seconds % 3600, 60);
                                    $duration = $hours > 0
                                        ? sprintf('%dh %dm', $hours, $minutes)
                                        : ($minutes > 0 ? sprintf('%dm', $minutes) : sprintf('%ds', $seconds));
                                }
                            @endphp

                            <li wire:key="activity-{{ $activity->getKey() }}" class="relative flex gap-4 rounded-xl px-1 py-3 transition hover:bg-gray-50 dark:hover:bg-white/5">
                                @if ($isAuthenticationEvent)
                                    <div class="relative z-10 flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-600 text-sm font-semibold text-white ring-4 ring-white dark:bg-primary-500 dark:ring-gray-900">
                                        {{ $activity->causer?->initials() ?? '?' }}
                                        <span class="absolute -right-1 -bottom-1 flex size-5 items-center justify-center rounded-full bg-white text-gray-500 ring-1 ring-gray-200 dark:bg-gray-900 dark:text-gray-400 dark:ring-white/10">
                                            <x-filament::icon :icon="$type?->icon() ?? 'heroicon-o-clock'" class="size-3.5" />
                                        </span>
                                    </div>
                                @else
                                    <div class="relative z-10 flex size-10 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-500 ring-4 ring-white dark:bg-gray-700 dark:text-gray-200 dark:ring-gray-900">
                                        <x-filament::icon :icon="$type?->icon() ?? 'heroicon-o-bell'" class="size-5" />
                                    </div>
                                @endif

                                <div class="min-w-0 flex-1 pt-0.5">
                                    @if ($isAuthenticationEvent)
                                        <p class="font-medium text-gray-950 dark:text-white">{{ $activity->causer?->name ?? 'System' }}</p>
                                        <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $type?->description() }} {{ $activity->created_at->diffForHumans() }}
                                        </p>
                                        @if ($type === \App\Enums\LogActivities::Idle && $idleDuration)
                                            <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">
                                                {{ $activity->causer?->name ?? 'User' }} has been idle for
                                                <strong class="font-semibold text-gray-950 dark:text-white">{{ $idleDuration }}</strong>, indicating a period of inactivity since their last action.
                                            </p>
                                        @elseif ($activity->description !== $type?->description())
                                            <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">
                                                {{ $activity->description }}
                                            </p>
                                        @endif
                                    @elseif ($type === \App\Enums\LogActivities::ServiceCallStarted)
                                        <p class="py-1.5 text-sm text-gray-500 dark:text-gray-300">
                                            Started calling Customer Service to Plate No.#<span class="font-semibold text-primary-600 dark:text-primary-400">{{ $plateNumber }}</span>
                                            @if ($attemptLabel)
                                                <span class="mx-1 inline-flex rounded-md bg-gray-100 px-1.5 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-gray-200 ring-inset dark:bg-gray-700 dark:text-gray-100 dark:ring-gray-600">{{ $attemptLabel }}</span>
                                            @endif
                                            <time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->diffForHumans() }}</time>
                                        </p>
                                    @elseif ($type === \App\Enums\LogActivities::ServiceCallCompleted)
                                        <p class="py-1.5 text-sm text-gray-500 dark:text-gray-300">
                                            Ended the call with Customer Service regarding Plate No.#<span class="font-semibold text-primary-600 dark:text-primary-400">{{ $plateNumber }}</span>
                                            @if ($duration)
                                                <span class="whitespace-nowrap">(⏱:{{ $duration }})</span>
                                            @endif
                                            @if ($attemptLabel)
                                                <span class="mx-1 inline-flex rounded-md bg-gray-100 px-1.5 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-gray-200 ring-inset dark:bg-gray-700 dark:text-gray-100 dark:ring-gray-600">{{ $attemptLabel }}</span>
                                            @endif
                                            <time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->diffForHumans() }}</time>
                                        </p>
                                    @else
                                        <p class="font-medium text-gray-950 dark:text-white">{{ $activity->description }}</p>
                                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $activity->causer?->name ?? 'System' }} · {{ $activity->created_at->diffForHumans() }}
                                        </p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endforeach
        </div>

        @if ($hasMoreActivities)
            <div class="mt-4 border-t border-gray-200 pt-4 text-center dark:border-white/10">
                <x-filament::button wire:click="loadMore" color="gray" icon="heroicon-m-arrow-down" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="loadMore">Load more activity</span>
                    <span wire:loading wire:target="loadMore">Loading&hellip;</span>
                </x-filament::button>
            </div>
        @endif
    @endif
</div>
