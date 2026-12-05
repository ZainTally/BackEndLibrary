<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Order extends Model
{
    protected $fillable = [
    'user_id',
    'image_path',
    'is_paid',
    'order_status',
    ];
    const UPDATED_AT =null;
    public $timestamps = false;
    protected $attributes = [
        'is_paid' => false,
        'image_path' => null,
        //need to modify the status in enums
    ];




    public function user() :BelongsTo
    {
        return $this->belongsTo(User::class);
    }
        //هي مشان الجدول الوسيط يا ادمي
    public function books() : BelongsToMany
    {
        return $this->belongsToMany(Book::class , 'order_items')->withPivot('price');
    }
    
}
