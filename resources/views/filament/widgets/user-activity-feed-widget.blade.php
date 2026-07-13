<x-filament-widgets::widget>
    <x-filament::section
        heading="Log Activity"
        description="View all your activities, changes, and system events for audit and compliance tracking."
        icon="heroicon-o-arrow-path"
        icon-color="primary"
    >
        <livewire:feeds :user-id="$userId" :key="'activity-feed-'.$userId" />
    </x-filament::section>
</x-filament-widgets::widget>
