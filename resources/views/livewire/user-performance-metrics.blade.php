<div class="grid grid-cols-1 gap-x-8 gap-y-6 sm:grid-cols-2 lg:grid-cols-3">
    <div class="grid gap-2">
        <p class="text-sm font-medium text-gray-950 dark:text-white">Called Customer</p>
        <p class="flex items-center gap-1.5 text-sm font-semibold text-warning-600 dark:text-warning-500">
            <x-filament::icon icon="heroicon-o-user" class="size-4" />
            {{ $calledCustomerCount }} Customer
        </p>
    </div>

    <div class="grid gap-2">
        <p class="text-sm font-medium text-gray-950 dark:text-white">Calling Average</p>
        <p class="flex items-center gap-1.5 text-sm font-semibold text-warning-600 dark:text-warning-500">
            <x-filament::icon icon="heroicon-o-user" class="size-4" />
            {{ $callingAverage }}
        </p>
    </div>

    <div class="grid gap-2">
        <p class="text-sm font-medium text-gray-950 dark:text-white">Overall Called</p>
        <p class="flex items-center gap-1.5 text-sm font-semibold text-warning-600 dark:text-warning-500">
            <x-filament::icon icon="heroicon-o-user" class="size-4" />
            {{ $overallCalled }}
        </p>
    </div>

    <div class="grid gap-2 sm:col-span-2">
        <p class="text-sm font-medium text-gray-950 dark:text-white">Overall Remaining Customer</p>
        <p class="flex items-center gap-1.5 text-sm font-semibold text-warning-600 dark:text-warning-500">
            <x-filament::icon icon="heroicon-o-user" class="size-4" />
            {{ $remainingCustomerCount }} Customer
        </p>
    </div>
</div>
