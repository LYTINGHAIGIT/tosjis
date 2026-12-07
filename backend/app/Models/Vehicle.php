<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    // 1. Tell Laravel the exact SQL Server table, primary key, and no timestamps
    protected $table = 'Vehicles';
    protected $primaryKey = 'VehicleID';
    public $timestamps = false;

    // 2. Columns that can be filled via Vehicle::create(...) or $vehicle->update(...)
    protected $fillable = [
        'CategoryID',
        'CurrentLocationID',
        'VIN',
        'LicensePlate',
        'Make',
        'Model',
        'ManufactureYear',
        'CurrentMileage',
        'FuelType',
        'Transmission',
        'Status',
        'Condition',
        'ImageUrl',
        'Description',
        'DailyRate',
        'DepositAmount',
    ];

    // 3. Convert numeric columns to PHP integers automatically
    protected function casts(): array
    {
        return [
            'CategoryID' => 'integer',
            'CurrentLocationID' => 'integer',
            'ManufactureYear' => 'integer',
            'CurrentMileage' => 'integer',
            'DailyRate' => 'float',
            'DepositAmount' => 'float',
        ];
    }

    // 4. Relationships (matching your SSMS Diagram!)
    public function category(): BelongsTo
    {
        return $this->belongsTo(VehicleCategory::class, 'CategoryID', 'CategoryID');
    }

    public function currentLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'CurrentLocationID', 'LocationID');
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class, 'VehicleID', 'VehicleID');
    }
}