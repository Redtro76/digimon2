<?php

use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\Services\Pages\ViewService;
use App\Filament\Resources\Services\ServiceResource;
use App\Jobs\AssignMRASService;
use App\Models\Category;
use App\Models\Dealer;
use App\Models\Service;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use App\Services\ForecastServiceCsvImporter;
use Filament\Support\Enums\Width;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

test('service resource index renders service details', function () {
    $user = User::factory()->create();

    Service::factory()->create([
        'customer_number' => '2',
        'customer_full_name' => 'FLORO T. RODRIGUEZ',
        'customer_provider' => 'TNT',
        'vehicle_model' => 'Fortuner 4x2 2.4L V DSL A/T - S4-004',
        'vehicle_plate_number' => 'NBZ9112',
        'forecast_status' => 'open',
        'has_fpm' => true,
    ]);

    $this->actingAs($user)
        ->get(ServiceResource::getUrl())
        ->assertOk()
        ->assertSee('FLORO T. RODRIGUEZ')
        ->assertSee('NBZ9112')
        ->assertSee('Open')
        ->assertSee('Customer Information')
        ->assertSee('Vehicle Information')
        ->assertSee('Services Information')
        ->assertSee('Export Forecast Services')
        ->assertSee('Forecast Status')
        ->assertSee('Has FPM')
        ->assertSee('Yes')
        ->assertSee('Forecast Date')
        ->assertSee('Target Date');
});

test('service global search includes vehicle model and cs details', function () {
    $service = Service::factory()->create([
        'customer_full_name' => 'ALBERT PAUL COSTES UY',
        'vehicle_model' => 'Crown Ss 4 Door Sedan - JI - 002',
        'vehicle_cs_number' => 'TPG651',
    ]);

    $details = ServiceResource::getGlobalSearchResultDetails($service);

    expect(ServiceResource::getGloballySearchableAttributes())->toBe([
        'customer_full_name',
        'vehicle_model',
        'vehicle_cs_number',
    ])
        ->and($details)->toBe([
            'Model' => 'Crown Ss 4 Door Sedan - JI - 002',
            'CS No.' => 'TPG651',
        ]);
});

test('service resource create page renders service fields', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(ServiceResource::getUrl('create'))
        ->assertOk()
        ->assertSee('Create Service')
        ->assertSee('Customer Information')
        ->assertSee('Vehicle Information')
        ->assertSee('Service Information')
        ->assertSee('Has FPM');
});

test('service resource index orders services by call attempt count', function () {
    $user = User::factory()->create();
    $thirdAttemptService = Service::factory()->create(['customer_full_name' => 'Third Attempt Customer']);
    $noAttemptService = Service::factory()->create(['customer_full_name' => 'No Attempt Customer']);
    $secondAttemptService = Service::factory()->create(['customer_full_name' => 'Second Attempt Customer']);
    $firstAttemptService = Service::factory()->create(['customer_full_name' => 'First Attempt Customer']);

    foreach ([1, 2, 3] as $attempt) {
        ServiceCallAttempt::factory()->create([
            'service_id' => $thirdAttemptService->getKey(),
            'attempt' => $attempt,
        ]);
    }

    foreach ([1, 2] as $attempt) {
        ServiceCallAttempt::factory()->create([
            'service_id' => $secondAttemptService->getKey(),
            'attempt' => $attempt,
        ]);
    }

    ServiceCallAttempt::factory()->create([
        'service_id' => $firstAttemptService->getKey(),
        'attempt' => 1,
    ]);

    $this->actingAs($user)
        ->get(ServiceResource::getUrl())
        ->assertOk()
        ->assertSeeInOrder([
            'No Attempt Customer',
            'First Attempt Customer',
            'Second Attempt Customer',
            'Third Attempt Customer',
        ]);
});

test('mras users default to the no attempt services tab', function () {
    $mras = User::factory()->create();
    $mras->assignRole(Role::findOrCreate('Mras', 'web'));

    $this->actingAs($mras);

    Livewire::test(ListServices::class)
        ->assertSet('activeTab', 'no-attempt');
});

test('non mras users default to the all services tab', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ListServices::class)
        ->assertSet('activeTab', 'all');
});

test('service admins can view mras analytics scoped to their dealer', function () {
    Carbon::setTestNow('2026-06-26 10:00:00');

    $serviceAdminRole = Role::findOrCreate('Service Admin', 'web');
    $mrasRole = Role::findOrCreate('Mras', 'web');
    $dealer = Dealer::factory()->create(['acronym' => 'TNESC']);
    $otherDealer = Dealer::factory()->create(['acronym' => 'OTHER']);
    $serviceAdmin = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $mras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'name' => 'Camille Lapuz',
    ]);
    $otherMras = User::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
        'name' => 'Rona Solomon',
    ]);

    $serviceAdmin->assignRole($serviceAdminRole);
    $mras->assignRole($mrasRole);
    $otherMras->assignRole($mrasRole);

    $assignedServices = Service::factory()->count(2)->create([
        'dealer_id' => $dealer->getKey(),
        'assigned_mras_id' => $mras->getKey(),
    ]);

    Service::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
        'assigned_mras_id' => $otherMras->getKey(),
    ]);

    ServiceCallAttempt::factory()->create([
        'service_id' => $assignedServices->first()->getKey(),
        'mras_user_id' => $mras->getKey(),
        'created_at' => now(),
    ]);

    $this->actingAs($serviceAdmin)
        ->get(ServiceResource::getUrl())
        ->assertOk()
        ->assertSee('MRAS Analytics')
        ->assertSee('An overview of MRAS called analytics.')
        ->assertSee('Camille Lapuz (TNESC)')
        ->assertSee('has 1 called for today, with an average of 50%')
        ->assertDontSee('Rona Solomon (OTHER)');
});

