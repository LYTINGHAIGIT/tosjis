<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    protected $table = 'Customers';
    protected $primaryKey = 'CustomerID';
    public $timestamps = false;

    protected $fillable = [
        'FirstName',
        'LastName',
        'Email',
        'Phone',
        'DateOfBirth',
        'DriverLicenseNumber',
        'LicenseExpiryDate',
        'Address',
        'City',
        'Country',
        'BookingSuspendedUntil',
        'QuickCancelCount',
        'IsBanned',
        'BanReason',
    ];

    protected function casts(): array
    {
        return [
            'QuickCancelCount' => 'integer',
            'IsBanned' => 'boolean',
        ];
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class, 'CustomerID', 'CustomerID');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'customer_id', 'CustomerID');
    }
}