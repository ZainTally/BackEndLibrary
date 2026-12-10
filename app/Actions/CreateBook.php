<?php

namespace App\Actions;

use App\Models\Book;
use Illuminate\Support\Facades\DB;

class CreateBook
{
    public static function handle(array $attributes) :Book
    {

        $data = collect($attributes)->except('image' , 'category')->toArray();
        $data['category_id'] = DB::table('categories')->where("name","=",request('category'))->value('id');

        if(isset($attributes['image']))

            {
                $data['image_path'] = $attributes['image']->store('books' , 'public');
            }

        $newBook = Book::create($data);

        return $newBook;
    }
}