test('service admins can only see services from their dealer', function () {
    $serviceAdminRole = Role::findOrCreate('Service Admin', 'web');
    $dealer = Dealer::factory()->create();
    $otherDealer = Dealer::factory()->create();
    $serviceAdmin = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $ownDealerService = Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'customer_full_name' => 'Own Dealer Customer',
    ]);
    $otherDealerService = Service::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
        'customer_full_name' => 'Other Dealer Customer',
    ]);

    $serviceAdmin->assignRole($serviceAdminRole);
    $this->actingAs($serviceAdmin);

    Livewire::test(ListServices::class)
        ->assertCanSeeTableRecords([$ownDealerService])
        ->assertCanNotSeeTableRecords([$otherDealerService])
        ->assertCountTableRecords(1);
});

test('managers can see all services across dealers', function () {
    $managerRole = Role::findOrCreate('Manager', 'web');
    $serviceAdminRole = Role::findOrCreate('Service Admin', 'web');
    $mrasRole = Role::findOrCreate('Mras', 'web');
    $dealer = Dealer::factory()->create();
    $otherDealer = Dealer::factory()->create();
    $manager = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $mras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $otherDealerMras = User::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
    ]);

    $manager->assignRole($managerRole);
    $manager->assignRole($serviceAdminRole);
    $mras->assignRole($mrasRole);
    $otherDealerMras->assignRole($mrasRole);

    $assignedService = Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'assigned_mras_id' => $mras->getKey(),
        'customer_full_name' => 'Own Dealer Assigned Customer',
    ]);
    $otherDealerAssignedService = Service::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
        'assigned_mras_id' => $otherDealerMras->getKey(),
        'customer_full_name' => 'Other Dealer Assigned Customer',
    ]);
    $unassignedService = Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'assigned_mras_id' => null,
        'customer_full_name' => 'Unassigned Customer',
    ]);

    $this->actingAs($manager);

    Livewire::test(ListServices::class)
        ->assertCanSeeTableRecords([$assignedService, $otherDealerAssignedService, $unassignedService])
        ->assertCountTableRecords(3);
});

test('managers can view mras analytics for all dealers', function () {
    Carbon::setTestNow('2026-06-26 10:00:00');

    $managerRole = Role::findOrCreate('Manager', 'web');
    $serviceAdminRole = Role::findOrCreate('Service Admin', 'web');
    $mrasRole = Role::findOrCreate('Mras', 'web');
    $dealer = Dealer::factory()->create(['acronym' => 'TNE']);
    $otherDealer = Dealer::factory()->create(['acronym' => 'TNESC']);
    $manager = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $mras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'name' => 'Camille Lapuz',
    ]);
    $otherDealerMras = User::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
        'name' => 'Rona Solomon',
    ]);
    $tnescMrasUsers = User::factory()->count(3)->sequence(
        ['name' => 'Angela Reyes'],
        ['name' => 'Miguel Santos'],
        ['name' => 'Patricia Cruz'],
    )->create([
        'dealer_id' => $otherDealer->getKey(),
    ]);

    $manager->assignRole($managerRole);
    $manager->assignRole($serviceAdminRole);
    $mras->assignRole($mrasRole);
    $otherDealerMras->assignRole($mrasRole);
    $tnescMrasUsers->each->assignRole($mrasRole);

    $assignedService = Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'assigned_mras_id' => $mras->getKey(),
    ]);
    Service::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
        'assigned_mras_id' => $otherDealerMras->getKey(),
    ]);

    ServiceCallAttempt::factory()->create([
        'service_id' => $assignedService->getKey(),
        'mras_user_id' => $mras->getKey(),
        'created_at' => now(),
    ]);

    $this->actingAs($manager)
        ->get(ServiceResource::getUrl())
        ->assertOk()
        ->assertSee('MRAS Analytics')
        ->assertSee('Camille Lapuz (TNE)')
        ->assertSee('Angela Reyes (TNESC)')
        ->assertSee('Miguel Santos (TNESC)')
        ->assertSee('Patricia Cruz (TNESC)')
        ->assertSee('Rona Solomon (TNESC)')
        ->assertSee('has 1 called for today, with an average of 100%');
});

test('managers cannot use service bulk actions', function () {
    $manager = User::factory()->create();
    $manager->assignRole(Role::findOrCreate('Manager', 'web'));

    $this->actingAs($manager);

    Livewire::test(ListServices::class)
        ->assertTableBulkActionHidden('delete')
        ->assertTableBulkActionHidden('assignMras');
});

test('managers cannot create services', function () {
    $manager = User::factory()->create();
    $manager->assignRole(Role::findOrCreate('Manager', 'web'));

    expect($manager->can('create', Service::class))->toBeFalse();

    $this->actingAs($manager)
        ->get(ServiceResource::getUrl('create'))
        ->assertForbidden();
});

test('managers cannot see service create and import actions', function () {
    $manager = User::factory()->create();
    $manager->assignRole(Role::findOrCreate('Manager', 'web'));

    $this->actingAs($manager)
        ->get(ServiceResource::getUrl())
        ->assertOk()
        ->assertDontSee('New service')
        ->assertDontSee('Upload Forecast');
});

test('service admins cannot open service records from another dealer', function () {
    $serviceAdminRole = Role::findOrCreate('Service Admin', 'web');
    $dealer = Dealer::factory()->create();
    $otherDealer = Dealer::factory()->create();
    $serviceAdmin = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $otherDealerService = Service::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
    ]);

    $serviceAdmin->assignRole($serviceAdminRole);

    $this->actingAs($serviceAdmin)
        ->get(ServiceResource::getUrl('view', ['record' => $otherDealerService]))
        ->assertForbidden();
});

test('regular users cannot view mras analytics on the services index', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(ServiceResource::getUrl())
        ->assertOk()
        ->assertDontSee('MRAS Analytics')
        ->assertDontSee('An overview of MRAS called analytics.');
});

