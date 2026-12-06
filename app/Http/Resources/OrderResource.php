<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Override;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    
    public function toArray(Request $request): array
    {
        
        return 
        [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'image_path' => $this->image_path,
            'order_status' => $this->order_status,
            'ordered_at' => $this->ordered_at,
            'books' => $this->whenLoaded('books' , function()
                    {
                        return $this->books->map(fn($book) => 
                        [
                            'book_id' => $book->id,
                            'name' => $book->name,
                            'author' => $book->author,
                            'copies' => $book->copies,
                            'return_date' => $book->pivot->return_date,
                            'price' => $book->pivot->price,
                        ]
                        );
                    })


        ];
    }
}
