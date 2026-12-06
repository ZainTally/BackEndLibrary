<?php

namespace App\Http\Controllers;

use App\Actions\CreateOrder;
use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Book;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if($request->user()->is_admin)
            return response()->json([OrderResource::collection(Order::with('books')->get())]);
        return response()->json([OrderResource::collection($request->user()->orders()->with('books')->get())]);
    }

    

    /**
     * Store a newly created resource in storage.
     */
    public function store(OrderRequest $request)
    {
         if(!CreateOrder::handle($request->safe()))
            {
                return response()->json([
                    "success"=>false,
                    "message"=>"no enough copies of the required books"
                ] , 422) ;
            }
                return response()->json([
                    "success"=>true,
                    "message"=>"the order has been sent"
                ] , 200) ;
        
        }


  
        /**
     * Display the specified resource.
     */
    public function show(Order $order)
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
