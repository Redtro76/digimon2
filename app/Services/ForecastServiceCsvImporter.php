<?php

namespace App\Services;

use App\Classes\MobileNumber;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;
use SplFileObject;
use Throwable;

class ForecastServiceCsvImporter
{
    /**
     * @var array<string, string>
     */
    private const COLUMN_MAP = [
        'no' => 'customer_number',
        'source' => 'source',
        'customer_name' => 'customer_full_name',
        'mobile_number' => 'customer_phone_number',
        'address' => 'customer_address',
        'cs_number' => 'vehicle_cs_number',
        'plate' => 'vehicle_plate_number',
        'model' => 'vehicle_model',
        'last_service_availed' => 'last_service_availed',
        'recommended_pm_service' => 'recommended_pm_service',
        'forecast_status' => 'forecast_status',
        'forecast_date' => 'forecast_appointment_date',
        'personal_email' => 'personal_email',
        'personal_mobile' => 'personal_mobile',
        'company_email_address' => 'company_email',
        'company_mobile' => 'company_mobile',
        'has_fpm' => 'has_fpm',
        'target_date' => 'target_date',
    ];

    /**
     * @var array<int, string>
     */
    private const REQUIRED_COLUMNS = [
        'no',
        'source',
        'customer_name',
        'cs_number',
        'plate',
        'forecast_date',
        'target_date',
    ];

    /**
     * @var array<string, string>
     */
    private const UNIQUE_COLUMNS = [
        'no' => 'customer_number',
        'cs_number' => 'vehicle_cs_number',
        'plate' => 'vehicle_plate_number',
    ];

    /**
     * @return array{imported: int, skipped: int, failed: int, duplicates: int, updated: int}
     */
    public function import(string $path, ?int $dealerId = null): array
    {
        $file = new SplFileObject($path);
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY);

        $headers = null;
        $imported = 0;
        $skipped = 0;
        $failed = 0;
        $duplicates = 0;
        $updated = 0;
        $seenUniqueValues = array_fill_keys(array_keys(self::UNIQUE_COLUMNS), []);

        foreach ($file as $row) {
            if (! is_array($row) || $this->isEmptyRow($row)) {
                continue;
            }

            $normalizedRow = array_map(fn ($value): string => $this->normalizeHeader((string) $value), $row);

            if ($headers === null) {
                if ($this->isTemplateHeader($normalizedRow)) {
                    $headers = $normalizedRow;
                }

                continue;
            }

            $row = array_pad($row, count($headers), null);
            $data = array_combine($headers, array_slice($row, 0, count($headers)));

            if ($data === false) {
                $failed++;

                continue;
            }

            try {
                if (! $this->passesValidation($data, $seenUniqueValues)) {
                    $failed++;

                    continue;
                }

                $attributes = $this->serviceAttributes($data, $dealerId);
                $duplicateService = $this->findDuplicateService($data);

                if ($duplicateService !== null) {
                    $duplicates++;

                    if (! $this->hasDifferentServiceDates($duplicateService, $attributes)) {
                        $skipped++;

                        continue;
                    }

                    $duplicateService->update($attributes);
                    $updated++;

                    continue;
                }

                Service::query()->create($attributes);
                $imported++;
            } catch (Throwable) {
                $failed++;
            }
        }

