<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Rental extends Model
{
    protected $table = 'Rentals';
    protected $primaryKey = 'RentalID';
    public $timestamps = false;

    protected $fillable = [
        'RentalNumber',
        'CustomerID',
        'VehicleID',
        'PickupLocationID',
        'DropoffLocationID',
        'PickupEmployeeID',
        'ReturnEmployeeID',
        'PickupDate',
        'ExpectedReturnDate',
        'ActualReturnDate',
        'StartMileage',
        'EndMileage',
        'FuelLevelOut',
        'FuelLevelIn',
        'RentalStatus',
        'TotalAmount',
        'BookedAt',
        'AcceptedTerms',
        'IdDocumentType',
        'CheckoutCarImage',
        'CheckoutCarImages',
        'CheckoutMileageImage',
        'CheckoutFuelImage',
        'CheckoutIdImage',
    ];

    protected function casts(): array
    {
        return [
            'CustomerID' => 'integer',
            'VehicleID' => 'integer',
            'PickupLocationID' => 'integer',
            'DropoffLocationID' => 'integer',
            'PickupEmployeeID' => 'integer',
            'ReturnEmployeeID' => 'integer',
            'StartMileage' => 'integer',
            'EndMileage' => 'integer',
            'TotalAmount' => 'float',
            'AcceptedTerms' => 'boolean',
            'CheckoutCarImages' => 'array',
        ];
    }

    public static function formatRentalNumber(int $rentalId, ?string $dateSource = null): string
    {
        $year = ($dateSource && preg_match('/^(\d{4})/', $dateSource, $m))
            ? $m[1]
            : now()->format('Y');

        return sprintf('TJ-%s-%04d', $year, $rentalId);
    }

    protected static function booted(): void
    {
        static::created(function (Rental $rental) {
            if (empty($rental->getAttributes()['RentalNumber']) && $rental->RentalID) {
                $code = self::formatRentalNumber(
                    (int) $rental->RentalID,
                    (string) ($rental->BookedAt ?: $rental->PickupDate)
                );

                DB::table('Rentals')
                    ->where('RentalID', $rental->RentalID)
                    ->update(['RentalNumber' => $code]);

                $rental->setAttribute('RentalNumber', $code);
                $rental->syncOriginalAttribute('RentalNumber');
            }
        });
    }

    public function getRentalNumberAttribute($value): ?string
    {
        if (! empty($value)) {
            return (string) $value;
        }

        if ($this->RentalID) {
            return self::formatRentalNumber(
                (int) $this->RentalID,
                (string) ($this->BookedAt ?: $this->PickupDate)
            );
        }

        return null;
    }

    public function scopeOverlapsDates($query, string $pickupDate, string $returnDate)
    {
        return $query->where('PickupDate', '<', $returnDate)
            ->where(function ($q) use ($pickupDate) {
                $q->where('ExpectedReturnDate', '>', $pickupDate)
                    ->orWhere(function ($legacy) use ($pickupDate) {
                        $legacy->whereColumn('ExpectedReturnDate', '<=', 'PickupDate')
                            ->where('PickupDate', '>=', $pickupDate);
                    });
            });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'CustomerID', 'CustomerID');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'VehicleID', 'VehicleID');
    }

    public function pickupLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'PickupLocationID', 'LocationID');
    }

    public function dropoffLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'DropoffLocationID', 'LocationID');
    }

    public function pickupEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'PickupEmployeeID', 'EmployeeID');
    }

    public function returnEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'ReturnEmployeeID', 'EmployeeID');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'RentalID', 'RentalID');
    }
}