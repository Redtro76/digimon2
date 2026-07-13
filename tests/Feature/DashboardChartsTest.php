<?php

use App\Filament\Widgets\CalledCustomersPerDealerChart;
use App\Filament\Widgets\CalledCustomersPerMrasChart;
use App\Filament\Widgets\ForecastCallsBookingPerformanceChart;
use App\Filament\Widgets\GeneratedForecastChart;
use App\Filament\Widgets\MrasMonthlyCallsChart;
use App\Filament\Widgets\MrasPerformanceMetricsChart;
use App\Filament\Widgets\MrasServicePerformanceChart;
use App\Filament\Widgets\UnsuccessfulBookingReasonChart;
use App\Filament\Widgets\UnsuccessfulCallReasonChart;
use App\Filament\Widgets\UserActivityFeedWidget;
use App\Models\Category;
use App\Models\Dealer;
use App\Models\Service;
use App\Models\ServiceCallAttempt;
use App\Models\User;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;

function chartDataFor(object $widget): array
{
    $method = new ReflectionMethod($widget, 'getOptions');
    $method->setAccessible(true);

    $options = $method->invoke($widget);

    return array_combine(
        $options['labels'],
        $options['series'],
    );
}

function barChartSeriesDataFor(object $widget): array
{
    $method = new ReflectionMethod($widget, 'getOptions');
    $method->setAccessible(true);

    $options = $method->invoke($widget);

    return [
        'chart' => $options['chart'],
        'categories' => $options['xaxis']['categories'],
        'series' => collect($options['series'])
            ->mapWithKeys(fn (array $series): array => [$series['name'] => $series['data']])
            ->all(),
        'colors' => $options['colors'],
        'dataLabels' => $options['dataLabels'],
        'barDataLabels' => $options['plotOptions']['bar']['dataLabels'] ?? null,
    ];
}

function chartExtraJsFor(object $widget): string
{
    $method = new ReflectionMethod($widget, 'extraJsOptions');
    $method->setAccessible(true);

    return (string) $method->invoke($widget);
}

test('dashboard chart widgets aggregate forecast and call reason data', function () {
    Service::factory()->count(2)->create();
    Service::factory()->create([
        'source' => 'Dealer Internal Forecast',
    ]);

    $noAnswer = Category::factory()->create([
        'name' => 'Call No Answer (Ringing Only)',
        'status' => 'unsuccessful',
    ]);
    $phoneBusy = Category::factory()->create([
        'name' => 'Phone Busy',
        'status' => 'unsuccessful',
    ]);

    ServiceCallAttempt::factory()->count(2)->create([
        'service_id' => Service::factory(['source' => 'Dealer Internal Forecast']),
        'call_result' => 'unsuccessful',
        'category_id' => $noAnswer->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => Service::factory(['source' => 'Dealer Internal Forecast']),
        'call_result' => 'unsuccessful',
        'category_id' => $phoneBusy->getKey(),
    ]);

    $tooEarly = Category::factory()->create([
        'name' => 'Prefer to Call - Too Early',
        'status' => 'successful',
    ]);
    $booked = Category::factory()->create([
        'name' => 'Booked for Appointment',
        'status' => 'successful',
    ]);

    ServiceCallAttempt::factory()->count(3)->create([
        'service_id' => Service::factory(['source' => 'Dealer Internal Forecast']),
        'call_result' => 'successful',
        'category_id' => $tooEarly->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => Service::factory(['source' => 'Dealer Internal Forecast']),
        'call_result' => 'successful',
        'category_id' => $booked->getKey(),
    ]);

    expect(chartDataFor(new GeneratedForecastChart))->toMatchArray([
        'DLR SAP (TMP GENERATED)' => 2,
    ])
        ->not->toHaveKey('Dealer Internal Forecast')
        ->and(chartDataFor(new UnsuccessfulCallReasonChart))->toMatchArray([
            'Call No Answer (Ringing Only)' => 2,
            'Phone Busy' => 1,
        ])
        ->and(chartDataFor(new UnsuccessfulBookingReasonChart))->toMatchArray([
            'Prefer to Call - Too Early' => 3,
        ])
        ->not->toHaveKey('Booked for Appointment');
});