test('super admins can view mras analytics for all mras users', function () {
    $superAdmin = User::factory()->create();
    $mras = User::factory()->create([
        'name' => 'Rona Solomon',
    ]);

    $superAdmin->assignRole(Role::findOrCreate('Super Admin', 'web'));
    $mras->assignRole(Role::findOrCreate('Mras', 'web'));

    Service::factory()->create([
        'assigned_mras_id' => $mras->getKey(),
    ]);

    $this->actingAs($superAdmin)
        ->get(ServiceResource::getUrl())
        ->assertOk()
        ->assertSee('MRAS Analytics')
        ->assertSee('Rona Solomon');
});

test('service bulk action assigns selected services to an mras user', function () {
    Queue::fake();

    $dealer = Dealer::factory()->create();
    $admin = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $mras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'name' => 'Camille Lapuz',
    ]);
    $mras->assignRole(Role::findOrCreate('Mras', 'web'));

    $services = Service::factory()->count(2)->create([
        'dealer_id' => $dealer->getKey(),
    ]);

    $this->actingAs($admin);

    Livewire::test(ListServices::class)
        ->assertTableBulkActionExists('assignMras')
        ->assertTableBulkActionHasLabel('assignMras', 'Assigned to MRAS')
        ->mountTableBulkAction('assignMras', $services)
        ->set('mountedActions.0.data.assigned_mras_ids', [$mras->getKey()])
        ->callMountedTableBulkAction()
        ->assertHasNoTableBulkActionErrors();

    Queue::assertPushed(AssignMRASService::class);

    $services->each(function (Service $service): void {
        $service->refresh();

        expect($service->assigned_mras_id)->toBeNull();
        expect($service->assigned_date)->toBeNull();
    });
});

test('mras users cannot use service bulk actions', function () {
    $mras = User::factory()->create();
    $mras->assignRole(Role::findOrCreate('Mras', 'web'));

    $this->actingAs($mras);

    Livewire::test(ListServices::class)
        ->assertTableBulkActionHidden('delete')
        ->assertTableBulkActionHidden('assignMras');
});

test('forecast upload action is available on the services table', function () {
    $this->actingAs(User::factory()->create())
        ->get(ServiceResource::getUrl())
        ->assertOk()
        ->assertSee('Upload Forecast');
});

test('forecast service csv importer imports no mobile rows as no contact number services', function () {
    $dealer = Dealer::factory()->create();
    $path = tempnam(sys_get_temp_dir(), 'forecast-template-');

    file_put_contents($path, implode(PHP_EOL, [
        'Customer Information,,,,,Vehicle Information,,,,Service Information,,,,,,,,',
        'no,source,customer_name,mobile_number,address,cs_number,plate,model,last_service_availed,recommended_pm_service,forecast_status,forecast_date,personal_email,personal_mobile,company_email_address,company_mobile,has_fpm,target_date',
        '2,DLR SAP,EDGAR R. RUGAS,9175060544,"Quezon City",A0E973,NBZ3904,"Avanza 1.5G MT - 2K-005","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,46183,edgar.rugas@example.com,09175060544,edgar.work@example.com,09181234567,Yes,46175',
        '3,DLR SAP,NO MOBILE CUSTOMER,,"Makati City",A0U997,NBZ7467,"Fortuner 4x2 2.4L V Dsl A/T WP - S6-005","35,000 KM CHECK-UP","40,000 KM CHECK-UP",Open,2026-07-04,no.mobile@example.com,,no.mobile.work@example.com,,No,2026-07-10',
    ]));

    try {
        $result = app(ForecastServiceCsvImporter::class)->import($path, $dealer->getKey());
    } finally {
        @unlink($path);
    }

    $service = Service::query()->where('customer_number', '2')->first();
    $noMobileService = Service::query()->where('customer_number', '3')->first();

    expect($result)->toBe([
        'imported' => 2,
        'skipped' => 0,
        'failed' => 0,
        'duplicates' => 0,
        'updated' => 0,
    ])
        ->and(Service::query()->count())->toBe(2)
        ->and($service)->not->toBeNull()
        ->and($service->dealer_id)->toBe($dealer->getKey())
        ->and($service->customer_number)->toBe('2')
        ->and($service->source)->toBe('DLR SAP (TMP GENERATED)')
        ->and($service->customer_full_name)->toBe('EDGAR R. RUGAS')
        ->and($service->customer_phone_number)->toBe('9175060544')
        ->and($service->customer_provider)->toBe('Globe')
        ->and($service->customer_address)->toBe('Quezon City')
        ->and($service->vehicle_cs_number)->toBe('A0E973')
        ->and($service->vehicle_plate_number)->toBe('NBZ3904')
        ->and($service->vehicle_model)->toBe('Avanza 1.5G MT - 2K-005')
        ->and($service->last_service_availed)->toBe('80,000 KM CHECK-UP')
        ->and($service->recommended_pm_service)->toBe('90,000 KM CHECK-UP')
        ->and($service->forecast_status)->toBe('open')
        ->and($service->forecast_appointment_date?->toDateString())->toBe(Carbon::create(1899, 12, 30)->addDays(46183)->toDateString())
        ->and($service->personal_email)->toBe('edgar.rugas@example.com')
        ->and($service->personal_mobile)->toBe('09175060544')
        ->and($service->company_email)->toBe('edgar.work@example.com')
        ->and($service->company_mobile)->toBe('09181234567')
        ->and($service->has_fpm)->toBeTrue()
        ->and($service->target_date?->toDateString())->toBe(Carbon::create(1899, 12, 30)->addDays(46175)->toDateString())
        ->and($noMobileService)->not->toBeNull()
        ->and($noMobileService->source)->toBe('DLR SAP (TMP GENERATED)')
        ->and($noMobileService->customer_phone_number)->toBeNull()
        ->and($noMobileService->customer_provider)->toBeNull()
        ->and($noMobileService->forecast_status)->toBe('no_contact_number');
});

