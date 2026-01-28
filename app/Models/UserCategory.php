<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserCategory extends Model
{
    public $timestamps = false;
    
    protected $table = 'user_category';
    
    protected $fillable = [
        'user_id',
        'category_id',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'category_id' => 'integer',
    ];

    /**
     * Get the user
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the category
     */
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}
