<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    protected $table = 'Employees';
    protected $primaryKey = 'EmployeeID';
    public $timestamps = false;

    protected $fillable = [
        'LocationID',
        'FirstName',
        'LastName',
        'Email',
        'Role',
        'HireDate',
    ];

    protected function casts(): array
    {
        return [
            'LocationID' => 'integer',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'LocationID', 'LocationID');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'employee_id', 'EmployeeID');
    }
}