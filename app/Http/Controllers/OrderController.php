<?php

namespace App\Http\Controllers;

use App\Actions\CreateOrder;
use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\OrderStatus;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->user()->is_admin)
            return response()->json(OrderResource::collection(Order::with('books')->get()));
        return response()->json(OrderResource::collection($request->user()->orders()->with('books')->get()));
    }

    public function showPayment(Order $order)
    {
        Gate::authorize('showPaymentImage', $order);

        if (!isset($order->image_path)) {
            return response()->json([
                'message' => 'image payment is not set',
            ]);
        }
        return Storage::disk('local')->response($order->image_path);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(OrderRequest $request)
    {
        if (!CreateOrder::handle($request->safe())) {
            return response()->json([
                "success" => false,
                "message" => "no enough copies of the required books"
            ], 422);
        }
        return response()->json([
            "success" => true,
            "message" => "the order has been sent ... go to the paymentPage "
        ], 200);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, int $order_id)
    {
        $order = Order::find($order_id);

        if (!$order) { // does not exist 
            return response()->json([
                "message" => "this order does not exist ",
            ], 404);
        }

        if ($request->user()->is_admin) //OrderResource::collection(Order::with('books')->get())
            return response()->json([
                "order" => OrderResource::make($order),
            ]); //OrderResource::collection($request->user()->orders()->with('books')->get())

        Gate::authorize('view', $order);

        return response()->json(["order" => OrderResource::make($order)]);
    }

    public function payment(Request $request, int $order_id)
    {
        $order = Order::with(['user', 'books'])->findOrFail($order_id);
        if (!$order) {
            return response()->json([
                "message" => "no matched order exists",
            ], 404);
        }
        Gate::authorize('view', $order);

        //validation the image
        $request->validate([
            'image' => ['required', 'image', 'max:3072', 'mimes:jpg,png,jpeg']
        ]);

        CreateOrder::savePaymentImage($request->image, $order);

        // we will proccess the fail state later
        // if the pay was not true and the admin reject the pay
        // maybe we allow to rePay

        return response()->json([
            "message" => "order is paid successfuly ... wait for check and deliver",
        ], 200);
    }

    public function paid(Request $request, Order $order)
    {

        Gate::authorize('paid', $order); // just for admin

        $newState = false;
        if ($request['payment_status'] == "paid") {
            $newState = true;
        }

        DB::transaction(function () use ($order, $newState) // if any thing breaks in the second query the first one is deleted automatically
        {
            $order->update([
                'is_paid' => $newState,
            ]);
        });

        // success deliver
        return response()->json([
            "message" => "you changed the paymentState "
        ], 200);
    }

    /**
     * update the specified resource from storage.
     */
    public function updateStatus(Request $request, Order $order)
    {
        Gate::authorize('updateOrderState', $order);

        $validated = $request->validate([
            'status' => 'required|in:pending,sent,delivered'
        ]);

        $allowedTransitions = [
            OrderStatus::PENDING->value => [
                OrderStatus::SENT->value,
            ],

            OrderStatus::SENT->value => [
                OrderStatus::DELIVERED->value,
            ],

            OrderStatus::DELIVERED->value => [],
        ];

        $currentStatus = $order->order_status->value;
        $newStatus = $validated['status'];

        if (!in_array($newStatus, $allowedTransitions[$currentStatus] ?? [])) {
            return response()->json([
                'message' => 'Invalid order status transition'
            ], 422);
        }

        if ($newStatus == OrderStatus::SENT->value && !$order->is_paid) {
            return response()->json([
                'message' => 'This order is not paid yet'
            ], 422);
        }

        DB::transaction(function () use ($order, $newStatus) {

            if ($newStatus == OrderStatus::SENT->value) {
                foreach ($order->books as $book) {
                    if ($book->copies < 1) {
                       throw new Exception(
                    "The book {$book->name} has not enough copies");
                    }
                    $book->decrement('copies');
                }
            }

            $order->update([
                'order_status' => $newStatus,
            ]);
        });

        return response()->json([
            'message' => 'Order status updated successfully',
            'order' => $order->fresh()
        ]);
    }
    /* public function updateStatus(Request $request, Order $order)
    {
        Gate::authorize('updateOrderState', $order); // just for admin

        $validated = $request->validate([
            'status' => 'required|in:sent,deliver'
        ]);

        $allowedTransitions = [
            OrderStatus::PENDING->value => [
                OrderStatus::SENT->value,
            ],

            OrderStatus::SENT->value => [
                OrderStatus::DELIVERED->value,
            ],

            OrderStatus::DELIVERED->value => [],
        ];

        $currentStatus = $order->order_status;

        $newStatus = $validated['status'];

        if (!in_array(
            $newStatus,
            $allowedTransitions[$currentStatus] ?? []
        )) {
            return response()->json([
                'message' => 'Invalid order status transition'
            ], 422);
        }

        if ($validated['status'] == OrderStatus::SENT->value) {
            if (!$order->is_paid) {
                return response()->json([
                    "message" => "this order not paid yet",
                ], 422);
            } else { // decrease quantity

                foreach ($order->books as $book) {
                    $book->update([
                        'copies' => $book->copies - 1,
                    ]);
                }
            }
        }
        $order->update([
            'order_status' => $validated['status'],
        ]);

        return response()->json([
            'message' => 'order status updated successfuly',
            'order' => $order
        ]);
    }*/
    /* 
  public function send(Request $request, Order $order)
    {
        Gate::authorize('send', $order); // just for admin

        // transaction

        DB::transaction(function () use ($order) // if any thing breaks in the second query the first one is deleted automatically
        {
            $order->update([
                'order_status' => OrderStatus::SENT,
                'expires_at' => null,
            ]);
        });

        // success deliver
        return response()->json([
            "message" => "sent successfuly"
        ], 200);
    }

    public function deliver(Request $request, Order $order)
    {
        Gate::authorize('deliver', $order); // just for admin

        // transaction

        if ($order->order_status != OrderStatus::SENT) { // check if the order sent or not yet pending->sent->delivered
            return response()->json([
                "message" => "this order have not sent yet"
            ], 422);
        }


        DB::transaction(function () use ($order) // if any thing breaks in the second query the first one is deleted automatically
        {

            $order->update([
                'order_status' => OrderStatus::DELIVERED,
            ]);
        });

        // success deliver
        return response()->json([
            "message" => "delivered successfuly"
        ], 200);
    }
*/
    public function reject(Request $request, Order $order)
    {
        Gate::authorize('reject', $order);
        // admin can reject only the pinding & paid orders

        if ($order->order_status != OrderStatus::PENDING) {
            return response()->json([
                'message' => "no matched pending order"
            ], 404);
        }

        if ($order->image_path && Storage::disk('public')->exists($order->image_path)) { //to make sure the image exists
            Storage::disk('local')->delete($order->image_path);
        } else {
            return response()->json([
                "message" => "this payment's not paid yet"
            ], 404);
        }
        $order->update([
            'image_path' => null,
            'expires_at' => now()->addMinutes(2),
            //   'order_status'=>OrderStatus::PENDING,
        ]);

        return response()->json([
            "message" => "the admin rejected this payment successfuly ",
        ], 200);
    }

    public function update(Request $request, Order $order) {}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        //
    }
}
