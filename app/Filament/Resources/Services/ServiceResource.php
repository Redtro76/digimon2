<?php

namespace App\Filament\Resources\Services;

use App\Classes\MobileNumber;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\Services\Pages\ViewService;
use App\Filament\Resources\Services\Widgets\MrasAnalytics;
use App\Jobs\AssignMRASService;
use App\Jobs\ImportForecastServices;
use App\Models\Service;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static ?string $navigationLabel = 'List Forecast Service';

    protected static string|UnitEnum|null $navigationGroup = 'Forecast Management';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'customer_full_name';

    /**
     * @return array<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return [
            'customer_full_name',
            'vehicle_model',
            'vehicle_cs_number',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        if (! $record instanceof Service) {
            return [];
        }

        return [
            'Model' => $record->vehicle_model ?? '-',
            'CS No.' => $record->vehicle_cs_number ?? '-',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function getForecastStatusOptions(): array
    {
        return [
            'open' => 'Open',
            'close_already_serviced_within_dealer' => 'Close (Already serviced within dealer)',
            'cancel_serviced_in_other_dealer' => 'Cancel (Serviced in other dealer)',
            'invalid_contact_number' => 'Invalid Contact Number',
            'no_contact_number' => 'No Contact Number',
            'all' => 'All',
        ];
    }

    protected static function getForecastStatusLabel(?string $state): string
    {
        if ($state === null) {
            return 'N/A';
        }

        return static::getForecastStatusOptions()[$state] ?? Str::headline($state);
    }

    protected static function getForecastStatusColor(?string $state): string
    {
        return match ($state) {
            'open' => 'warning',
            'arrived' => 'primary',
            'close_already_serviced_within_dealer' => 'success',
            'cancel_serviced_in_other_dealer' => 'danger',
            'invalid_contact_number' => 'danger',
            'no_contact_number' => 'gray',
            'all' => 'info',
            default => 'gray',
        };
    }

    /**
     * @return array<int, string>
     */
    protected static function getMrasOptionsForCurrentUser(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        return User::query()
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'Mras'))
            ->when(
                $user?->hasRole('Service Admin') && $user?->hasAnyRole(['Manager', 'Super Admin']) !== true && $user->dealer_id !== null,
                fn (Builder $query): Builder => $query->where('dealer_id', $user->dealer_id),
            )
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    protected static function canAssignMras(User $mras): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        if (! $mras->hasRole('Mras')) {
            return false;
        }

        if ($user?->hasRole('Service Admin') && $user?->hasAnyRole(['Manager', 'Super Admin']) !== true) {
            return $user->dealer_id !== null && $mras->dealer_id === $user->dealer_id;
        }

        return true;
    }

    protected static function canUseBulkActions(): bool
    {
        return auth()->user()?->hasAnyRole(['Manager', 'Mras']) !== true;
    }

    protected static function canImportForecast(): bool
    {
        return auth()->user()?->hasAnyRole(['Manager', 'Mras']) !== true;
    }

    protected static function applyCurrentUserVisibility(Builder $query): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user?->hasAnyRole(['Manager', 'Super Admin'])) {
            return $query;
        }

        return $query->visibleTo($user);
    }

    /**
     * @return array<int, string>
     */
    protected static function getMrasOptionsForExport(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user?->hasRole('Mras')) {
            return [$user->getKey() => $user->name];
        }

        return User::query()
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'Mras'))
            ->when(
                $user?->hasRole('Service Admin') && $user?->hasAnyRole(['Manager', 'Super Admin']) !== true && $user->dealer_id !== null,
                fn (Builder $query): Builder => $query->where('dealer_id', $user->dealer_id),
            )
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected static function getExportDateFieldOptions(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user?->hasRole('Mras')) {
            return [
                'forecast_appointment_date' => 'By Forecast date',
            ];
        }

        return [
            'assigned_date' => 'By assigned date',
            'created_at' => 'By Uploaded date',
            'forecast_appointment_date' => 'By Forecast date',
        ];
    }

    protected static function getDefaultExportDateField(): string
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user?->hasRole('Mras') === true
            ? 'forecast_appointment_date'
            : 'created_at';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Builder<Service>
     */
    protected static function getForecastServicesExportQuery(array $data): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        $query = Service::query();

        if ($user?->hasAnyRole(['Service Admin', 'Mras']) && $user?->hasAnyRole(['Manager', 'Super Admin']) !== true) {
            if ($user->dealer_id === null) {
                return $query->whereRaw('1 = 0');
            }

            $query->where('dealer_id', $user->dealer_id);
        }

        $forecastStatus = $data['forecast_status'] ?? 'all';

        if (filled($forecastStatus) && $forecastStatus !== 'all') {
            $query->where('forecast_status', $forecastStatus);
        }

        $hasFpm = $data['has_fpm'] ?? 'all';

        if ($hasFpm !== 'all' && $hasFpm !== null) {
            $query->where('has_fpm', $hasFpm === '1');
        }

        $selectedMrasId = $data['selected_mras_id'] ?? null;

        if ($user?->hasRole('Mras')) {
            $query->where('assigned_mras_id', $user->getKey());
        } elseif (filled($selectedMrasId)) {
            $query->where('assigned_mras_id', $selectedMrasId);
        }

        $dateField = match ($data['date_field'] ?? static::getDefaultExportDateField()) {
            'assigned_date' => 'assigned_date',
            'forecast_appointment_date' => 'forecast_appointment_date',
            default => 'created_at',
        };

        [$startDate, $endDate] = static::getExportDateRange($data);

        $query
            ->when($startDate !== null, fn (Builder $query): Builder => $query->whereDate($dateField, '>=', $startDate))
            ->when($endDate !== null, fn (Builder $query): Builder => $query->whereDate($dateField, '<=', $endDate));

        return $query
            ->orderByRaw('CAST(customer_number AS UNSIGNED) asc')
            ->orderBy('customer_number')
            ->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string|null, 1: string|null}
     */
    protected static function getExportDateRange(array $data): array
    {
        $quickRange = $data['quick_range'] ?? null;

        if ($quickRange === 'today') {
            return [now()->toDateString(), now()->toDateString()];
        }

        if ($quickRange === 'this_week') {
            return [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()];
        }

        if ($quickRange === 'this_month') {
            return [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()];
        }

        if ($quickRange === 'this_year') {
            return [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()];
        }

        return [
            filled($data['start_date'] ?? null) ? Carbon::parse($data['start_date'])->toDateString() : null,
            filled($data['end_date'] ?? null) ? Carbon::parse($data['end_date'])->toDateString() : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function downloadForecastServices(array $data): StreamedResponse
    {
        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Customer No.',
                'Source',
                'Customer Name',
                'Mobile Number',
                'Address',
                'CS Number',
                'Plate',
                'Model',
                'Last service availed',
                'Recommended pm service',
                'Forecast status',
                'Forecast date',
                'Personal email',
                'Personal mobile',
                'Company email address',
                'Company mobile',
                'Target date',
                'Has fpm',
                'Category',
                'First Sub Result Attempt',
                'First Call Back Attempt',
                'Category',
                'Second Sub Result Attempt',
                'Second Call Back Attempt',
                'Category',
                'Third Sub Result Attempt',
                'Third Call Back Attempt',
                'Latest Category Attempt',
                'Latest Sub Result Attempt',
                'Latest Call Back Attempt',
                'Remarks',
            ]);

            static::getForecastServicesExportQuery($data)
                ->with(['callAttempts.subResultCategory'])
                ->lazy(500)
                ->each(function (Service $service) use ($handle): void {
                    fputcsv($handle, static::getForecastServiceExportRow($service));
                });

            fclose($handle);
        }, 'forecast-services-'.now()->format('Y-m-d-His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * @return array<int, string|null>
     */
    protected static function getForecastServiceExportRow(Service $service): array
    {
        $callAttempts = $service->callAttempts
            ->sortBy('attempt')
            ->values();
        $firstAttempt = $callAttempts->firstWhere('attempt', 1);
        $secondAttempt = $callAttempts->firstWhere('attempt', 2);
        $thirdAttempt = $callAttempts->firstWhere('attempt', 3);
        $latestAttempt = $callAttempts->sortByDesc('attempt')->first();

        return [
            static::csvCell($service->customer_number),
            static::csvCell($service->source),
            static::csvCell($service->customer_full_name),
            static::csvCell($service->customer_phone_number),
            static::csvCell($service->customer_address),
            static::csvCell($service->vehicle_cs_number),
            static::csvCell($service->vehicle_plate_number),
            static::csvCell($service->vehicle_model),
            static::csvCell($service->last_service_availed),
            static::csvCell($service->recommended_pm_service),
            static::csvCell(static::getForecastStatusLabel($service->forecast_status)),
            $service->forecast_appointment_date?->toDateString(),
            static::csvCell($service->personal_email),
            static::csvCell($service->personal_mobile),
            static::csvCell($service->company_email),
            static::csvCell($service->company_mobile),
            $service->target_date?->toDateString(),
            match ($service->has_fpm) {
                true => 'Yes',
                false => 'No',
                default => null,
            },
            static::csvCell($firstAttempt?->call_result),
            static::csvCell($firstAttempt?->subResultCategory?->name),
            $firstAttempt?->call_back_or_schedule_date?->toDateString(),
            static::csvCell($secondAttempt?->call_result),
            static::csvCell($secondAttempt?->subResultCategory?->name),
            $secondAttempt?->call_back_or_schedule_date?->toDateString(),
            static::csvCell($thirdAttempt?->call_result),
            static::csvCell($thirdAttempt?->subResultCategory?->name),
            $thirdAttempt?->call_back_or_schedule_date?->toDateString(),
            static::csvCell($latestAttempt?->call_result),
            static::csvCell($latestAttempt?->subResultCategory?->name),
            $latestAttempt?->call_back_or_schedule_date?->toDateString(),
            static::csvCell($latestAttempt?->remarks),
        ];
    }

    protected static function csvCell(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return str_starts_with($value, '=') || str_starts_with($value, '+') || str_starts_with($value, '-') || str_starts_with($value, '@')
            ? "'{$value}"
            : $value;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Customer Information')
                    ->description('Basic details to identify the customer in the system.')
                    ->icon(Heroicon::OutlinedUser)
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('customer_number')
                                    ->label('Customer No.')
                                    ->maxLength(255)
                                    ->helperText('Unique customer identifier (e.g. C-00123).')
                                    ->columnSpan(1),
                                TextInput::make('customer_full_name')
                                    ->label('Full Name')
                                    ->maxLength(255)
                                    ->helperText('Full legal name of the customer.')
                                    ->columnSpan(2),
                            ])
                            ->columnSpanFull(),
                        TextInput::make('customer_provider')
                            ->label('Provider')
                            ->disabled()
                            ->dehydrated()
                            ->maxLength(255)
                            ->helperText('Auto-detected from the phone number below.'),
                        TextInput::make('customer_phone_number')
                            ->label('Phone Number')
                            ->tel()
                            ->maxLength(255)
                            ->helperText('PH mobile number — provider will be detected automatically.')
                            ->live(debounce: 500)
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if (blank($state)) {
                                    $set('customer_provider', null);

                                    return;
                                }

                                $provider = MobileNumber::make($state)->provider();
                                $set('customer_provider', $provider?->value);
                            }),
                        Textarea::make('customer_address')
                            ->label('Address')
                            ->helperText('Full home or billing address of the customer.')
                            ->columnSpanFull(),
                        TextInput::make('source')
                            ->label('Source')
                            ->maxLength(255)
                            ->helperText('How this customer was acquired (e.g. Walk-in, Referral, Online).')
                            ->columnSpanFull(),
                    ]),
                Section::make('Vehicle Information')
                    ->description('Details about the vehicle being serviced.')
                    ->icon(Heroicon::OutlinedTruck)
                    ->schema([
                        TextInput::make('vehicle_model')
                            ->label('Model')
                            ->maxLength(255)
                            ->helperText('Make and model of the vehicle (e.g. Toyota Fortuner 2022).'),
                        TextInput::make('vehicle_cs_number')
                            ->label('CS Number')
                            ->maxLength(255)
                            ->helperText('Chassis/serial number as found on the vehicle documents.'),
                        TextInput::make('vehicle_plate_number')
                            ->label('Plate Number')
                            ->maxLength(255)
                            ->helperText('Official LTO-registered plate number.'),
                        TextInput::make('vehicle_mileage')
                            ->label('Mileage')
                            ->numeric()
                            ->helperText('Current odometer reading in kilometers.'),
                    ]),
                Section::make('Service Information')
                    ->description('Forecast and status details for the scheduled service.')
                    ->icon(Heroicon::OutlinedWrenchScrewdriver)
                    ->schema([
                        TextInput::make('recommended_pm_service')
                            ->label('Recommended PM Service')
                            ->maxLength(255)
                            ->helperText('Preventive maintenance service recommended for this visit.'),
                        TextInput::make('last_service_availed')
                            ->label('Last Service Availed')
                            ->maxLength(255)
                            ->helperText('Most recent service the customer had done.'),
                        Select::make('forecast_status')
                            ->label('Forecast Status')
                            ->options(static::getForecastStatusOptions())
                            ->default('open')
                            ->helperText('Current status of the service forecast.'),
                        Select::make('has_fpm')
                            ->label('Has FPM')
                            ->options([
                                1 => 'Yes',
                                0 => 'No',
                            ])
                            ->placeholder('-')
                            ->helperText('Whether this service has FPM.')
                            ->nullable(),
                        DatePicker::make('forecast_appointment_date')
                            ->label('Forecast/Appointment Date')
                            ->helperText('Scheduled or forecasted date for the service appointment.'),
                        DatePicker::make('target_date')
                            ->label('Target Date')
                            ->helperText('Internal target date for completing this service.'),
                    ]),
                Section::make('Contact Details')
                    ->description('Additional personal and company contact information.')
                    ->icon(Heroicon::OutlinedPhone)
                    ->schema([
                        TextInput::make('personal_email')
                            ->label('Personal Email')
                            ->email()
                            ->maxLength(255)
                            ->helperText("Customer's personal email address."),
                        TextInput::make('personal_mobile')
                            ->label('Personal Mobile')
                            ->tel()
                            ->maxLength(255)
                            ->helperText("Customer's personal mobile number."),
                        TextInput::make('company_email')
                            ->label('Company Email')
                            ->email()
                            ->maxLength(255)
                            ->helperText("Customer's company or work email address."),
                        TextInput::make('company_mobile')
                            ->label('Company Mobile')
                            ->tel()
                            ->maxLength(255)
                            ->helperText("Customer's company or work mobile number."),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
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
                        Section::make('Customer Information')
                            ->key('customerInformationSection')
                            ->description('Basic details about the customer, including name, contact number, and address.')
                            ->icon(Heroicon::OutlinedUser)
                            ->headerActions([
                                fn (ViewService $livewire): Action => $livewire->editCustomerInformationAction(),
                            ])
                            ->schema([
                                Grid::make(3)
                                    ->schema([
                                        TextEntry::make('customer_number')
                                            ->label('Customer No.')
                                            ->formatStateUsing(fn (?string $state): string => filled($state) ? "#{$state}" : 'N/A'),
                                        TextEntry::make('customer_full_name')
                                            ->label('Full Name')
                                            ->placeholder('N/A'),
                                        TextEntry::make('customer_provider')
                                            ->label('Provider')
                                            ->badge()
                                            ->color('warning')
                                            ->placeholder('N/A'),
                                        TextEntry::make('customer_phone_number')
                                            ->label('Phone Number')
                                            ->placeholder('N/A'),
                                        TextEntry::make('customer_address')
                                            ->label('Address')
                                            ->placeholder('N/A')
                                            ->columnSpan(2),
                                    ]),
                            ]),
                        Section::make('Vehicle Information')
                            ->key('vehicleInformationSection')
                            ->description('Key details about the vehicle.')
                            ->icon(Heroicon::OutlinedTruck)
                            ->headerActions([
                                fn (ViewService $livewire): Action => $livewire->editVehicleInformationAction(),
                            ])
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextEntry::make('vehicle_model')
                                            ->label('Model')
                                            ->placeholder('N/A'),
                                        TextEntry::make('vehicle_cs_number')
                                            ->label('CS Number')
                                            ->formatStateUsing(fn($state) => $state === null ? 'N/A' : Str::upper($state))
                                            ->placeholder('N/A'),
                                        TextEntry::make('vehicle_plate_number')
                                            ->label('Plate Number')
                                            ->formatStateUsing(fn($state) => $state === null ? 'N/A' : Str::upper($state))
                                            ->placeholder('N/A'),
                                        TextEntry::make('vehicle_mileage')
                                            ->label('Mileage')
                                            ->formatStateUsing(fn (?int $state): string => $state === null ? 'N/A' : number_format($state) . 'km'),
                                    ]),
                            ]),
                        Section::make('Service Information')
                            ->key('serviceInformationSection')
                            ->description('Essential details regarding the service performed or availed.')
                            ->icon(Heroicon::OutlinedWrenchScrewdriver)
                            ->headerActions([
                                fn (ViewService $livewire): Action => $livewire->editServiceInformationAction(),
                            ])
                            ->schema([
                                Grid::make(3)
                                    ->schema([
                                        TextEntry::make('recommended_pm_service')
                                            ->label('Recommended PM Service')
                                            ->placeholder('N/A'),
                                        TextEntry::make('last_service_availed')
                                            ->label('Last Service Availed')
                                            ->placeholder('N/A'),
                                        TextEntry::make('forecast_status')
                                            ->label('Forecast Status')
                                            ->badge()
                                            ->formatStateUsing(fn (?string $state): string => static::getForecastStatusLabel($state))
                                            ->color(fn (?string $state): string => static::getForecastStatusColor($state)),
                                        TextEntry::make('has_fpm')
                                            ->label('Has FPM')
                                            ->formatStateUsing(fn (?bool $state): string => match ($state) {
                                                true => 'Yes',
                                                false => 'No',
                                                default => '-',
                                            }),
                                        TextEntry::make('personal_email')
                                            ->label('Personal Email')
                                            ->placeholder('N/A'),
                                        TextEntry::make('company_email')
                                            ->label('Company Email')
                                            ->placeholder('N/A'),
                                        TextEntry::make('forecast_appointment_date')
                                            ->label('Forecast/Appointment Date')
                                            ->date()
                                            ->placeholder('N/A'),
                                        TextEntry::make('personal_mobile')
                                            ->label('Personal Mobile')
                                            ->placeholder('N/A'),
                                        TextEntry::make('company_mobile')
                                            ->label('Company Mobile')
                                            ->placeholder('N/A'),
                                        TextEntry::make('target_date')
                                            ->label('Target Date')
                                            ->date()
                                            ->placeholder('N/A'),
                                    ]),
                            ]),
                    ]),
                Grid::make(1)
                    ->columnSpan([
                        'xl' => 2,
                    ])
                    ->schema([
                        Section::make('Quick Action')
                            ->description('Key details about the quick actions.')
                            ->icon(Heroicon::OutlinedBolt)
                            ->hidden(fn ($livewire): bool => $livewire->hasClosedCallAttempts())
                            ->columns(1)
                            ->schema([
                                View::make('filament.resources.services.quick-action-panel')
                                    ->columnSpanFull()
                                    ->viewData(fn ($livewire, Service $record): array => [
                                        'currentServiceCustomerName' => $record->customer_full_name,
                                        'currentServicePlateNumber' => $record->vehicle_plate_number,
                                        'currentServiceUrl' => static::getUrl('view', ['record' => $record]),
                                        'serviceUrlTemplate' => static::getUrl('view', ['record' => '__SERVICE_RECORD_KEY__']),
                                        'nextServiceLabel' => $livewire->getNextServiceLabel(),
                                        'nextServiceUrl' => $livewire->getNextServiceUrl(),
                                        'serviceRecordKey' => $record->getKey(),
                                        'activeCallState' => $livewire->getActiveCallState(),
                                    ]),
                            ]),
                        Section::make('Call Attempts')
                            ->description('Customer result of call attempts. max of 3 times')
                            ->icon(Heroicon::OutlinedMegaphone)
                            ->headerActions([
                                fn (ViewService $livewire): array => [
                                    $livewire->newCallAttemptAction()
                                        ->hidden(fn (): bool => $livewire->hasClosedCallAttempts()),
                                ],
                            ])
                            ->columns(1)
                            ->schema([
                                View::make('filament.resources.services.call-attempts-panel')
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => static::applyCurrentUserVisibility($query)
                ->withCount('callAttempts')
                ->orderBy('call_attempts_count')
                ->orderBy('id'))
            ->headerActions([
                Action::make('exportForecastServices')
                    ->label('Export Forecast Services')
                    ->color('gray')
                    ->outlined()
                    ->button()
                    ->modalHeading('Export Forecast Services')
                    ->modalSubmitActionLabel('Export')
                    ->modalCancelActionLabel('Cancel')
                    ->modalWidth(Width::Large)
                    ->modalSubmitAction(fn (Action $action): Action => $action->color('warning'))
                    ->schema([
                        Select::make('forecast_status')
                            ->label('Forecast status')
                            ->options(static::getForecastStatusOptions())
                            ->default('all')
                            ->hidden(fn (): bool => auth()->user()?->hasRole('Mras') === true)
                            ->required(),
                        Select::make('has_fpm')
                            ->label('Has fpm')
                            ->options([
                                '1' => 'Yes',
                                '0' => 'No',
                                'all' => 'All',
                            ])
                            ->default('all')
                            ->hidden(fn (): bool => auth()->user()?->hasRole('Mras') === true)
                            ->required(),
                        Select::make('selected_mras_id')
                            ->label('Select MRAS')
                            ->options(fn (): array => static::getMrasOptionsForExport())
                            ->default(fn (): ?int => auth()->user()?->hasRole('Mras') === true ? auth()->id() : null)
                            ->searchable()
                            ->disabled(fn (): bool => auth()->user()?->hasRole('Mras') === true)
                            ->dehydrated()
                            ->helperText(fn (): ?string => auth()->user()?->hasRole('Mras') === true ? 'Automatically using your MRAS assignment.' : null)
                            ->required(fn (): bool => auth()->user()?->hasRole('Mras') !== true),
                        Fieldset::make('Forecast / Date Range')
                            ->schema([
                                Select::make('date_field')
                                    ->label('Field')
                                    ->options(fn (): array => static::getExportDateFieldOptions())
                                    ->default(fn (): string => static::getDefaultExportDateField())
                                    ->required()
                                    ->columnSpanFull(),
                                Select::make('quick_range')
                                    ->label(fn (): string => auth()->user()?->hasRole('Mras') === true ? 'Quick Range (Forecast Date)' : 'Quick Range (Uploaded On)')
                                    ->options([
                                        'today' => 'Today',
                                        'this_week' => 'This Week',
                                        'this_month' => 'This Month',
                                        'this_year' => 'This Year',
                                        'custom' => 'Custom Range',
                                    ])
                                    ->placeholder('Select an option')
                                    ->columnSpanFull(),
                                DatePicker::make('start_date')
                                    ->label('Start date'),
                                DatePicker::make('end_date')
                                    ->label('End date'),
                            ])
                            ->columns(2),
                    ])
                    ->action(fn (array $data): StreamedResponse => static::downloadForecastServices($data)),
                Action::make('uploadForecast')
                    ->authorize(fn (): bool => static::canImportForecast())
                    ->hidden(fn (): bool => ! static::canImportForecast())
                    ->label('Upload Forecast')
                    ->icon('heroicon-o-cloud-arrow-up')
                    ->color('primary')
                    ->button()
                    ->modalIcon('heroicon-o-cloud-arrow-up')
                    ->modalHeading('Upload Forecast Data')
                    ->modalDescription('Upload your forecast files to import customer, vehicle, and service data into the system. The system will automatically process and validate the data before importing.')
                    ->modalSubmitActionLabel('Upload & Process')
                    ->modalCancelActionLabel('Cancel')
                    ->modalWidth(Width::Large)
                    ->schema([
                        FileUpload::make('forecast_file')
                            ->label('Upload Forecast Data')
                            ->required()
                            ->acceptedFileTypes([
                                'text/csv',
                                'text/plain',
                                'application/csv',
                                'application/vnd.ms-excel',
                            ])
                            ->maxSize(50 * 1024)
                            ->storeFiles(false)
                            ->helperText('Rows without mobile numbers will be marked as No Contact Number and excluded from call attempts.'),
                    ])
                    ->action(function (array $data): void {
                        $file = $data['forecast_file'] ?? null;

                        if (is_array($file)) {
                            $file = reset($file);
                        }

                        if (! $file instanceof TemporaryUploadedFile) {
                            Notification::make()
                                ->title('Unable to upload forecast data.')
                                ->body('Please choose a valid CSV forecast file and try again.')
                                ->danger()
                                ->send();

                            return;
                        }

                        /** @var User|null $user */
                        $user = auth()->user();
                        $path = $file->store('forecast-imports', 'local');

                        if ($path === false) {
                            Notification::make()
                                ->title('Unable to upload forecast data.')
                                ->body('The file could not be stored for processing. Please try again.')
                                ->danger()
                                ->send();

                            return;
                        }

                        ImportForecastServices::dispatch('local', $path, $user?->dealer_id, $user);

                        Notification::make()
                            ->title('Forecast import queued.')
                            ->body('You will receive a notification when the import is completed.')
                            ->success()
                            ->send();
                    }),
            ])
            ->columns([
                ColumnGroup::make('Customer Information')
                    ->columns([
                        TextColumn::make('customer_number')
                            ->label('No.')
                            ->sortable()
                            ->width('90px'),
                        TextColumn::make('customer_full_name')
                            ->label('Customer Name')
                            ->sortable()
                            ->width('290px'),
                        TextColumn::make('source')
                            ->label('Source')
                            ->placeholder('—')
                            ->width('140px'),
                    ])
                    ->alignCenter(),
                ColumnGroup::make('Vehicle Information')
                    ->columns([
                        TextColumn::make('vehicle_model')
                            ->label('Model')
                            ->searchable()
                            ->width('360px'),
                        TextColumn::make('vehicle_mileage')
                            ->label('Mileage')
                            ->formatStateUsing(fn (?int $state): string => $state === null ? '' : number_format($state))
                            ->sortable()
                            ->width('110px'),
                        TextColumn::make('vehicle_plate_number')
                            ->label('Plate')
                            ->searchable()
                            ->width('110px'),
                        TextColumn::make('vehicle_cs_number')
                            ->label('CS No.')
                            ->width('110px'),
                        TextColumn::make('recommended_pm_service')
                            ->label('Recommended PM Service')
                            ->width('300px'),
                        TextColumn::make('last_service_availed')
                            ->label('Last Service Availed')
                            ->placeholder('No PM Service')
                            ->width('270px'),
                    ])
                    ->alignCenter(),
                ColumnGroup::make('Services Information')
                    ->columns([
                        TextColumn::make('forecast_status')
                            ->label('Forecast Status')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => static::getForecastStatusLabel($state))
                            ->color(fn (?string $state): string => static::getForecastStatusColor($state))
                            ->sortable()
                            ->width('150px'),
                        TextColumn::make('has_fpm')
                            ->label('Has FPM')
                            ->formatStateUsing(fn (?bool $state): string => match ($state) {
                                true => 'Yes',
                                false => 'No',
                                default => '-',
                            })
                            ->width('110px'),
                        TextColumn::make('forecast_appointment_date')
                            ->label('Forecast Date')
                            ->date()
                            ->sortable()
                            ->width('150px'),
                        TextColumn::make('target_date')
                            ->label('Target Date')
                            ->date()
                            ->sortable()
                            ->width('140px'),
                        TextColumn::make('assignedMras.name')
                            ->label('Assigned MRAS')
                            ->placeholder('Unassigned')
                            ->searchable()
                            ->sortable()
                            ->width('180px'),
                    ])
                    ->alignCenter(),
            ])
            ->searchPlaceholder('Search (Plate, Model)')
            ->recordUrl(fn (Service $record): string => static::getUrl('view', ['record' => $record]))
            ->defaultPaginationPageOption(5)
            ->paginationPageOptions([5, 10, 25, 50])
            ->filters([
                SelectFilter::make('source')
                    ->label('Filter by Source')
                    ->options([
                        'DLR SAP (TMP GENERATED)' => 'DLR SAP (TMP GENERATED)',
                        'DLR Internal' => 'DLR Internal'
                    ])
                    ->placeholder('-'),
                SelectFilter::make('forecast_status')
                    ->label('Forecast Status')
                    ->options(static::getForecastStatusOptions())
                    ->placeholder('-'),
                Filter::make('date_range')
                    ->label('Date Range')
                    ->form([
                        Select::make('date_field')
                            ->label('Field')
                            ->options([
                                'forecast_appointment_date' => 'By Forecast date',
                                'target_date' => 'By Target date',
                                'created_at' => 'By Created date',
                            ])
                            ->default('forecast_appointment_date')
                            ->required(),
                        DatePicker::make('from_date')
                            ->label('From date'),
                        DatePicker::make('until_date')
                            ->label('Until date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $field = $data['date_field'] ?? 'forecast_appointment_date';

                        return $query
                            ->when(
                                $data['from_date'],
                                fn (Builder $q, string $date): Builder => $q->whereDate($field, '>=', $date),
                            )
                            ->when(
                                $data['until_date'],
                                fn (Builder $q, string $date): Builder => $q->whereDate($field, '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['from_date'] ?? null) {
                            $indicators[] = 'From: '.$data['from_date'];
                        }

                        if ($data['until_date'] ?? null) {
                            $indicators[] = 'Until: '.$data['until_date'];
                        }

                        return $indicators;
                    }),
                TernaryFilter::make('has_assigned')
                    ->label('Has MRAS Assigned')
                    ->trueLabel('Yes')
                    ->falseLabel('No')
                    ->native(false)
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('assigned_mras_id'),
                        false: fn (Builder $query) => $query->whereNull('assigned_mras_id'),
                    ),
            ])
            ->recordActions([
                EditAction::make()
                    ->iconButton(),
            ], position: RecordActionsPosition::AfterColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('assignMras')
                        ->label('Assigned to MRAS')
                        ->icon('heroicon-o-user-plus')
                        ->color('warning')
                        ->modalHeading('Assigned to MRAS')
                        ->modalAlignment(Alignment::Center)
                        ->modalIcon('heroicon-o-exclamation-triangle')
                        ->modalIconColor('warning')
                        ->modalDescription('Would you like to automatically assign these services to MRAS users now?')
                        ->modalSubmitActionLabel('Confirm')
                        ->modalCancelActionLabel('Cancel')
                        ->modalFooterActionsAlignment(Alignment::Center)
                        ->modalWidth(Width::Medium)
                        ->extraModalWindowAttributes([
                            'class' => 'fi-service-assign-mras-modal',
                        ])
                        ->modalSubmitAction(fn (Action $action): Action => $action
                            ->color('warning')
                            ->button()
                            ->extraAttributes(['class' => 'w-full justify-center']))
                        ->modalCancelAction(fn (Action $action): Action => $action
                            ->color('gray')
                            ->outlined()
                            ->button()
                            ->extraAttributes(['class' => 'w-full justify-center']))
                        ->schema([
                            Select::make('assigned_mras_ids')
                                ->label('Mras')
                                ->options(fn (): array => static::getMrasOptionsForCurrentUser())
                                ->multiple()
                                ->searchable()
                                ->helperText('If you decide to select only MRAS with assigned services')
                                ->required(),
                        ])
                        ->action(function (EloquentCollection $records, array $data): void {
                            $selectedMrasIds = collect($data['assigned_mras_ids'] ?? [])
                                ->filter()
                                ->unique()
                                ->values()
                                ->all();
                            /** @var User|null $user */
                            $user = auth()->user();
                            $selectedMrasUsers = User::query()
                                ->whereKey($selectedMrasIds)
                                ->get();

                            if ($selectedMrasIds === [] || $selectedMrasUsers->count() !== count($selectedMrasIds) || $selectedMrasUsers->contains(fn (User $mras): bool => ! static::canAssignMras($mras))) {
                                Notification::make()
                                    ->title('Unable to assign MRAS.')
                                    ->body('Please choose MRAS users from your dealer.')
                                    ->danger()
                                    ->send();

                                return;
                            }

                            AssignMRASService::dispatch($records->modelKeys(), $user, $selectedMrasIds);

                            Notification::make()
                                ->title('MRAS assignment queued.')
                                ->body('You will receive a notification when assignment is completed.')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ])
                    ->hidden(fn (): bool => ! static::canUseBulkActions()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'view' => ViewService::route('/{record}'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<class-string>
     */
    public static function getWidgets(): array
    {
        return [
            MrasAnalytics::class,
        ];
    }
}
