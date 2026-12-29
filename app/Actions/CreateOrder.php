<?php

namespace App\Actions;

use App\Models\Book;
use App\Models\Order;
use App\OrderStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateOrder
{
    public static function handle($attributes): bool
    {

        $IDs = $attributes->collect('items')->pluck('book_id')->toArray();

        $user = Auth::user();

        if ($book = Book::whereIn('id', $IDs)->where('copies', '=', 0)->first()) // if we find one book from items that does not enough
            return false;


        // check all pending orders Has this books
        // count the total price
        $books = Book::whereIn('id', $IDs)->get();
        $totalPrice = 0.0;
        foreach ($books as $book) {
            $pendingOrder = Order::where(function ($query) {
                $query
                    ->where('order_status', OrderStatus::PENDING)
                        ->where('expires_at', '>', now());
                })
                ->whereHas('books', function ($query) use ($book) {
                    $query->where('books.id', $book->id);
                })
                ->count();

            if ($pendingOrder >= $book->copies) {
                return false;
            }

            $totalPrice += $book->price;
        }

        DB::transaction(function () use ($user, $attributes, $totalPrice) // if any thing breaks in the second query the first one is deleted automatically
        {
            $order = Order::create([
                "user_id" => $user->id,
                "order_status" => OrderStatus::PENDING,
                'totalPrice' => $totalPrice,
                'expires_at' => now()->addMinutes(30),
            ]);

            self::createItems($attributes, $order);

            /* foreach($books as $book){  // decrease the quantity of each book 
               $book->update([
                'copies'=>$book->copies-1,
               ]);
            } */
        });
        return true;
    }


    private static function createItems($attributes, Order $order)
    {
        $data = [];
        foreach ($attributes->collect('items') as $item) {
            //here in mapping each book id with its info to save it in the bridge table 
            //because attach table understand this 
            $data[$item['book_id']] = [
                'return_date' => Carbon::parse($item['return_date'])->format('20y-m-d'),
                'price' => Book::find($item['book_id'])->price,
            ];
        }


        $order->books()->attach($data); // the items is added to the bridge table (item_orders)

    }


    public static function savePaymentImage($image, Order $order)
    {
        $image_path = $image->store('payments', 'local');
        // save the path in DB
        DB::transaction(function () use ($order, $image_path) // if any thing breaks in the second query the first one is deleted automatically
        {
            $order->update([
                'image_path' => $image_path,
                'expires_at' => null,
            ]);
        });
    }
}
