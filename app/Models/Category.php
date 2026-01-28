<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    public $timestamps = false;
    
    protected $fillable = [
        'id',
        'name',
    ];

    protected $casts = [
        'id' => 'integer',
    ];

    /**
     * Get users in this category
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_category', 'category_id', 'user_id');
    }
}