test('admin dashboard renders the chart widgets', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Your Dashboard')
        ->assertSee('Amazing Morning')
        ->assertSee('Filter')
        ->assertDontSee('Apply Filter')
        ->assertSee('Forecast, Calls, and Booking Performance')
        ->assertSee('Generated Forecast')
        ->assertSee('Per Dealer')
        ->assertSee('Reason for Unsuccessful Call')
        ->assertSee('Reason For Unsuccessful Booking')
        ->assertDontSee('Welcome')
        ->assertDontSee('Documentation')
        ->assertDontSee('Per MRAS')
        ->assertDontSee('Performance Metrics')
        ->assertDontSee('Per MRAS Called Statistics & Assigned');
});

test('forecast calls and booking performance chart maps each bar to the correct metrics', function () {
    Carbon::setTestNow('2026-06-27 10:00:00');

    $booked = Category::factory()->create([
        'name' => 'Booked for Appointment',
        'status' => 'successful',
    ]);
    $tooEarly = Category::factory()->create([
        'name' => 'Too Early',
        'status' => 'successful',
    ]);
    $noAnswer = Category::factory()->create([
        'name' => 'Call No Answer (Ringing Only)',
        'status' => 'unsuccessful',
    ]);

    $dlrServices = Service::factory()->count(3)->create([
        'source' => 'DLR SAP (TMP GENERATED)',
        'created_at' => now(),
    ]);
    $dealerServices = Service::factory()->count(2)->create([
        'source' => 'Dealer Internal Forecast',
        'created_at' => now(),
    ]);

    Service::factory()->create([
        'source' => 'DLR SAP (TMP GENERATED)',
        'created_at' => Carbon::parse('2026-05-15 10:00:00'),
    ]);
    Service::factory()->count(2)->create([
        'source' => 'Walk-in',
        'forecast_status' => 'arrived',
        'created_at' => now(),
    ]);

    ServiceCallAttempt::factory()->create([
        'service_id' => $dlrServices[0]->getKey(),
        'start_call_date' => now(),
        'call_result' => 'successful',
        'category_id' => $booked->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $dlrServices[1]->getKey(),
        'start_call_date' => now(),
        'call_result' => 'successful',
        'category_id' => $tooEarly->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $dlrServices[2]->getKey(),
        'start_call_date' => now(),
        'call_result' => 'unsuccessful',
        'category_id' => $noAnswer->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $dealerServices[0]->getKey(),
        'start_call_date' => now(),
        'call_result' => 'successful',
        'category_id' => $booked->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $dealerServices[1]->getKey(),
        'start_call_date' => Carbon::parse('2026-05-15 10:00:00'),
        'call_result' => 'successful',
        'category_id' => $booked->getKey(),
    ]);

    $chartData = barChartSeriesDataFor(new ForecastCallsBookingPerformanceChart);

    expect($chartData['categories'])->toBe([
        'General Forecast',
        'MRS Target',
        'Call Attempt',
        'Successful Calls',
        'MRS Booked',
        'MRS Show-Up',
    ])
        ->and($chartData['series'])->toMatchArray([
            'DLR SAP (TMP GENERATED)' => [3, 0, 0, 0, 0, 0],
            'Dealer Internal Forecast' => [2, 0, 0, 0, 0, 0],
            'MRS Target' => [0, 5, 0, 0, 0, 0],
            'Called Attempt' => [0, 0, 4, 0, 0, 0],
            'Target Remaining' => [0, 0, 1, 0, 0, 0],
            'Customer Successfully Called' => [0, 0, 0, 3, 0, 0],
            'Customer Unsuccessful Called' => [0, 0, 0, 1, 0, 0],
            'Booked for Appointment' => [0, 0, 0, 0, 2, 0],
            'Unsuccessful Appointment' => [0, 0, 0, 0, 1, 0],
            'MRS Show-Up' => [0, 0, 0, 0, 0, 2],
        ])
        ->and($chartData['chart']['stacked'])->toBeTrue()
        ->and((new ForecastCallsBookingPerformanceChart)->getColumnSpan())->toBe('full');
});

