<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleCategory extends Model
{
    protected $table = 'VehicleCategories';
    protected $primaryKey = 'CategoryID';
    public $timestamps = false;

    protected $fillable = [
        'CategoryName',
        'DailyRate',
        'DepositAmount',
    ];

    protected function casts(): array
    {
        return [
            'DailyRate' => 'float',
            'DepositAmount' => 'float',
        ];
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'CategoryID', 'CategoryID');
    }
}