test('forecast service csv importer normalizes equivalent source labels', function () {
    $path = tempnam(sys_get_temp_dir(), 'forecast-template-');

    file_put_contents($path, implode(PHP_EOL, [
        'Customer Information,,,,,Vehicle Information,,,,Service Information,,,,,,,,',
        'no,source,customer_name,mobile_number,address,cs_number,plate,model,last_service_availed,recommended_pm_service,forecast_status,forecast_date,personal_email,personal_mobile,company_email_address,company_mobile,has_fpm,target_date',
        '2,1. DLR SAP (TMP GENERATED),EDGAR R. RUGAS,9175060544,"Quezon City",A0E973,NBZ3904,"Avanza 1.5G MT","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,46183,edgar@example.com,09175060544,edgar.work@example.com,09181234567,Yes,46175',
        '3,DLR SAP (TMP GENERATED),MARIA CUSTOMER,9175060545,"Quezon City",B0E973,OBZ3904,"Vios","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,46183,maria@example.com,09175060545,maria.work@example.com,09181234568,Yes,46175',
        '4,2. Dealer Internal Forecast,JUAN CUSTOMER,9175060546,"Quezon City",C0E973,PBZ3904,"Hilux","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,46183,juan@example.com,09175060546,juan.work@example.com,09181234569,Yes,46175',
    ]));

    try {
        app(ForecastServiceCsvImporter::class)->import($path);
    } finally {
        @unlink($path);
    }

    expect(Service::query()->where('source', 'DLR SAP (TMP GENERATED)')->count())->toBe(2)
        ->and(Service::query()->where('source', 'Dealer Internal Forecast')->count())->toBe(1);
});

test('callable service scope excludes closed services and services without mobile numbers', function () {
    $callableService = Service::factory()->create([
        'customer_phone_number' => '09175060544',
        'forecast_status' => 'open',
    ]);
    $noMobileService = Service::factory()->create([
        'customer_phone_number' => null,
        'forecast_status' => 'open',
    ]);
    $closedService = Service::factory()->create([
        'customer_phone_number' => '09175060545',
        'forecast_status' => 'close_already_serviced_within_dealer',
    ]);

    expect(Service::query()->callable()->pluck('id')->all())
        ->toBe([$callableService->getKey()])
        ->not->toContain($noMobileService->getKey(), $closedService->getKey());
});

test('forecast service csv importer fails rows with missing required template values', function () {
    $path = tempnam(sys_get_temp_dir(), 'forecast-template-');

    file_put_contents($path, implode(PHP_EOL, [
        'Customer Information,,,,,Vehicle Information,,,,Service Information,,,,,,,,',
        'no,source,customer_name,mobile_number,address,cs_number,plate,model,last_service_availed,recommended_pm_service,forecast_status,forecast_date,personal_email,personal_mobile,company_email_address,company_mobile,has_fpm,target_date',
        ',DLR SAP,MISSING NO,9175060544,"Quezon City",A0E973,NBZ3904,"Avanza 1.5G MT","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,46183,,,,Yes,46175',
        '4,ONLINE,MISSING FORECAST DATE,9175060545,"Quezon City",A0E974,NBZ3905,"Avanza 1.5G MT","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,,,,,Yes,46175',
        '5,REFERRAL,MISSING TARGET DATE,9175060546,"Quezon City",A0E975,NBZ3906,"Avanza 1.5G MT","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,46183,,,,Yes,',
    ]));

    try {
        $result = app(ForecastServiceCsvImporter::class)->import($path);
    } finally {
        @unlink($path);
    }

    expect($result)->toBe([
        'imported' => 0,
        'skipped' => 0,
        'failed' => 3,
        'duplicates' => 0,
        'updated' => 0,
    ])
        ->and(Service::query()->count())->toBe(0);
});

test('forecast service csv importer updates existing duplicate services when dates change', function () {
    $existingService = Service::factory()->create([
        'customer_number' => '2',
        'source' => 'DLR SAP',
        'customer_full_name' => 'EDGAR R. RUGAS',
        'vehicle_cs_number' => 'A0E973',
        'vehicle_plate_number' => 'NBZ3904',
        'forecast_appointment_date' => '2026-07-01',
        'target_date' => '2026-07-05',
    ]);

    $path = tempnam(sys_get_temp_dir(), 'forecast-template-');

    file_put_contents($path, implode(PHP_EOL, [
        'Customer Information,,,,,Vehicle Information,,,,Service Information,,,,,,,,',
        'no,source,customer_name,mobile_number,address,cs_number,plate,model,last_service_availed,recommended_pm_service,forecast_status,forecast_date,personal_email,personal_mobile,company_email_address,company_mobile,has_fpm,target_date',
        '2,DLR SAP,EDGAR R. RUGAS,9175060544,"Quezon City",A0E973,NBZ3904,"Avanza 1.5G MT","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,46183,edgar@example.com,09175060544,edgar.work@example.com,09181234567,Yes,46175',
        '6,UNIQUE SOURCE,UNIQUE CUSTOMER,9175060545,"Quezon City",A0E976,NBZ3907,"Avanza 1.5G MT","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,46183,unique@example.com,09175060545,unique.work@example.com,09181234568,Yes,46175',
        '6,ANOTHER SOURCE,ANOTHER CUSTOMER,9175060546,"Quezon City",A0E977,NBZ3908,"Avanza 1.5G MT","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,46183,another@example.com,09175060546,another.work@example.com,09181234569,Yes,46175',
        '7,ANOTHER SOURCE,UNIQUE CUSTOMER,9175060547,"Quezon City",A0E978,NBZ3909,"Avanza 1.5G MT","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,46183,duplicate-name@example.com,09175060547,duplicate-name.work@example.com,09181234570,Yes,46175',
    ]));

    try {
        $result = app(ForecastServiceCsvImporter::class)->import($path);
    } finally {
        @unlink($path);
    }

    expect($result)->toBe([
        'imported' => 2,
        'skipped' => 0,
        'failed' => 1,
        'duplicates' => 1,
        'updated' => 1,
    ])
        ->and(Service::query()->count())->toBe(3)
        ->and($existingService->fresh()->forecast_appointment_date?->toDateString())->toBe(Carbon::create(1899, 12, 30)->addDays(46183)->toDateString())
        ->and($existingService->fresh()->target_date?->toDateString())->toBe(Carbon::create(1899, 12, 30)->addDays(46175)->toDateString())
        ->and($existingService->fresh()->personal_email)->toBe('edgar@example.com')
        ->and(Service::query()->where('customer_number', '6')->count())->toBe(1)
        ->and(Service::query()->where('customer_full_name', 'UNIQUE CUSTOMER')->count())->toBe(2);
});

