<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public $timestamps = false;
    
    protected $fillable = [
        'id',
        'invoice_number',
        'purchaser_id',
        'order_date',
    ];

    protected $casts = [
        'id' => 'integer',
        'purchaser_id' => 'integer',
        'order_date' => 'date',
    ];

    /**
     * Get the purchaser (user) for this order
     */
    public function purchaser()
    {
        return $this->belongsTo(User::class, 'purchaser_id');
    }

    /**
     * Get the order items for this order
     */
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }
}
