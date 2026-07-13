<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $dealer_id
 * @property int|null $assigned_mras_id
 * @property string|null $customer_number
 * @property string|null $customer_full_name
 * @property string|null $customer_provider
 * @property string|null $customer_phone_number
 * @property string|null $customer_address
 * @property string|null $source
 * @property string|null $vehicle_model
 * @property string|null $vehicle_cs_number
 * @property string|null $vehicle_plate_number
 * @property int|null $vehicle_mileage
 * @property string|null $recommended_pm_service
 * @property string|null $last_service_availed
 * @property string|null $forecast_status
 * @property bool|null $has_fpm
 * @property string|null $personal_email
 * @property string|null $personal_mobile
 * @property string|null $company_email
 * @property string|null $company_mobile
 * @property Carbon|null $forecast_appointment_date
 * @property Carbon|null $target_date
 * @property Carbon|null $assigned_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'dealer_id',
    'assigned_mras_id',
    'customer_number',
    'customer_full_name',
    'customer_provider',
    'customer_phone_number',
    'customer_address',
    'source',
    'vehicle_model',
    'vehicle_cs_number',
    'vehicle_plate_number',
    'vehicle_mileage',
    'recommended_pm_service',
    'last_service_availed',
    'forecast_status',
    'has_fpm',
    'personal_email',
    'personal_mobile',
    'company_email',
    'company_mobile',
    'forecast_appointment_date',
    'target_date',
    'assigned_date',
])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    /**
     * @param  Builder<Service>  $query
     * @return Builder<Service>
     */
    public function scopeCallable(Builder $query): Builder
    {
        return $query
            ->whereNotNull('customer_phone_number')
            ->where('customer_phone_number', '!=', '')
            ->whereNotIn('forecast_status', [
                'close_already_serviced_within_dealer',
                'cancel_serviced_in_other_dealer',
                'invalid_contact_number',
                'no_contact_number',
            ]);
    }

    /**
     * @param  Builder<Service>  $query
     * @return Builder<Service>
     */
    public function scopeVisibleTo(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();

        if ($user?->hasAnyRole(['Manager', 'Super Admin'])) {
            return $query;
        }

        if ($user?->hasRole('Service Admin')) {
            return $query->where('dealer_id', $user->dealer_id);
        }

        if ($user?->hasRole('Mras')) {
            return $query->where('assigned_mras_id', $user->getKey());
        }

        return $query;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'forecast_appointment_date' => 'date',
            'target_date' => 'date',
            'assigned_date' => 'datetime',
            'has_fpm' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Dealer, $this>
     */
    public function dealer(): BelongsTo
    {
        return $this->belongsTo(Dealer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedMras(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_mras_id');
    }

    /**
     * @return HasMany<ServiceCallAttempt, $this>
     */
    public function callAttempts(): HasMany
    {
        return $this->hasMany(ServiceCallAttempt::class);
    }
}
