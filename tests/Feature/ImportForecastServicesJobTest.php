<?php

use App\Jobs\ImportForecastServices;
use App\Models\Service;
use App\Models\User;
use App\Services\ForecastServiceCsvImporter;
use Illuminate\Support\Facades\Storage;

test('it imports stored forecast services and notifies the user when completed', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $path = 'forecast-imports/test.csv';

    Storage::disk('local')->put($path, implode(PHP_EOL, [
        'Customer Information,,,,,Vehicle Information,,,,Service Information,,,,,,,,',
        'no,source,customer_name,mobile_number,address,cs_number,plate,model,last_service_availed,recommended_pm_service,forecast_status,forecast_date,personal_email,personal_mobile,company_email_address,company_mobile,has_fpm,target_date',
        '2,DLR SAP,EDGAR R. RUGAS,9175060544,"Quezon City",A0E973,NBZ3904,"Avanza 1.5G MT","80,000 KM CHECK-UP","90,000 KM CHECK-UP",Open,46183,edgar.rugas@example.com,09175060544,edgar.work@example.com,09181234567,Yes,46175',
    ]));

    (new ImportForecastServices('local', $path, $user->dealer_id, $user))->handle(app(ForecastServiceCsvImporter::class));

    expect(Service::query()->where('customer_number', '2')->exists())->toBeTrue()
        ->and($user->notifications()->get()->contains(fn ($notification): bool => ($notification->data['title'] ?? null) === 'Forecast import completed.'))->toBeTrue();

    Storage::disk('local')->assertMissing($path);
});