test('forecast service csv importer skips unchanged existing duplicate services', function () {
    Service::factory()->create([
        'customer_number' => '2',
        'vehicle_cs_number' => 'A0E973',
        'vehicle_plate_number' => 'NBZ3904',
        'forecast_appointment_date' => Carbon::create(1899, 12, 30)->addDays(46183)->toDateString(),
        'target_date' => Carbon::create(1899, 12, 30)->addDays(46175)->toDateString(),
        'personal_email' => 'old@example.com',
    ]);

    $path = tempnam(sys_get_temp_dir(), 'forecast-template-');

    file_put_contents($path, implode(PHP_EOL, [
        'Customer Information,,,,,Vehicle Information,,,,Service Information,,,,,,,,',
        'no,source,customer_name,mobile_number,address,cs_number,plate,model,last_service_availed,recommended_pm_service,forecast_status,forecast_date,personal_email,personal_mobile,company_email_address,company_mobile,has_fpm,target_date',
        '2,DLR SAP,EDGAR R. RUGAS,9175060544,"Quezon City",A0E973,NBZ3904,"Avanza 1.5G MT","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,46183,new@example.com,09175060544,edgar.work@example.com,09181234567,Yes,46175',
    ]));

    try {
        $result = app(ForecastServiceCsvImporter::class)->import($path);
    } finally {
        @unlink($path);
    }

    expect($result)->toBe([
        'imported' => 0,
        'skipped' => 1,
        'failed' => 0,
        'duplicates' => 1,
        'updated' => 0,
    ])
        ->and(Service::query()->count())->toBe(1)
        ->and(Service::query()->first()?->personal_email)->toBe('old@example.com');
});

test('service bulk action distributes selected services across selected mras users', function () {
    Queue::fake();

    $mrasRole = Role::findOrCreate('Mras', 'web');
    $admin = User::factory()->create();
    $firstMras = User::factory()->create([
        'name' => 'Camille Lapuz',
    ]);
    $secondMras = User::factory()->create([
        'name' => 'Rona Solomon',
    ]);

    $firstMras->assignRole($mrasRole);
    $secondMras->assignRole($mrasRole);

    $services = Service::factory()->count(4)->create([
        'assigned_mras_id' => null,
        'assigned_date' => null,
    ]);

    $this->actingAs($admin);

    Livewire::test(ListServices::class)
        ->mountTableBulkAction('assignMras', $services)
        ->set('mountedActions.0.data.assigned_mras_ids', [$firstMras->getKey(), $secondMras->getKey()])
        ->callMountedTableBulkAction()
        ->assertHasNoTableBulkActionErrors();

    Queue::assertPushed(AssignMRASService::class);

    expect(Service::query()->where('assigned_mras_id', $firstMras->getKey())->count())->toBe(0)
        ->and(Service::query()->where('assigned_mras_id', $secondMras->getKey())->count())->toBe(0);
});

test('service admin can only assign services to mras users from their dealer', function () {
    $serviceAdminRole = Role::findOrCreate('Service Admin', 'web');
    $mrasRole = Role::findOrCreate('Mras', 'web');
    $dealer = Dealer::factory()->create();
    $otherDealer = Dealer::factory()->create();
    $serviceAdmin = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $serviceAdmin->assignRole($serviceAdminRole);
    $ownDealerMras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'name' => 'Camille Lapuz',
    ]);
    $ownDealerMras->assignRole($mrasRole);
    $otherDealerMras = User::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
        'name' => 'Rona Solomon',
    ]);
    $otherDealerMras->assignRole($mrasRole);
    $service = Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);

    $this->actingAs($serviceAdmin);
    Queue::fake();

    $mrasOptionsMethod = new ReflectionMethod(ServiceResource::class, 'getMrasOptionsForCurrentUser');
    $mrasOptionsMethod->setAccessible(true);
    $mrasOptions = $mrasOptionsMethod->invoke(null);

    expect($mrasOptions)
        ->toHaveKey($ownDealerMras->getKey())
        ->not->toHaveKey($otherDealerMras->getKey());

    Livewire::test(ListServices::class)
        ->mountTableBulkAction('assignMras', [$service])
        ->set('mountedActions.0.data.assigned_mras_ids', [$otherDealerMras->getKey()])
        ->callMountedTableBulkAction();

    expect($service->fresh()->assigned_mras_id)->toBeNull();
    Queue::assertNothingPushed();

    Livewire::test(ListServices::class)
        ->mountTableBulkAction('assignMras', [$service])
        ->set('mountedActions.0.data.assigned_mras_ids', [$ownDealerMras->getKey()])
        ->callMountedTableBulkAction();

    Queue::assertPushed(AssignMRASService::class);
    expect($service->fresh()->assigned_mras_id)->toBeNull();
});

