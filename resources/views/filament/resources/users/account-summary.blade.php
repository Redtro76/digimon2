@php
    /** @var \App\Models\User $record */
    $roles = $record->roles->pluck('name');
@endphp

<div class="grid gap-8 px-1 py-2">
    <div class="flex justify-center">
        <div class="flex size-28 items-center justify-center rounded-full bg-sky-600 text-4xl font-semibold text-white shadow-sm ring-4 ring-white dark:ring-gray-900">
            {{ $record->initials() }}
        </div>
    </div>

    <dl class="grid grid-cols-1 gap-6 md:grid-cols-3">
        <div class="grid gap-1">
            <dt class="text-sm font-medium text-gray-950 dark:text-white">Name</dt>
            <dd class="text-sm font-semibold text-primary-600 dark:text-primary-400">{{ $record->name }}</dd>
        </div>

        <div class="grid gap-1">
            <dt class="text-sm font-medium text-gray-950 dark:text-white">Email</dt>
            <dd class="break-words text-sm font-semibold text-primary-600 dark:text-primary-400">{{ $record->email }}</dd>
        </div>

        <div class="grid gap-1">
            <dt class="text-sm font-medium text-gray-950 dark:text-white">Dealer</dt>
            <dd>
                <span class="inline-flex rounded-md bg-warning-50 px-2 py-1 text-xs font-medium text-warning-700 ring-1 ring-warning-600/20 ring-inset dark:bg-warning-400/10 dark:text-warning-300 dark:ring-warning-400/20">
                    {{ $record->dealer?->acronym ?? 'N/A' }}
                </span>
            </dd>
        </div>

        <div class="grid gap-1 md:col-span-3">
            <dt class="text-sm font-medium text-gray-950 dark:text-white">Role</dt>
            <dd class="flex flex-wrap gap-2">
                @forelse ($roles as $role)
                    <span class="inline-flex rounded-md bg-warning-50 px-2 py-1 text-xs font-medium text-warning-700 ring-1 ring-warning-600/20 ring-inset dark:bg-warning-400/10 dark:text-warning-300 dark:ring-warning-400/20">
                        {{ $role }}
                    </span>
                @empty
                    <span class="text-sm text-gray-500 dark:text-gray-400">No roles assigned</span>
                @endforelse
            </dd>
        </div>
    </dl>
</div>
