<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $table = 'Payments';
    protected $primaryKey = 'PaymentID';
    public $timestamps = false;

    protected $fillable = [
        'RentalID',
        'PaymentDate',
        'Amount',
        'PaymentMethod',
        'TransactionType',
    ];

    protected function casts(): array
    {
        return [
            'RentalID' => 'integer',
            'Amount' => 'float',
        ];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class, 'RentalID', 'RentalID');
    }
}