test('mras users only see services assigned to them', function () {
    $mrasRole = Role::findOrCreate('Mras', 'web');
    $dealer = Dealer::factory()->create();
    $mras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $mras->assignRole($mrasRole);
    $otherMras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $otherMras->assignRole($mrasRole);

    $assignedService = Service::factory()->create([
        'assigned_mras_id' => $mras->getKey(),
        'customer_full_name' => 'Assigned MRAS Customer',
        'dealer_id' => $dealer->getKey(),
    ]);
    $otherAssignedService = Service::factory()->create([
        'assigned_mras_id' => $otherMras->getKey(),
        'customer_full_name' => 'Other MRAS Customer',
        'dealer_id' => $dealer->getKey(),
    ]);
    $unassignedService = Service::factory()->create([
        'assigned_mras_id' => null,
        'customer_full_name' => 'Unassigned Customer',
        'dealer_id' => $dealer->getKey(),
    ]);

    $this->actingAs($mras);

    Livewire::test(ListServices::class)
        ->assertCanSeeTableRecords([$assignedService])
        ->assertCanNotSeeTableRecords([$otherAssignedService, $unassignedService])
        ->assertCountTableRecords(1);
});

test('mras users export only their assigned services ordered by customer number', function () {
    $mrasRole = Role::findOrCreate('Mras', 'web');
    $dealer = Dealer::factory()->create();
    $otherDealer = Dealer::factory()->create();
    $mras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $otherMras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);

    $mras->assignRole($mrasRole);
    $otherMras->assignRole($mrasRole);

    Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'assigned_mras_id' => $otherMras->getKey(),
        'customer_number' => '2',
    ]);
    $tenthService = Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'assigned_mras_id' => $mras->getKey(),
        'customer_number' => '10',
    ]);
    Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'assigned_mras_id' => null,
        'customer_number' => '1',
    ]);
    Service::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
        'customer_number' => '3',
    ]);

    $this->actingAs($mras);

    $method = new ReflectionMethod(ServiceResource::class, 'getForecastServicesExportQuery');
    $method->setAccessible(true);
    $query = $method->invoke(null, [
        'forecast_status' => 'all',
        'has_fpm' => 'all',
    ]);

    expect($query->pluck('id')->all())->toBe([
        $tenthService->getKey(),
    ]);
});

test('mras users only have their own mras option and forecast date export field', function () {
    $mrasRole = Role::findOrCreate('Mras', 'web');
    $dealer = Dealer::factory()->create();
    $mras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'name' => 'Current MRAS',
    ]);
    $otherMras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'name' => 'Other MRAS',
    ]);

    $mras->assignRole($mrasRole);
    $otherMras->assignRole($mrasRole);

    $this->actingAs($mras);

    $mrasOptionsMethod = new ReflectionMethod(ServiceResource::class, 'getMrasOptionsForExport');
    $mrasOptionsMethod->setAccessible(true);
    $dateFieldOptionsMethod = new ReflectionMethod(ServiceResource::class, 'getExportDateFieldOptions');
    $dateFieldOptionsMethod->setAccessible(true);
    $defaultDateFieldMethod = new ReflectionMethod(ServiceResource::class, 'getDefaultExportDateField');
    $defaultDateFieldMethod->setAccessible(true);

    expect($mrasOptionsMethod->invoke(null))->toBe([
        $mras->getKey() => 'Current MRAS',
    ])
        ->and($dateFieldOptionsMethod->invoke(null))->toBe([
            'forecast_appointment_date' => 'By Forecast date',
        ])
        ->and($defaultDateFieldMethod->invoke(null))->toBe('forecast_appointment_date');
});

test('service admins export forecast services filtered to their dealer and selected mras', function () {
    $serviceAdminRole = Role::findOrCreate('Service Admin', 'web');
    $mrasRole = Role::findOrCreate('Mras', 'web');
    $dealer = Dealer::factory()->create();
    $otherDealer = Dealer::factory()->create();
    $serviceAdmin = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $mras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $otherMras = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);

    $serviceAdmin->assignRole($serviceAdminRole);
    $mras->assignRole($mrasRole);
    $otherMras->assignRole($mrasRole);

    $matchingService = Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'assigned_mras_id' => $mras->getKey(),
        'customer_number' => '5',
        'forecast_status' => 'open',
        'has_fpm' => true,
        'created_at' => '2026-07-02 10:00:00',
    ]);
    Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'assigned_mras_id' => $otherMras->getKey(),
        'customer_number' => '6',
        'forecast_status' => 'open',
        'has_fpm' => true,
        'created_at' => '2026-07-02 10:00:00',
    ]);
    Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'assigned_mras_id' => $mras->getKey(),
        'customer_number' => '7',
        'forecast_status' => 'no_contact_number',
        'has_fpm' => true,
        'created_at' => '2026-07-02 10:00:00',
    ]);
    Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'assigned_mras_id' => $mras->getKey(),
        'customer_number' => '8',
        'forecast_status' => 'open',
        'has_fpm' => false,
        'created_at' => '2026-07-02 10:00:00',
    ]);
    Service::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
        'assigned_mras_id' => $mras->getKey(),
        'customer_number' => '9',
        'forecast_status' => 'open',
        'has_fpm' => true,
        'created_at' => '2026-07-02 10:00:00',
    ]);

    $this->actingAs($serviceAdmin);

    $method = new ReflectionMethod(ServiceResource::class, 'getForecastServicesExportQuery');
    $method->setAccessible(true);
    $query = $method->invoke(null, [
        'forecast_status' => 'open',
        'has_fpm' => '1',
        'selected_mras_id' => $mras->getKey(),
        'date_field' => 'created_at',
        'quick_range' => 'custom',
        'start_date' => '2026-07-02',
        'end_date' => '2026-07-02',
    ]);

    expect($query->pluck('id')->all())->toBe([$matchingService->getKey()]);
});

