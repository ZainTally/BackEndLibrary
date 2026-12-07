<?php

namespace App\Http\Resources;

use App\Models\User;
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

        if ($this->is_paid) {
             $path =  asset('storage/'.$this->image_path);
        } else {
            $path = null;
        }

        return
            [
                'id' => $this->id,
                'user' => User::where('id', '=', $this->user_id)->value('name'),
                'is_paid' => $this->is_paid,
                'image_path' => $path,
                'totalPrice'=>$this->totalPrice,
                'order_status' => $this->order_status,
                'ordered_at' => $this->ordered_at,
                'books' => $this->whenLoaded('books', function () {
                    return $this->books->map(
                        fn($book) =>
                        [
                            'book_id' => $book->id,
                            'name' => $book->name,
                            'author' => $book->author,
                            'copies' => $book->copies,
                            'return_date' => $book->pivot->return_date,
                            'price' => $book->price,
                        ]
                    );
                })


            ];
    }
}