test('service admin dashboard charts only aggregate services from their dealer', function () {
    $serviceAdminRole = Role::findOrCreate('Service Admin', 'web');
    $dealer = Dealer::factory()->create();
    $otherDealer = Dealer::factory()->create();
    $serviceAdmin = User::factory()->create([
        'dealer_id' => $dealer->getKey(),
    ]);
    $serviceAdmin->assignRole($serviceAdminRole);

    $booked = Category::factory()->create([
        'name' => 'Booked for Appointment',
        'status' => 'successful',
    ]);
    $noAnswer = Category::factory()->create([
        'name' => 'Call No Answer (Ringing Only)',
        'status' => 'unsuccessful',
    ]);

    $generatedService = Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'source' => 'DLR SAP (TMP GENERATED)',
        'created_at' => now(),
    ]);
    $dealerForecastService = Service::factory()->create([
        'dealer_id' => $dealer->getKey(),
        'source' => 'Dealer Internal Forecast',
        'created_at' => now(),
    ]);
    $otherDealerGeneratedService = Service::factory()->create([
        'dealer_id' => $otherDealer->getKey(),
        'source' => 'DLR SAP (TMP GENERATED)',
        'created_at' => now(),
    ]);

    ServiceCallAttempt::factory()->create([
        'service_id' => $generatedService->getKey(),
        'start_call_date' => now(),
        'call_result' => 'successful',
        'category_id' => $booked->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $dealerForecastService->getKey(),
        'start_call_date' => now(),
        'call_result' => 'unsuccessful',
        'category_id' => $noAnswer->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $otherDealerGeneratedService->getKey(),
        'start_call_date' => now(),
        'call_result' => 'unsuccessful',
        'category_id' => $noAnswer->getKey(),
    ]);

    $this->actingAs($serviceAdmin);

    expect(chartDataFor(new GeneratedForecastChart))->toMatchArray([
        'DLR SAP (TMP GENERATED)' => 1,
    ])
        ->and(chartDataFor(new UnsuccessfulCallReasonChart))->toMatchArray([
            'Call No Answer (Ringing Only)' => 1,
        ])
        ->and(barChartSeriesDataFor(new ForecastCallsBookingPerformanceChart)['series'])->toMatchArray([
            'DLR SAP (TMP GENERATED)' => [1, 0, 0, 0, 0, 0],
            'Dealer Internal Forecast' => [1, 0, 0, 0, 0, 0],
            'MRS Target' => [0, 2, 0, 0, 0, 0],
            'Called Attempt' => [0, 0, 2, 0, 0, 0],
            'Target Remaining' => [0, 0, 0, 0, 0, 0],
            'Customer Successfully Called' => [0, 0, 0, 1, 0, 0],
            'Customer Unsuccessful Called' => [0, 0, 0, 1, 0, 0],
            'Booked for Appointment' => [0, 0, 0, 0, 1, 0],
            'Unsuccessful Appointment' => [0, 0, 0, 0, 0, 0],
            'MRS Show-Up' => [0, 0, 0, 0, 0, 0],
        ]);
});

test('mras dashboard forecast charts count imported prefixed source values', function () {
    Carbon::setTestNow('2026-07-06 10:00:00');

    $mras = User::factory()->create();
    $mras->assignRole(Role::findOrCreate('Mras', 'web'));

    Service::factory()->create([
        'assigned_mras_id' => $mras->getKey(),
        'source' => '1. DLR SAP (TMP GENERATED)',
        'created_at' => now(),
    ]);
    Service::factory()->create([
        'assigned_mras_id' => $mras->getKey(),
        'source' => '2. Dealer Internal Forecast',
        'created_at' => now(),
    ]);

    $this->actingAs($mras);

    expect(chartDataFor(new GeneratedForecastChart))->toMatchArray([
        'DLR SAP (TMP GENERATED)' => 1,
    ])
        ->and(barChartSeriesDataFor(new ForecastCallsBookingPerformanceChart)['series'])->toMatchArray([
            'DLR SAP (TMP GENERATED)' => [1, 0, 0, 0, 0, 0],
            'Dealer Internal Forecast' => [1, 0, 0, 0, 0, 0],
            'MRS Target' => [0, 2, 0, 0, 0, 0],
            'Target Remaining' => [0, 0, 2, 0, 0, 0],
        ]);
});

