<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Dashboard\Actions\FilterAction;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

class ViewUser extends ViewRecord
{
    use HasFiltersAction;

    protected static string $resource = UserResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->filters ??= [];
        $this->filters['startDate'] ??= now()->startOfMonth()->toDateString();
        $this->filters['endDate'] ??= now()->endOfMonth()->toDateString();
    }

    public function persistsFiltersInSession(): bool
    {
        return false;
    }

    protected function getHeaderActions(): array
    {
        return [
            FilterAction::make()
                ->label('Filter')
                ->icon(Heroicon::Funnel)
                ->color('gray')
                ->modalHeading('Filter')
                ->modalSubmitActionLabel('Apply')
                ->schema([
                    DatePicker::make('startDate')
                        ->label('Date From')
                        ->displayFormat('M j, Y')
                        ->native(false)
                        ->closeOnDateSelection()
                        ->default(now()->startOfMonth()),
                    DatePicker::make('endDate')
                        ->label('Date To')
                        ->displayFormat('M j, Y')
                        ->native(false)
                        ->closeOnDateSelection()
                        ->default(now()->endOfMonth()),
                ])
                ->visible(fn (): bool => $this->getRecord()->hasRole('Mras')),
            EditAction::make()
                ->label('Edit Account')
                ->icon('heroicon-o-pencil-square')
                ->color('warning'),
        ];
    }

    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }
}
