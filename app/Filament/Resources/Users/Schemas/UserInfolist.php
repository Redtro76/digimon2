<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Livewire\Feeds;
use App\Livewire\MrasCallsPerDayChart;
use App\Livewire\UserCustomerCalledTable;
use App\Livewire\UserForecastCallsBookingPerformanceChart;
use App\Livewire\UserMrasPerformanceMetricsChart;
use App\Livewire\UserPerformanceMetrics;
use App\Models\User;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns([
                'default' => 1,
                'xl' => 5,
            ])
            ->components([
                Grid::make(1)
                    ->columnSpan([
                        'xl' => 3,
                    ])
                    ->schema([
                        Section::make('Account Information')
                            ->description('Essential user profile data and account settings.')
                            ->icon(Heroicon::OutlinedUserCircle)
                            ->iconColor('primary')
                            ->schema([
                                View::make('filament.resources.users.account-summary')
                                    ->viewData(fn (User $record): array => ['record' => $record]),
                            ]),
                        Livewire::make(
                            MrasCallsPerDayChart::class,
                            fn (User $record): array => ['userId' => $record->getKey()],
                        )
                            ->visible(fn (User $record): bool => $record->hasRole('Mras')),
                        Section::make('Customer Called')
                            ->schema([
                                Livewire::make(
                                    UserCustomerCalledTable::class,
                                    fn (User $record): array => ['userId' => $record->getKey()],
                                ),
                            ])
                            ->visible(fn (User $record): bool => $record->hasRole('Mras')),
                    ]),
                Grid::make(1)
                    ->columnSpan([
                        'xl' => 2,
                    ])
                    ->schema([
                        Section::make('Performance Metrics')
                            ->description('User performance metrics')
                            ->icon(Heroicon::OutlinedArrowTrendingUp)
                            ->iconColor('warning')
                            ->collapsible()
                            ->schema([
                                Livewire::make(
                                    UserPerformanceMetrics::class,
                                    fn (User $record): array => ['userId' => $record->getKey()],
                                ),
                            ]),
                        Section::make('Log Activity')
                            ->description('View all user activities, changes, and system events for audit and compliance tracking.')
                            ->icon(Heroicon::OutlinedArrowPath)
                            ->iconColor('primary')
                            ->schema([
                                Livewire::make(
                                    Feeds::class,
                                    fn (User $record): array => ['userId' => $record->getKey()],
                                ),
                            ]),
                        Livewire::make(
                            UserMrasPerformanceMetricsChart::class,
                            fn (User $record): array => ['userId' => $record->getKey()],
                        )
                            ->key('mras-performance-metrics-chart')
                            ->visible(fn (User $record): bool => $record->hasRole('Mras')),
                    ]),
                Livewire::make(
                    UserForecastCallsBookingPerformanceChart::class,
                    fn (User $record): array => ['userId' => $record->getKey()],
                )
                    ->key('mras-forecast-calls-booking-performance-chart')
                    ->columnSpanFull()
                    ->visible(fn (User $record): bool => $record->hasRole('Mras')),
            ]);
    }
}
