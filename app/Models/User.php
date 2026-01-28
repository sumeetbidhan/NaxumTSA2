<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    public $timestamps = false;
    
    protected $fillable = [
        'id',
        'first_name',
        'last_name',
        'username',
        'referred_by',
        'enrolled_date',
    ];

    protected $casts = [
        'id' => 'integer',
        'referred_by' => 'integer',
        'enrolled_date' => 'date',
    ];

    /**
     * Get the referrer (user who referred this user)
     */
    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    /**
     * Get users referred by this user
     */
    public function referredUsers()
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    /**
     * Get the categories for this user
     */
    public function categories()
    {
        return $this->belongsToMany(Category::class, 'user_category', 'user_id', 'category_id');
    }

    /**
     * Get orders placed by this user
     */
    public function orders()
    {
        return $this->hasMany(Order::class, 'purchaser_id');
    }
}
