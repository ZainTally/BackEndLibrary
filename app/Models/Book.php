<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

    
}
