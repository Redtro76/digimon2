<?php

namespace App\Filament\Resources\Services\Pages;

use App\Classes\MobileNumber;
use App\Filament\Resources\Services\ServiceResource;
use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceCallAttempt;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ViewService extends ViewRecord
{
    protected static string $resource = ServiceResource::class;

    public bool $showCallAttemptForm = false;

    public bool $isCurrentServiceCalling = false;

    public ?string $callAttemptCallResult = null;

    public ?int $currentCallStartedAt = null;

    public ?int $currentCallEndedAt = null;

    public bool $canFinalizeCurrentCallAttempt = false;

    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('markAsArrived')
                ->label('Mark as Arrived')
                ->icon('heroicon-o-user-plus')
                ->color('warning')
                ->visible(fn (): bool => $this->canMarkAsArrived())
                ->action(function (): void {
                    if (! $this->canMarkAsArrived()) {
                        return;
                    }

                    $this->getRecord()->update([
                        'forecast_status' => 'arrived',
                    ]);

                    $this->record->refresh();

                    Notification::make()
                        ->title('Service marked as arrived.')
                        ->success()
                        ->send();
                }),
        ];
    }

    private function canMarkAsArrived(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = auth()->user();

        return $user?->hasRole('Mras') === true
            && ! in_array($this->getRecord()->forecast_status, ['arrived', 'no_contact_number'], true);
    }

    public function editCustomerInformationAction(): Action
    {
        return Action::make('editCustomerInformation')
            ->label('Customer edit')
            ->icon('heroicon-o-pencil-square')
            ->color('warning')
            ->modalHeading('Edit customer information')
            ->modalSubmitActionLabel('Save changes')
            ->schema([
                Grid::make(2)
                    ->schema([
                        TextInput::make('customer_number')
                            ->label('Customer No.')
                            ->maxLength(255),
                        TextInput::make('customer_full_name')
                            ->label('Full Name')
                            ->maxLength(255),
                        TextInput::make('customer_phone_number')
                            ->label('Phone Number')
                            ->tel()
                            ->maxLength(255)
                            ->live(debounce: 500)
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if (blank($state)) {
                                    $set('customer_provider', null);

                                    return;
                                }

                                $provider = MobileNumber::make($state)->provider();
                                $set('customer_provider', $provider?->value);
                            }),
                        TextInput::make('customer_provider')
                            ->label('Provider')
                            ->disabled()
                            ->dehydrated()
                            ->maxLength(255),
                        Textarea::make('customer_address')
                            ->label('Address')
                            ->columnSpanFull(),
                    ]),
            ])
            ->fillForm(fn (Service $record): array => [
                'customer_number' => $record->customer_number,
                'customer_full_name' => $record->customer_full_name,
                'customer_provider' => $record->customer_provider,
                'customer_phone_number' => $record->customer_phone_number,
                'customer_address' => $record->customer_address,
            ])
            ->action(function (array $data): void {
                $this->updateCustomerInformation($data);

                Notification::make()
                    ->title('Customer information updated.')
                    ->success()
                    ->send();
            });
    }

    public function editVehicleInformationAction(): Action
    {
        return Action::make('editVehicleInformation')
            ->label('Vehicle edit')
            ->icon('heroicon-o-pencil-square')
            ->color('warning')
            ->modalHeading('Edit vehicle information')
            ->modalSubmitActionLabel('Save changes')
            ->schema([
                Grid::make(2)
                    ->schema([
                        TextInput::make('vehicle_model')
                            ->label('Model')
                            ->maxLength(255),
                        TextInput::make('vehicle_cs_number')
                            ->label('CS Number')
                            ->maxLength(255),
                        TextInput::make('vehicle_plate_number')
                            ->label('Plate Number')
                            ->maxLength(255),
                        TextInput::make('vehicle_mileage')
                            ->label('Mileage')
                            ->numeric(),
                    ]),
            ])
            ->fillForm(fn (Service $record): array => [
                'vehicle_model' => $record->vehicle_model,
                'vehicle_cs_number' => $record->vehicle_cs_number,
                'vehicle_plate_number' => $record->vehicle_plate_number,
                'vehicle_mileage' => $record->vehicle_mileage,
            ])
            ->action(function (array $data): void {
                $this->updateVehicleInformation($data);

                Notification::make()
                    ->title('Vehicle information updated.')
                    ->success()
                    ->send();
            });
    }

    public function editServiceInformationAction(): Action
    {
        return Action::make('editServiceInformation')
            ->label('Service edit')
            ->icon('heroicon-o-pencil-square')
            ->color('warning')
            ->modalHeading('Edit service information')
            ->modalSubmitActionLabel('Save changes')
            ->schema([
                Grid::make(2)
                    ->schema([
                        TextInput::make('recommended_pm_service')
                            ->label('Recommended PM Service')
                            ->maxLength(255),
                        TextInput::make('last_service_availed')
                            ->label('Last Service Availed')
                            ->maxLength(255),
                        Select::make('forecast_status')
                            ->label('Forecast Status')
                            ->options(ServiceResource::getForecastStatusOptions())
                            ->placeholder('Select an option')
                            ->required(),
                        DatePicker::make('forecast_appointment_date')
                            ->label('Forecast/Appointment Date'),
                        DatePicker::make('target_date')
                            ->label('Target Date'),
                        TextInput::make('personal_email')
                            ->label('Personal Email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('personal_mobile')
                            ->label('Personal Mobile')
                            ->tel()
                            ->maxLength(255),
                        TextInput::make('company_email')
                            ->label('Company Email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('company_mobile')
                            ->label('Company Mobile')
                            ->tel()
                            ->maxLength(255),
                    ]),
            ])
            ->fillForm(fn (Service $record): array => [
                'recommended_pm_service' => $record->recommended_pm_service,
                'last_service_availed' => $record->last_service_availed,
                'forecast_status' => $record->forecast_status,
                'forecast_appointment_date' => $record->forecast_appointment_date,
                'target_date' => $record->target_date,
                'personal_email' => $record->personal_email,
                'personal_mobile' => $record->personal_mobile,
                'company_email' => $record->company_email,
                'company_mobile' => $record->company_mobile,
            ])
            ->action(function (array $data): void {
                $this->updateServiceInformation($data);

                Notification::make()
                    ->title('Service information updated.')
                    ->success()
                    ->send();
            });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function updateCustomerInformation(array $data): void
    {
        if (filled($data['customer_phone_number'] ?? null)) {
            $data['customer_provider'] = MobileNumber::make($data['customer_phone_number'])->provider()?->value;
        }

        $this->getRecord()->update($data);
        $this->record->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function updateVehicleInformation(array $data): void
    {
        $this->getRecord()->update($data);
        $this->record->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function updateServiceInformation(array $data): void
    {
        $this->getRecord()->update($data);
        $this->record->refresh();
    }

    public function getNextService(): ?Service
    {
        /** @var \App\Models\User|null $user */
        $user = auth()->user();

        /** @var EloquentCollection<int, Service> $services */
        $services = Service::query()
            ->select(['id', 'customer_number', 'customer_full_name'])
            ->visibleTo($user)
            ->callable()
            ->withCount('callAttempts')
            ->orderBy('call_attempts_count')
            ->get()
            ->filter(fn (Service $service): bool => ((int) $service->call_attempts_count) < 3)
            ->sort(function (Service $left, Service $right): int {
                $attemptComparison = ((int) $left->call_attempts_count) <=> ((int) $right->call_attempts_count);

                if ($attemptComparison !== 0) {
                    return $attemptComparison;
                }

                $leftCustomerNumber = $left->customer_number ?? '';
                $rightCustomerNumber = $right->customer_number ?? '';

                $customerNumberComparison = strnatcasecmp($leftCustomerNumber, $rightCustomerNumber);

                if ($customerNumberComparison !== 0) {
                    return $customerNumberComparison;
                }

                return $left->id <=> $right->id;
            })
            ->values();

        return $services->first(fn (Service $service): bool => ! $service->is($this->getRecord()));
    }

    public function getNextServiceLabel(): string
    {
        $nextService = $this->getNextService();

        if (! $nextService) {
            return 'No next service';
        }

        return 'Next: '.($nextService->customer_full_name ?? 'Customer');
    }

    public function getNextServiceUrl(): ?string
    {
        $nextService = $this->getNextService();

        if (! $nextService) {
            return null;
        }

        return ServiceResource::getUrl('view', ['record' => $nextService]);
    }

    public function canSkipNoContactNumberService(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = auth()->user();

        return $user?->hasRole('Mras') === true
            && $this->getRecord()->assigned_mras_id === $user->getKey()
            && $this->getRecord()->forecast_status === 'no_contact_number';
    }

    public function skipNoContactNumberService(): void
    {
        if (! $this->canSkipNoContactNumberService()) {
            return;
        }

        $this->redirect($this->getNextServiceUrl() ?? ServiceResource::getUrl());
    }

    /**
     * @return EloquentCollection<int, ServiceCallAttempt>
     */
    public function getCallAttempts(): EloquentCollection
    {
        return $this->getRecord()
            ->callAttempts()
            ->with(['mrasUser', 'subResultCategory'])
            ->orderBy('attempt')
            ->get();
    }

    public function canCreateCallAttempt(): bool
    {
        $activeCallAttempt = $this->getActiveCallAttemptForCurrentService();

        return $this->canUseCallWorkflow()
            && $this->isCurrentServiceCalling
            && $activeCallAttempt !== null
            && $activeCallAttempt->start_call_date !== null
            && $activeCallAttempt->end_call_date === null;
    }

    public function hasClosedCallAttempts(): bool
    {
        return ! $this->canUseCallWorkflow()
            || ! $this->isCurrentServiceCallable()
            || ($this->getActiveCallAttemptForCurrentService() === null
                && $this->getNextCallAttemptNumber() === null);
    }

    public function syncCallingState(
        bool $running,
        string|int|null $serviceRecordKey = null,
        int|string|null $startedAt = null,
        int|string|null $endedAt = null,
    ): void {
        $isCurrentService = (string) $serviceRecordKey === (string) $this->getRecord()->getKey();

        $this->isCurrentServiceCalling = $running && $isCurrentService;

        if ($isCurrentService && $running) {
            $this->currentCallStartedAt = filled($startedAt) ? (int) $startedAt : $this->currentCallStartedAt;
            $this->currentCallEndedAt = filled($endedAt) ? (int) $endedAt : null;
        } elseif ($isCurrentService) {
            $this->currentCallStartedAt = null;
            $this->currentCallEndedAt = null;
        }

        if (! $this->isCurrentServiceCalling) {
            $this->showCallAttemptForm = false;
        }

        $this->syncCanFinalizeCurrentCallAttempt();
    }

    /**
     * @return array{
     *     running: bool,
     *     blocked: bool,
     *     serviceRecordKey: string|null,
     *     customerName: string|null,
     *     plateNumber: string|null,
     *     serviceUrl: string|null,
     *     startedAt: int|null
     * }
     */
    public function getActiveCallState(): array
    {
        $this->syncCanFinalizeCurrentCallAttempt();

        $activeCallAttempt = $this->getActiveCallAttemptForCurrentUser();

        if (! $activeCallAttempt) {
            return [
                'running' => false,
                'blocked' => false,
                'serviceRecordKey' => null,
                'customerName' => null,
                'plateNumber' => null,
                'serviceUrl' => null,
                'startedAt' => null,
            ];
        }

        $service = $activeCallAttempt->service;
        $isCurrentService = $service->is($this->getRecord());

        return [
            'running' => $isCurrentService,
            'blocked' => ! $isCurrentService,
            'serviceRecordKey' => (string) $service->getKey(),
            'customerName' => $service->customer_full_name,
            'plateNumber' => $service->vehicle_plate_number,
            'serviceUrl' => ServiceResource::getUrl('view', ['record' => $service]),
            'startedAt' => $activeCallAttempt->start_call_date?->getTimestampMs(),
        ];
    }

    /**
     * @return array{
     *     running: bool,
     *     blocked: bool,
     *     serviceRecordKey: string|null,
     *     customerName: string|null,
     *     plateNumber: string|null,
     *     serviceUrl: string|null,
     *     startedAt: int|null
     * }
     */
    public function startCurrentCallAttempt(): array
    {
        $activeCallAttempt = $this->getActiveCallAttemptForCurrentUser();

        if (! $this->canUseCallWorkflow()) {
            return $this->getActiveCallState();
        }

        if (! $this->isCurrentServiceCallable()) {
            return $this->getActiveCallState();
        }

        if ($activeCallAttempt && ! $activeCallAttempt->service->is($this->getRecord())) {
            return $this->getActiveCallState();
        }

        if ($activeCallAttempt) {
            $this->syncCallingState(true, $this->getRecord()->getKey(), $activeCallAttempt->start_call_date?->getTimestampMs());

            return $this->getActiveCallState();
        }

        $nextAttempt = $this->getNextCallAttemptNumber();

        if ($nextAttempt === null) {
            return $this->getActiveCallState();
        }

        $startedAt = now();

        DB::transaction(function () use ($nextAttempt, $startedAt): void {
            ServiceCallAttempt::query()->create([
                'service_id' => $this->getRecord()->getKey(),
                'mras_user_id' => auth()->id(),
                'started_at' => $startedAt,
                'ended_at' => null,
                'attempt' => $nextAttempt,
                'start_call_date' => $startedAt,
                'end_call_date' => null,
                'is_final' => false,
                'call_result' => null,
                'category_id' => null,
                'call_back_or_schedule_date' => null,
                'remarks' => null,
            ]);
        });

        $this->record->refresh();
        $this->syncCallingState(true, $this->getRecord()->getKey(), $startedAt->getTimestampMs());

        return $this->getActiveCallState();
    }

    public function getNextCallAttemptNumber(): ?int
    {
        if (! $this->isCurrentServiceCallable()) {
            return null;
        }

        $usedAttempts = $this->getRecord()
            ->callAttempts()
            ->pluck('attempt')
            ->all();

        foreach ([1, 2, 3] as $attempt) {
            if (! in_array($attempt, $usedAttempts, true)) {
                return $attempt;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public function getCallResultOptions(): array
    {
        return Category::query()
            ->select('status')
            ->distinct()
            ->orderBy('status')
            ->pluck('status')
            ->mapWithKeys(fn (string $status): array => [$status => Str::headline($status)])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function getSubResultCategoryOptions(): array
    {
        if (! $this->callAttemptCallResult) {
            return [];
        }

        return Category::query()
            ->where('status', $this->callAttemptCallResult)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public function startNewCallAttempt(): void
    {
        if (! $this->canUseCallWorkflow() || ! $this->canCreateCallAttempt()) {
            return;
        }

        $this->mountAction('newCallAttempt');
    }

    public function newCallAttemptAction(): Action
    {
        return Action::make('newCallAttempt')
            ->label('New attempt')
            ->icon('heroicon-o-phone-arrow-up-right')
            ->color('warning')
            ->modalHeading('New attempt')
            ->modalDescription('Record the manual call result details.')
            ->modalSubmitActionLabel('Submit')
            ->modalWidth('3xl')
            ->hidden(fn (): bool => ! $this->canUseCallWorkflow())
            ->disabled(fn (): bool => ! $this->canCreateCallAttempt())
            ->schema([
                Grid::make(2)
                    ->schema([
                        Select::make('call_result')
                            ->label('Call Result')
                            ->options(fn (): array => $this->getCallResultOptions())
                            ->live()
                            ->required(),
                        Select::make('category_id')
                            ->label('Sub Result')
                            ->options(fn (callable $get): array => $this->getSubResultCategoryOptionsForResult($get('call_result')))
                            ->disabled(fn (callable $get): bool => blank($get('call_result')))
                            ->required(),
                        DatePicker::make('call_back_or_schedule_date')
                            ->label('Call Back / Schedule Date')
                            ->columnSpanFull(),
                        Textarea::make('remarks')
                            ->label('Remarks (VOC)')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ])
            ->action(function (array $data): void {
                $this->createCallAttempt($data);
            });
    }

    public function updatedCallAttemptCallResult(): void
    {
        //
    }

    /**
     * @param  array{
     *     call_result: string,
     *     category_id: int|string,
     *     call_back_or_schedule_date?: mixed,
     *     remarks?: ?string
     * }  $data
     */
    public function createCallAttempt(array $data): void
    {
        if (! $this->canCreateCallAttempt()) {
            $this->addError('callAttempt', 'Start calling this service before adding a call attempt, or finish the existing call attempts first.');

            return;
        }

        if (! Category::query()->whereKey($data['category_id'])->where('status', $data['call_result'])->exists()) {
            $this->addError('callAttempt', 'The selected sub result does not match the call result.');

            return;
        }

        $activeCallAttempt = $this->getActiveCallAttemptForCurrentService();

        if (! $activeCallAttempt) {
            $this->addError('callAttempt', 'Start calling this service before adding a call attempt.');

            return;
        }

        $activeCallAttempt->update([
            'call_result' => $data['call_result'],
            'category_id' => $data['category_id'],
            'call_back_or_schedule_date' => $data['call_back_or_schedule_date'] ?? null,
            'remarks' => $data['remarks'] ?? null,
        ]);

        $this->record->refresh();
        $this->syncCanFinalizeCurrentCallAttempt();
        $this->showCallAttemptForm = false;

        Notification::make()
            ->title('Call attempt saved.')
            ->success()
            ->send();
    }

    /**
     * @return array{
     *     nextUrl: string|null,
     *     activeCallState: array{
     *         running: bool,
     *         blocked: bool,
     *         serviceRecordKey: string|null,
     *         customerName: string|null,
     *         plateNumber: string|null,
     *         serviceUrl: string|null,
     *         startedAt: int|null
     *     }
     * }
     */
    public function finalizeCurrentCallAttempt(int|string|null $endedAt = null, int|string|null $startedAt = null): array
    {
        if (! $this->canUseCallWorkflow()) {
            return [
                'nextUrl' => null,
                'activeCallState' => $this->getActiveCallState(),
            ];
        }

        if (! filled($endedAt)) {
            $endedAt = now()->getTimestampMs();
        }

        $latestCallAttempt = $this->getRecord()
            ->callAttempts()
            ->where('mras_user_id', auth()->id())
            ->whereNull('end_call_date')
            ->orderByDesc('attempt')
            ->first();

        if (! $latestCallAttempt) {
            return [
                'nextUrl' => $this->getNextServiceUrl(),
                'activeCallState' => $this->getActiveCallState(),
            ];
        }

        if (! $this->callAttemptHasRequiredResult($latestCallAttempt)) {
            $this->syncCanFinalizeCurrentCallAttempt();
            $this->addError('callAttempt', 'Fill up the pending call attempt result before ending the call.');

            Notification::make()
                ->title('Pending call attempt result.')
                ->body('Fill up the new attempt result before ending the call.')
                ->warning()
                ->send();

            return [
                'nextUrl' => null,
                'activeCallState' => $this->getActiveCallState(),
            ];
        }

        $endedAtDate = Carbon::createFromTimestampMs((int) $endedAt);

        $latestCallAttempt->update([
            'ended_at' => $endedAtDate,
            'end_call_date' => $endedAtDate,
        ]);

        $this->currentCallStartedAt = null;
        $this->currentCallEndedAt = null;
        $this->isCurrentServiceCalling = false;
        $this->canFinalizeCurrentCallAttempt = false;
        $this->showCallAttemptForm = false;
        $this->record->refresh();

        return [
            'nextUrl' => $this->getNextServiceUrl(),
            'activeCallState' => $this->getActiveCallState(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function getSubResultCategoryOptionsForResult(?string $callResult): array
    {
        if (! $callResult) {
            return [];
        }

        return Category::query()
            ->where('status', $callResult)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    private function getActiveCallAttemptForCurrentService(): ?ServiceCallAttempt
    {
        return $this->getRecord()
            ->callAttempts()
            ->where('mras_user_id', auth()->id())
            ->whereNull('end_call_date')
            ->orderByDesc('attempt')
            ->first();
    }

    private function isCurrentServiceCallable(): bool
    {
        return $this->getRecord()
            ->newQuery()
            ->whereKey($this->getRecord()->getKey())
            ->callable()
            ->exists();
    }

    private function canUseCallWorkflow(): bool
    {
        return auth()->user()?->hasRole('Service Admin') !== true;
    }

    private function syncCanFinalizeCurrentCallAttempt(): void
    {
        $activeCallAttempt = $this->getActiveCallAttemptForCurrentService();

        $this->canFinalizeCurrentCallAttempt = $activeCallAttempt !== null
            && $this->callAttemptHasRequiredResult($activeCallAttempt);
    }

    private function callAttemptHasRequiredResult(ServiceCallAttempt $callAttempt): bool
    {
        return filled($callAttempt->call_result)
            && filled($callAttempt->category_id);
    }

    private function getActiveCallAttemptForCurrentUser(): ?ServiceCallAttempt
    {
        return ServiceCallAttempt::query()
            ->with('service')
            ->where('mras_user_id', auth()->id())
            ->whereNull('end_call_date')
            ->orderByDesc('start_call_date')
            ->first();
    }
}
