<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Models\Book;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(OrderRequest $request)
    {
       $items = $request->validated(); // check the rules in OrderRequest
        $IDs= $request->input('items.*.book_id'); // get all IDs from request

        $user = Auth::user();
        if($book = Book::whereIn('id',$IDs)->where('copies','=',0)->first())// if we find one book from items that does not enough
        { 
                return response()->json([
                    "success"=>false,
                    "message"=>"the copies of book is not enough"
                ]) ;

        }
        // we are ready for the transaction
        $books = Book::whereIn('id',$IDs)->get();
       
         $totalPrice = 0.0;
        foreach($books as $book ){
            $totalPrice += $book['price'];
        }
        Order::create([
            "user_id" => $user->id,
            "order_status" => "pending"
        ]);
  
        
        }


  
        /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Order $order)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        //
    }
}