test('per dealer chart counts distinct called customers by dealer', function () {
    $tne = Dealer::factory()->create(['acronym' => 'TNE']);
    $tnesc = Dealer::factory()->create(['acronym' => 'TNESC']);
    $serviceDealer = Dealer::factory()->create(['acronym' => 'SERVICE']);

    $tneMras = User::factory()->create([
        'dealer_id' => $tne->getKey(),
    ]);
    $tnescMras = User::factory()->create([
        'dealer_id' => $tnesc->getKey(),
    ]);

    $calledServices = Service::factory()->count(3)->create([
        'dealer_id' => $serviceDealer->getKey(),
    ]);

    ServiceCallAttempt::factory()->create([
        'service_id' => $calledServices[0]->getKey(),
        'mras_user_id' => $tneMras->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $calledServices[0]->getKey(),
        'mras_user_id' => $tneMras->getKey(),
        'attempt' => 2,
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $calledServices[1]->getKey(),
        'mras_user_id' => $tneMras->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $calledServices[2]->getKey(),
        'mras_user_id' => $tnescMras->getKey(),
    ]);

    $chartData = barChartSeriesDataFor(new CalledCustomersPerDealerChart);

    expect($chartData['categories'])->toBe([
        'TNE',
        'TNESC',
    ])
        ->and($chartData['series'])->toMatchArray([
            'Called Customers' => [2, 1],
        ])
        ->and($chartData['dataLabels']['enabled'])->toBeTrue()
        ->and($chartData['barDataLabels']['position'])->toBe('center');
});

test('per mras chart counts distinct called customers per mras', function () {
    $mrasRole = Role::findOrCreate('Mras', 'web');
    $camille = User::factory()->create(['name' => 'Camille Lapuz']);
    $gaychel = User::factory()->create(['name' => 'Gaychel Gregorio']);
    $regularUser = User::factory()->create(['name' => 'Regular User']);

    $camille->assignRole($mrasRole);
    $gaychel->assignRole($mrasRole);

    $camilleCalledServices = Service::factory()->count(2)->create();
    $gaychelCalledService = Service::factory()->create();

    ServiceCallAttempt::factory()->create([
        'service_id' => $camilleCalledServices[0]->getKey(),
        'mras_user_id' => $camille->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $camilleCalledServices[0]->getKey(),
        'mras_user_id' => $camille->getKey(),
        'attempt' => 2,
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $camilleCalledServices[1]->getKey(),
        'mras_user_id' => $camille->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $gaychelCalledService->getKey(),
        'mras_user_id' => $gaychel->getKey(),
    ]);
    ServiceCallAttempt::factory()->create([
        'mras_user_id' => $regularUser->getKey(),
    ]);

    expect(chartDataFor(new CalledCustomersPerMrasChart))->toMatchArray([
        'Camille Lapuz' => 2,
        'Gaychel Gregorio' => 1,
    ])->not->toHaveKey('Regular User');
});