        if ($headers === null) {
            throw new InvalidArgumentException('The uploaded CSV does not match the forecast template headers.');
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'failed' => $failed,
            'duplicates' => $duplicates,
            'updated' => $updated,
        ];
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        return collect($row)->every(fn ($value): bool => blank($value));
    }

    /**
     * @param  array<int, string>  $headers
     */
    private function isTemplateHeader(array $headers): bool
    {
        return collect(array_keys(self::COLUMN_MAP))
            ->every(fn (string $header): bool => in_array($header, $headers, true));
    }

    private function normalizeHeader(string $header): string
    {
        return (string) Str::of($header)
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_');
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, array<string, true>>  $seenUniqueValues
     */
    private function passesValidation(array $data, array &$seenUniqueValues): bool
    {
        foreach (self::REQUIRED_COLUMNS as $column) {
            if (blank($this->value($data[$column] ?? null))) {
                return false;
            }
        }

        if ($this->date($data['forecast_date'] ?? null) === null || $this->date($data['target_date'] ?? null) === null) {
            return false;
        }

        foreach (self::UNIQUE_COLUMNS as $templateColumn => $serviceColumn) {
            $value = $this->value($data[$templateColumn] ?? null);

            if ($value === null) {
                return false;
            }

            $uniqueKey = $this->uniqueKey($value);

            if (isset($seenUniqueValues[$templateColumn][$uniqueKey])) {
                return false;
            }

            $seenUniqueValues[$templateColumn][$uniqueKey] = true;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function findDuplicateService(array $data): ?Service
    {
        return Service::query()
            ->where(function (Builder $query) use ($data): void {
                foreach (self::UNIQUE_COLUMNS as $templateColumn => $serviceColumn) {
                    $value = $this->value($data[$templateColumn] ?? null);

                    if ($value === null) {
                        continue;
                    }

                    $query->orWhere($serviceColumn, $value);
                }
            })
            ->oldest('id')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function hasDifferentServiceDates(Service $service, array $attributes): bool
    {
        return $service->forecast_appointment_date?->toDateString() !== ($attributes['forecast_appointment_date'] ?? null)
            || $service->target_date?->toDateString() !== ($attributes['target_date'] ?? null);
    }

    private function uniqueKey(string $value): string
    {
        return (string) Str::of($value)->lower()->squish();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function serviceAttributes(array $data, ?int $dealerId): array
    {
        $phoneNumber = $this->value($data['mobile_number'] ?? null);
        $provider = filled($phoneNumber) ? MobileNumber::make($phoneNumber)->provider()?->value : null;

        $attributes = [
            'dealer_id' => $dealerId,
            'customer_provider' => $provider,
        ];

        foreach (self::COLUMN_MAP as $templateColumn => $serviceColumn) {
            $attributes[$serviceColumn] = match ($serviceColumn) {
                'source' => $this->source($data[$templateColumn] ?? null),
                'forecast_status' => $this->forecastStatus($data[$templateColumn] ?? null),
                'forecast_appointment_date', 'target_date' => $this->date($data[$templateColumn] ?? null),
                'has_fpm' => $this->boolean($data[$templateColumn] ?? null),
                default => $this->value($data[$templateColumn] ?? null),
            };
        }

        if (blank($phoneNumber)) {
            $attributes['forecast_status'] = 'no_contact_number';
        }

        return $attributes;
    }

    private function value(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function source(mixed $value): ?string
    {
        $value = $this->value($value);

        if ($value === null) {
            return null;
        }

        $normalized = (string) Str::of($value)
            ->replaceMatches('/^\d+\.\s*/', '')
            ->lower()
            ->squish();

        return match (true) {
            str_contains($normalized, 'dlr sap') => 'DLR SAP (TMP GENERATED)',
            str_contains($normalized, 'dealer internal forecast') => 'Dealer Internal Forecast',
            default => $value,
        };
    }

    private function forecastStatus(mixed $value): ?string
    {
        $value = $this->value($value);

        if ($value === null) {
            return null;
        }

        return match ((string) Str::of($value)->lower()->squish()) {
            'open' => 'open',
            'arrived' => 'arrived',
            'close (already serviced within dealer)', 'close_already_serviced_within_dealer' => 'close_already_serviced_within_dealer',
            'cancel (serviced in other dealer)', 'cancel_serviced_in_other_dealer' => 'cancel_serviced_in_other_dealer',
            'invalid contact number', 'invalid_contact_number' => 'invalid_contact_number',
            'no contact number', 'no_contact_number' => 'no_contact_number',
            'all' => 'all',
            default => Str::snake($value),
        };
    }

    private function date(mixed $value): ?string
    {
        $value = $this->value($value);

        if ($value === null) {
            return null;
        }

        if (is_numeric($value)) {
            return Carbon::create(1899, 12, 30)->addDays((int) $value)->toDateString();
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    private function boolean(mixed $value): ?bool
    {
        $value = $this->value($value);

        if ($value === null) {
            return null;
        }

        return match ((string) Str::of($value)->lower()->squish()) {
            '1', 'yes', 'y', 'true', 'with fpm' => true,
            '0', 'no', 'n', 'false', 'without fpm' => false,
            default => null,
        };
    }
}
