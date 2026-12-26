<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\OrderStatus;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:check-pending-orders')]
#[Description('Command description')]
class CheckPendingOrders extends Command
{
   // protected $signature='orders:delete-expired-orders';

   

    /**
     * Execute the console command.
     */
    public function handle()
    {
        DB::transaction(function(){

        $orders =Order::with('books')
         ->where('order_status',OrderStatus::PENDING)
        ->where(function ($query){
            $query->where('image_path',null)
            ->where('expires_at','<=',now());
        })
        ->lock()
        ->get();

        if($orders->isEmpty()){
            return true;
        }

      foreach($orders as $order){

        $this->resetQuantity($order);

        $order->books()->detach();
            $order->delete();
         } 

        });
        
    }

    protected function resetQuantity(Order $order){

    foreach($order->books as $book){
        $book->update([
        'copies'=>$book->copies+1
        ]);
    }

    }


}