test('export forecast services date range can filter by assigned date', function () {
    $serviceAdminRole = Role::findOrCreate('Service Admin', 'web');
    $dealer = Dealer::factory()->create();
    $serviceAdmin = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $serviceAdmin->assignRole($serviceAdminRole);

    $matchingService = Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'customer_number' => '1',
        'assigned_date' => '2026-07-02 09:00:00',
        'created_at' => '2026-06-01 09:00:00',
        'forecast_appointment_date' => '2026-08-01',
    ]);
    Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'customer_number' => '2',
        'assigned_date' => '2026-07-03 09:00:00',
        'created_at' => '2026-07-02 09:00:00',
        'forecast_appointment_date' => '2026-07-02',
    ]);

    $this->actingAs($serviceAdmin);

    $method = new ReflectionMethod(ServiceResource::class, 'getForecastServicesExportQuery');
    $method->setAccessible(true);
    $query = $method->invoke(null, [
        'forecast_status' => 'all',
        'has_fpm' => 'all',
        'date_field' => 'assigned_date',
        'quick_range' => 'custom',
        'start_date' => '2026-07-02',
        'end_date' => '2026-07-02',
    ]);

    expect($query->pluck('id')->all())->toBe([$matchingService->getKey()]);
});

test('forecast service export row follows the sample export columns', function () {
    $service = Service::factory()->create([
        'customer_number' => '44',
        'source' => 'DLR SAP',
        'customer_full_name' => 'EDGAR R. RUGAS',
        'customer_phone_number' => '9175060544',
        'customer_address' => 'Quezon City',
        'vehicle_cs_number' => 'A0E973',
        'vehicle_plate_number' => 'NBZ3904',
        'vehicle_model' => 'Avanza 1.5G MT',
        'last_service_availed' => '80,000 KM CHECK-UP',
        'recommended_pm_service' => '90,000 KM CHECK-UP',
        'forecast_status' => 'open',
        'forecast_appointment_date' => '2026-07-04',
        'personal_email' => 'edgar@example.com',
        'personal_mobile' => '09175060544',
        'company_email' => 'edgar.work@example.com',
        'company_mobile' => '09181234567',
        'target_date' => '2026-07-10',
        'has_fpm' => true,
    ]);
    $firstCategory = Category::factory()->create([
        'name' => 'Confirmed schedule',
        'status' => 'successful',
    ]);
    $secondCategory = Category::factory()->create([
        'name' => 'Call back requested',
        'status' => 'called',
    ]);

    ServiceCallAttempt::factory()->create([
        'service_id' => $service->getKey(),
        'attempt' => 1,
        'call_result' => 'successful',
        'category_id' => $firstCategory->getKey(),
        'call_back_or_schedule_date' => '2026-07-05',
        'remarks' => 'First remarks',
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $service->getKey(),
        'attempt' => 2,
        'call_result' => 'called',
        'category_id' => $secondCategory->getKey(),
        'call_back_or_schedule_date' => '2026-07-06',
        'remarks' => 'Latest remarks',
    ]);

    $service->load('callAttempts.subResultCategory');
    $method = new ReflectionMethod(ServiceResource::class, 'getForecastServiceExportRow');
    $method->setAccessible(true);

    expect($method->invoke(null, $service))->toBe([
        '44',
        'DLR SAP',
        'EDGAR R. RUGAS',
        '9175060544',
        'Quezon City',
        'A0E973',
        'NBZ3904',
        'Avanza 1.5G MT',
        '80,000 KM CHECK-UP',
        '90,000 KM CHECK-UP',
        'Open',
        '2026-07-04',
        'edgar@example.com',
        '09175060544',
        'edgar.work@example.com',
        '09181234567',
        '2026-07-10',
        'Yes',
        'successful',
        'Confirmed schedule',
        '2026-07-05',
        'called',
        'Call back requested',
        '2026-07-06',
        null,
        null,
        null,
        'called',
        'Call back requested',
        '2026-07-06',
        'Latest remarks',
    ]);
});

test('service resource view page renders quick action details', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('Mras', 'web'));

    $service = Service::factory()->create([
        'assigned_mras_id' => $user->getKey(),
        'customer_number' => '7',
        'customer_full_name' => 'REYNALDO SAN JOSE LUCAS',
        'customer_provider' => 'Smart',
        'customer_phone_number' => '09188919976',
        'vehicle_model' => 'Innova 2.8 G Diesel A/T WP - CD-015',
        'vehicle_plate_number' => 'NCC1601',
        'last_service_availed' => '70,000KM',
        'has_fpm' => true,
    ]);

    Service::factory()->create([
        'assigned_mras_id' => $user->getKey(),
        'customer_number' => '8',
        'customer_full_name' => 'ANALIZA C. VILLANUEVA',
    ]);

    $this->actingAs($user)
        ->get(ServiceResource::getUrl('view', ['record' => $service]))
        ->assertOk()
        ->assertSee('Quick Action')
        ->assertSee('Mark as Arrived')
        ->assertSee('Start Calling')
        ->assertSee('Next: ANALIZA C. VILLANUEVA')
        ->assertSee('this.seconds = 0;', false)
        ->assertSee('await $wire.startCurrentCallAttempt()', false)
        ->assertSee('await $wire.finalizeCurrentCallAttempt()', false)
        ->assertSee('this.running || this.blocked', false)
        ->assertSee('x-bind:disabled="blocked"', false)
        ->assertSee('x-bind:disabled="! canEndCall"', false)
        ->assertSee('Fill up the pending result before ending the active call.')
        ->assertSee('Finish the active call before starting another service.')
        ->assertSee('service-active-call')
        ->assertSee('x-show="blocked"', false)
        ->assertSee('x-bind:href="activeCallUrl"', false)
        ->assertSee('activeCallState:', false)
        ->assertSee("'__SERVICE_RECORD_KEY__', encodeURIComponent(serviceRecordKey)", false)
        ->assertSee('Plate Number')
        ->assertSee('Customer edit')
        ->assertSee('Vehicle edit')
        ->assertSee('Service edit')
        ->assertSee('Has FPM')
        ->assertSee('Yes')
        ->assertSee('NCC1601');
});