test('mras service performance chart compares assigned and called metrics per mras', function () {
    Carbon::setTestNow('2026-06-27 10:00:00');

    $mrasRole = Role::findOrCreate('Mras', 'web');
    $camille = User::factory()->create(['name' => 'Camille Lapuz']);
    $gaychel = User::factory()->create(['name' => 'Gaychel Gregorio']);
    $regularUser = User::factory()->create(['name' => 'Regular User']);

    $camille->assignRole($mrasRole);
    $gaychel->assignRole($mrasRole);

    $camilleServices = Service::factory()->count(3)->create([
        'assigned_mras_id' => $camille->getKey(),
        'assigned_date' => now(),
    ]);
    Service::factory()->create([
        'assigned_mras_id' => $gaychel->getKey(),
        'assigned_date' => now(),
    ]);
    Service::factory()->create([
        'assigned_mras_id' => $regularUser->getKey(),
        'assigned_date' => now(),
    ]);

    ServiceCallAttempt::factory()->create([
        'service_id' => $camilleServices[0]->getKey(),
        'mras_user_id' => $camille->getKey(),
        'start_call_date' => now()->copy()->subSeconds(60),
        'end_call_date' => now(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $camilleServices[1]->getKey(),
        'mras_user_id' => $camille->getKey(),
        'start_call_date' => now()->copy()->subSeconds(120),
        'end_call_date' => now(),
    ]);

    $chartData = barChartSeriesDataFor(new MrasServicePerformanceChart);

    expect($chartData['categories'])->toBe([
        'Camille Lapuz (66.7%)',
        'Gaychel Gregorio (0%)',
    ])
        ->and($chartData['series'])->toMatchArray([
            'Called Customer' => [2, 0],
            'Assigned' => [3, 1],
        ])
        ->and($chartData['chart']['stacked'])->toBeTrue()
        ->and($chartData['colors'])->toBe(['#8B5CF6', '#10B981'])
        ->and($chartData['dataLabels']['enabled'])->toBeTrue()
        ->and($chartData['barDataLabels']['position'])->toBe('top');
});

test('mras performance metrics chart compares call duration and remaining customers per mras', function () {
    Carbon::setTestNow('2026-06-27 10:00:00');

    $mrasRole = Role::findOrCreate('Mras', 'web');
    $camille = User::factory()->create(['name' => 'Camille Lapuz']);
    $gaychel = User::factory()->create(['name' => 'Gaychel Gregorio']);
    $regularUser = User::factory()->create(['name' => 'Regular User']);

    $camille->assignRole($mrasRole);
    $gaychel->assignRole($mrasRole);

    $camilleServices = Service::factory()->count(3)->create([
        'assigned_mras_id' => $camille->getKey(),
        'assigned_date' => now(),
    ]);
    Service::factory()->create([
        'assigned_mras_id' => $gaychel->getKey(),
        'assigned_date' => now(),
    ]);
    Service::factory()->create([
        'assigned_mras_id' => $regularUser->getKey(),
        'assigned_date' => now(),
    ]);

    ServiceCallAttempt::factory()->create([
        'service_id' => $camilleServices[0]->getKey(),
        'mras_user_id' => $camille->getKey(),
        'start_call_date' => now()->copy()->subSeconds(60),
        'end_call_date' => now(),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $camilleServices[1]->getKey(),
        'mras_user_id' => $camille->getKey(),
        'start_call_date' => now()->copy()->subSeconds(120),
        'end_call_date' => now(),
    ]);

    $widget = new MrasPerformanceMetricsChart;
    $chartData = barChartSeriesDataFor($widget);
    $extraJs = chartExtraJsFor($widget);
    $dataLabelsJs = explode('tooltip:', $extraJs)[0];

    expect($chartData['categories'])->toBe([
        'Camille Lapuz',
        'Gaychel Gregorio',
    ])
        ->and($chartData['series'])->toMatchArray([
            'Called Customer' => [2, 0],
            'Calling Average (seconds)' => [90, 0],
            'Overall Called (seconds)' => [180, 0],
            'Overall Remaining Customer' => [1, 1],
        ])
        ->and($chartData['colors'])->toBe(['#10B981', '#F59E0B', '#3B82F6', '#EF4444'])
        ->and($chartData['dataLabels']['enabled'])->toBeTrue()
        ->and($dataLabelsJs)
        ->toContain('dataLabels')
        ->toContain('return Math.round(val)')
        ->not->toContain('formatDuration')
        ->not->toContain('customers')
        ->and($extraJs)
        ->toContain('formatDuration')
        ->toContain('[1, 2].includes(opt.seriesIndex)')
        ->toContain('formatCustomers')
        ->toContain('customers');
});

test('mras service performance chart applies dashboard date filters', function () {
    Carbon::setTestNow('2026-06-27 10:00:00');

    $mrasRole = Role::findOrCreate('Mras', 'web');
    $camille = User::factory()->create(['name' => 'Camille Lapuz']);
    $camille->assignRole($mrasRole);

    $inRangeService = Service::factory()->create([
        'assigned_mras_id' => $camille->getKey(),
        'assigned_date' => Carbon::parse('2026-06-15 09:00:00'),
    ]);
    $outOfRangeService = Service::factory()->create([
        'assigned_mras_id' => $camille->getKey(),
        'assigned_date' => Carbon::parse('2026-05-15 09:00:00'),
    ]);

    ServiceCallAttempt::factory()->create([
        'service_id' => $inRangeService->getKey(),
        'mras_user_id' => $camille->getKey(),
        'start_call_date' => Carbon::parse('2026-06-16 09:00:00'),
    ]);
    ServiceCallAttempt::factory()->create([
        'service_id' => $outOfRangeService->getKey(),
        'mras_user_id' => $camille->getKey(),
        'start_call_date' => Carbon::parse('2026-05-16 09:00:00'),
    ]);

    $widget = new MrasServicePerformanceChart;
    $widget->pageFilters = [
        'startDate' => '2026-06-01',
        'endDate' => '2026-06-30',
    ];

    $chartData = barChartSeriesDataFor($widget);

    expect($chartData['series'])->toMatchArray([
        'Called Customer' => [1],
        'Assigned' => [1],
    ]);
});

test('mras dashboard summary widgets use one and two column spans', function () {
    expect((new CalledCustomersPerMrasChart)->getColumnSpan())->toBe([
        'default' => 1,
        'md' => 1,
        'xl' => 1,
    ])
        ->and((new MrasServicePerformanceChart)->getColumnSpan())->toBe([
            'default' => 1,
            'md' => 2,
            'xl' => 2,
        ]);
});

test('dashboard widgets follow the target layout order and spans', function () {
    expect(MrasPerformanceMetricsChart::getSort())->toBe(5)
        ->and(ForecastCallsBookingPerformanceChart::getSort())->toBe(9)
        ->and(GeneratedForecastChart::getSort())->toBe(10)
        ->and(UnsuccessfulCallReasonChart::getSort())->toBe(11)
        ->and(UnsuccessfulBookingReasonChart::getSort())->toBe(12)
        ->and(MrasMonthlyCallsChart::getSort())->toBe(20)
        ->and(CalledCustomersPerDealerChart::getSort())->toBe(21)
        ->and(CalledCustomersPerMrasChart::getSort())->toBe(30)
        ->and(MrasServicePerformanceChart::getSort())->toBe(31)
        ->and(UserActivityFeedWidget::getSort())->toBe(40)
        ->and((new MrasPerformanceMetricsChart)->getColumnSpan())->toBe('full')
        ->and((new MrasMonthlyCallsChart)->getColumnSpan())->toBe([
            'default' => 1,
            'md' => 2,
            'xl' => 2,
        ])
        ->and((new CalledCustomersPerDealerChart)->getColumnSpan())->toBe([
            'default' => 1,
            'md' => 1,
            'xl' => 1,
        ])
        ->and((new UserActivityFeedWidget)->getColumnSpan())->toBe([
            'default' => 1,
            'md' => 1,
            'xl' => 1,
        ]);
});

test('only managers and super admins can view mras service performance on dashboard', function (string $roleName) {
    Carbon::setTestNow('2026-06-27 10:00:00');

    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($roleName, 'web'));

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Performance Metrics')
        ->assertSee('Per MRAS')
        ->assertSee('Per MRAS Called Statistics & Assigned')
        ->assertSee('MRAS Calls - June 2026')
        ->assertSee('MRAS performance comparison for the selected date range.')
        ->assertSee('Displays the number of calls made per MRAS and the total customers assigned to each.');
})->with([
    'manager' => 'Manager',
    'super admin' => 'Super Admin',
]);

