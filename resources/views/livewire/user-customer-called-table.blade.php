<div>
    <div class="flex flex-col gap-3 border-b border-gray-200 px-4 py-3 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-end">
        <label class="relative block w-full sm:max-w-xs">
            <span class="sr-only">Search</span>
            <x-filament::icon icon="heroicon-o-magnifying-glass" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-400" />
            <input
                type="text"
                placeholder="Search"
                readonly
                class="h-10 w-full rounded-lg border border-gray-300 bg-white pr-3 pl-9 text-sm text-gray-500 shadow-sm outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400"
            />
        </label>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[42rem] divide-y divide-gray-200 text-sm dark:divide-gray-700">
            <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-600 dark:bg-white/5 dark:text-gray-300">
                <tr>
                    <th class="px-4 py-3">Attempt</th>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Plate</th>
                    <th class="px-4 py-3">Status Called</th>
                    <th class="px-4 py-3">Called Result</th>
                    <th class="px-4 py-3">Call Back or Schedule</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($attempts as $attempt)
                    <tr>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-200">{{ $attempt->attempt }}</td>
                        <td class="px-4 py-3 font-medium text-gray-950 dark:text-white">{{ $attempt->service?->customer_full_name ?? 'N/A' }}</td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-200">{{ $attempt->service?->vehicle_plate_number ?? 'N/A' }}</td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-200">{{ $attempt->call_result ? \Illuminate\Support\Str::headline($attempt->call_result) : 'N/A' }}</td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-200">{{ $attempt->subResultCategory?->name ?? 'N/A' }}</td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-200">{{ $attempt->call_back_or_schedule_date?->toFormattedDateString() ?? 'N/A' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-14">
                            <div class="grid justify-items-center gap-3 text-center">
                                <div class="flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-white/5 dark:text-gray-500">
                                    <x-filament::icon icon="heroicon-o-x-mark" class="size-6" />
                                </div>
                                <p class="font-semibold text-gray-950 dark:text-white">No services</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex justify-center border-t border-gray-200 px-4 py-3 dark:border-gray-700">
        <div class="inline-flex items-center gap-3 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-500 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400">
            <span>Per page</span>
            <strong class="font-medium text-gray-700 dark:text-gray-200">5</strong>
        </div>
    </div>
</div>
