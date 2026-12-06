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
    public static function handle($attributes) : bool
    {

        
        $IDs = $attributes->collect('items')->pluck('book_id')->toArray();

        $user = Auth::user();

        if($book = Book::whereIn('id',$IDs)->where('copies','=',0)->first())// if we find one book from items that does not enough
            return false;
        
        
        DB::transaction(function() use ($user , $attributes) // if any thing breaks in the second query the first one is deleted automatically
        {
            $order = Order::create([
            "user_id" => $user->id,
            "order_status" => OrderStatus::PENDING,]);
            self::createItems($attributes , $order);

            
        });
        return true;
    }


    private static function createItems($attributes , Order $order)
    {

        $data = [];
        foreach($attributes->collect('items') as $item)
            {

                //here im mapping each book id with its info to save it in the bridge table
                //because attach table understand this 
                $data[$item['book_id']] = [
                    'return_date' => Carbon::parse($item['return_date'])->format('20y-m-d'),
                    'price' => Book::find($item['book_id'])->price,
                ];
            }

        $order->books()->attach($data); // the items is added to the bridge table (item_orders)

    }
}

