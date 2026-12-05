<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Book extends Model
{
    //protected $table = 'books';
    protected $fillable = [
        'name',
        'description',
        'author',
        'copies',
        'price',
        'image_path',
        'category_id',
    ];      

    public function category() : BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
    
}