test('service information action updates service details', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create([
        'recommended_pm_service' => '10,000 KM CHECK-UP',
        'last_service_availed' => '5,000 KM CHECK-UP',
        'forecast_status' => 'open',
        'forecast_appointment_date' => '2026-07-04',
        'target_date' => '2026-07-10',
    ]);

    $this->actingAs($user);

    $component = Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ]);

    $method = new ReflectionMethod(ViewService::class, 'updateServiceInformation');
    $method->setAccessible(true);
    $method->invoke($component->instance(), [
        'recommended_pm_service' => '20,000 KM CHECK-UP',
        'last_service_availed' => '10,000 KM CHECK-UP',
        'forecast_status' => 'close_already_serviced_within_dealer',
        'forecast_appointment_date' => '2026-07-15',
        'target_date' => '2026-07-20',
        'personal_email' => 'customer@example.com',
        'personal_mobile' => '+639171234567',
        'company_email' => 'company@example.com',
        'company_mobile' => '+639181234567',
    ]);

    $service->refresh();

    expect($service->recommended_pm_service)->toBe('20,000 KM CHECK-UP')
        ->and($service->last_service_availed)->toBe('10,000 KM CHECK-UP')
        ->and($service->forecast_status)->toBe('close_already_serviced_within_dealer')
        ->and($service->forecast_appointment_date?->toDateString())->toBe('2026-07-15')
        ->and($service->target_date?->toDateString())->toBe('2026-07-20')
        ->and($service->personal_email)->toBe('customer@example.com')
        ->and($service->personal_mobile)->toBe('+639171234567')
        ->and($service->company_email)->toBe('company@example.com')
        ->and($service->company_mobile)->toBe('+639181234567');
});

test('customer information action updates customer details', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create([
        'customer_number' => 'CUST-0001',
        'customer_full_name' => 'Original Customer',
        'customer_provider' => 'Smart',
        'customer_phone_number' => '09188919976',
        'customer_address' => 'Old Address',
    ]);

    $this->actingAs($user);

    $component = Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ]);

    $method = new ReflectionMethod(ViewService::class, 'updateCustomerInformation');
    $method->setAccessible(true);
    $method->invoke($component->instance(), [
        'customer_number' => 'CUST-6967',
        'customer_full_name' => 'Mr. Everardo Kerluke',
        'customer_phone_number' => '09171234567',
        'customer_address' => '250 Klein Square Apt. 235 Lake Mosheland, SC 86993-0763',
    ]);

    $service->refresh();

    expect($service->customer_number)->toBe('CUST-6967')
        ->and($service->customer_full_name)->toBe('Mr. Everardo Kerluke')
        ->and($service->customer_provider)->toBe('Globe')
        ->and($service->customer_phone_number)->toBe('09171234567')
        ->and($service->customer_address)->toBe('250 Klein Square Apt. 235 Lake Mosheland, SC 86993-0763');
});

test('vehicle information action updates vehicle details', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create([
        'vehicle_model' => 'Old Model',
        'vehicle_cs_number' => 'OLD123',
        'vehicle_plate_number' => 'OLD0001',
        'vehicle_mileage' => 1000,
    ]);

    $this->actingAs($user);

    $component = Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ]);

    $method = new ReflectionMethod(ViewService::class, 'updateVehicleInformation');
    $method->setAccessible(true);
    $method->invoke($component->instance(), [
        'vehicle_model' => 'Vios 1.3 XLE CVT',
        'vehicle_cs_number' => 'CL5411',
        'vehicle_plate_number' => 'BZZ0237',
        'vehicle_mileage' => 25674,
    ]);

    $service->refresh();

    expect($service->vehicle_model)->toBe('Vios 1.3 XLE CVT')
        ->and($service->vehicle_cs_number)->toBe('CL5411')
        ->and($service->vehicle_plate_number)->toBe('BZZ0237')
        ->and($service->vehicle_mileage)->toBe(25674);
});

test('service forecast status options match the service edit choices', function () {
    $method = new ReflectionMethod(ServiceResource::class, 'getForecastStatusOptions');
    $method->setAccessible(true);

    expect($method->invoke(null))->toBe([
        'open' => 'Open',
        'close_already_serviced_within_dealer' => 'Close (Already serviced within dealer)',
        'cancel_serviced_in_other_dealer' => 'Cancel (Serviced in other dealer)',
        'invalid_contact_number' => 'Invalid Contact Number',
        'no_contact_number' => 'No Contact Number',
        'all' => 'All',
    ]);
});

test('mras users can mark a service as arrived', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('Mras', 'web'));
    $service = Service::factory()->create([
        'assigned_mras_id' => $user->getKey(),
        'forecast_status' => 'open',
    ]);

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->assertActionVisible('markAsArrived')
        ->callAction('markAsArrived');

    expect($service->fresh()->forecast_status)->toBe('arrived');
});

test('non mras users cannot mark a service as arrived', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create([
        'forecast_status' => 'open',
    ]);

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->assertActionHidden('markAsArrived');
});

test('mras users cannot mark no contact number services as arrived', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('Mras', 'web'));
    $service = Service::factory()->create([
        'assigned_mras_id' => $user->getKey(),
        'forecast_status' => 'no_contact_number',
        'customer_phone_number' => null,
    ]);

    $this->actingAs($user);

    Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])
        ->assertActionHidden('markAsArrived');
});

test('service resource view page uses full content width', function () {
    $user = User::factory()->create();
    $service = Service::factory()->create();

    $this->actingAs($user);

    $page = Livewire::test(ViewService::class, [
        'record' => $service->getRouteKey(),
    ])->instance();

    expect($page->getMaxContentWidth())->toBe(Width::Full);
});