test('mras monthly calls chart counts daily calls per mras for the current month', function () {
    Carbon::setTestNow('2026-06-27 10:00:00');

    $mrasRole = Role::findOrCreate('Mras', 'web');
    $camille = User::factory()->create(['name' => 'Camille Lapuz']);
    $gaychel = User::factory()->create(['name' => 'Gaychel Gregorio']);
    $regularUser = User::factory()->create(['name' => 'Regular User']);

    $camille->assignRole($mrasRole);
    $gaychel->assignRole($mrasRole);

    foreach (['2026-06-04', '2026-06-04', '2026-06-11'] as $date) {
        ServiceCallAttempt::factory()->create([
            'mras_user_id' => $camille->getKey(),
            'start_call_date' => Carbon::parse($date.' 09:00:00'),
        ]);
    }

    ServiceCallAttempt::factory()->create([
        'mras_user_id' => $camille->getKey(),
        'start_call_date' => Carbon::parse('2026-05-04 09:00:00'),
    ]);
    ServiceCallAttempt::factory()->create([
        'mras_user_id' => $gaychel->getKey(),
        'start_call_date' => Carbon::parse('2026-06-04 09:00:00'),
    ]);
    ServiceCallAttempt::factory()->create([
        'mras_user_id' => $regularUser->getKey(),
        'start_call_date' => Carbon::parse('2026-06-04 09:00:00'),
    ]);

    $chartData = barChartSeriesDataFor(new MrasMonthlyCallsChart);

    expect($chartData['chart']['type']->value)->toBe('line')
        ->and($chartData['categories'])->toHaveCount(30)
        ->and($chartData['categories'][3])->toBe('Day 4')
        ->and($chartData['series']['Camille Lapuz'][3])->toBe(2)
        ->and($chartData['series']['Camille Lapuz'][10])->toBe(1)
        ->and($chartData['series']['Gaychel Gregorio'][3])->toBe(1)
        ->and($chartData['series'])->not->toHaveKey('Regular User');
});
