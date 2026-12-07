<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    protected $table = 'Locations';
    protected $primaryKey = 'LocationID';
    public $timestamps = false;

    protected $fillable = [
        'BranchName',
        'Address',
        'City',
        'Phone',
    ];

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'CurrentLocationID', 'LocationID');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'LocationID', 'LocationID');
    }
}