<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Order extends Model
{
    protected $fillable = [
    'user_id',
    'return_date',
    'image_path',
    'is_paid',
    'order_status',
    
    ];
    protected $attributes = [
        'is_paid' => false,
        'image_path' => null,
        //need to modify the status in enums
    ];

    public function user() :BelongsTo
    {
        return $this->belongsTo(User::class);
    }
        //هي مشان الجدول البسيط يا ادمي
    public function books() : BelongsToMany
    {
        return $this->belongsToMany(Book::class , 'order_items')->withPivot('price');
    }
}
