<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Can;

class BookResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public static $wrap = 'book'; // the default is "data" but "book" is more suitable
    public function toArray(Request $request): array
    {
        
        if ($this->image_path) 
        {
             $image_path =  asset('storage/'.$this->image_path);
             
        } else {
            $image_path = null;
        }

       return 
            [
                    'id'=>$this->id,   
                    'name'=>$this->name,
                    'description'=>$this->description,
                    'author'=>$this->author,
                    'copies' => $this->copies,
                    'price'=>$this->price,
                    'image_path'=>$image_path,
                    'category'=>DB::table('categories')->where('id','=',$this->category_id)->value('name') ,
                    'is_avaliable' => ($this->copies === 0 ? false : true),
            ];
    }
}
