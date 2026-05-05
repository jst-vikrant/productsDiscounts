<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    use HasFactory;

    /**
     * Laravel would otherwise pluralise this to "inventories".
     */
    protected $table = 'inventory';

    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'quantity',
        'last_restocked_at',
    ];

    protected $casts = [
        'quantity'          => 'integer',
        'last_restocked_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}