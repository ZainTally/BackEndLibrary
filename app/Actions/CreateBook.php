<?php

namespace App\Actions;

use App\Models\Book;
use Illuminate\Support\Facades\DB;

class CreateBook
{
    public static function handle(array $attributes) :Book
    {

        $data = collect($attributes)->except('image' , 'category')->toArray();

        $category_name=$attributes['category'];

      $category_id = DB::table('categories')->where("name",$category_name)->value('id');

      if(!$category_id){

      $category_id =  DB::table('categories')->insertGetId([
                'name'=>$category_name,
        ]);

        }

        $data['category_id'] = $category_id;

        if(isset($attributes['image']))
            {
                $data['image_path'] = $attributes['image']->store('books' , 'public');
            }

        $newBook = Book::create($data);

        return $newBook;
    }
}
