<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Actions\FilterAction;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    use HasFiltersAction;

    protected static ?string $navigationLabel = 'Your Dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public function mount(): void
    {
        $this->filters ??= [];
        $this->filters['startDate'] ??= now()->startOfMonth()->toDateString();
        $this->filters['endDate'] ??= now()->endOfMonth()->toDateString();
    }

    public function persistsFiltersInSession(): bool
    {
        return false;
    }

    public function getTitle(): string|Htmlable
    {
        return 'Your Dashboard';
    }

    public function getSubheading(): string|Htmlable|null
    {
        $userName = filament()->auth()->user()?->getFilamentName() ?? 'User';

        return "Amazing Morning, {$userName} - here are your dashboard stats.";
    }

    /**
     * @return array<int, FilterAction>
     */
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
            ]),
        ];
    }

    /**
     * @return int|array<string, int>
     */
    public function getColumns(): int|array
    {
        return [
            'md' => 2,
            'xl' => 3,
        ];
    }
}
