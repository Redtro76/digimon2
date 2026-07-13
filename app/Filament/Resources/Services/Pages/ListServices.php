<?php

namespace App\Filament\Resources\Services\Pages;

use App\Filament\Resources\Services\ServiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListServices extends ListRecords
{
    protected static string $resource = ServiceResource::class;

    protected function getHeaderWidgets(): array
    {
        return ServiceResource::getWidgets();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'no-attempt' => Tab::make('No attempt')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->callable()
                    ->whereDoesntHave('callAttempts')),
            'first-attempt' => Tab::make('1st attempt')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->callable()
                    ->whereHas('callAttempts', fn (Builder $query): Builder => $query->where('attempt', 1))
                    ->whereDoesntHave('callAttempts', fn (Builder $query): Builder => $query->where('attempt', 2))),
            'second-attempt' => Tab::make('2nd attempt')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->callable()
                    ->whereHas('callAttempts', fn (Builder $query): Builder => $query->where('attempt', 2))
                    ->whereDoesntHave('callAttempts', fn (Builder $query): Builder => $query->where('attempt', 3))),
            'third-attempt' => Tab::make('3rd attempt')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->callable()
                    ->whereHas('callAttempts', fn (Builder $query): Builder => $query->where('attempt', 3))),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        if (auth()->user()?->hasRole('Mras')) {
            return 'no-attempt';
        }

        return parent::getDefaultActiveTab();
    }
}
