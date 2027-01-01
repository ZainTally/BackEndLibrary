<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use SortDirection;

class ReportsController extends Controller
{
    //get the orders statistics depending on the status of the order
    public static function OrdersReport(Request $request)
    {
        Gate::authorize('view-reports');
        // select  orders.order_status , Count( Distinct orders.id) as orders_count , Count(order_items.id) as books_count, Sum(order_items.price) as total_price
        // from orders inner join order_items
        // ON order_items.order_id = orders.id
        // Where orders.ordered_at >= NOW() - '2026-01-01'
        // GROUP BY orders.order_status;

        $request->validate([
            'period' => ['string' , 'nullable' , Rule::in(['month' , 'week'])]
        ]);

        $report = DB::table('orders')->join('order_items' , 'order_items.order_id' , '=' , 'orders.id')
        ->select('orders.order_status' , DB::raw('Count( Distinct orders.id) as orders_count') , 
        DB::raw('Count(order_items.id) as books_count') , DB::raw('Sum(order_items.price) as total_price'))
        ->where('orders.ordered_at' , '>=' , self::calcTime($request->period) )
        ->groupBy('orders.order_status')->get();

        return response()->json($report);

    }


    public static function TopUsersReport(Request $request)
    {

    Gate::authorize('view-reports');
    
        // select users.`name` , COUNT(Distinct orders.id) as NumberOfOrders , Count(order_items.id) as books_count from orders
        // inner join order_items ON order_items.order_id = orders.id inner join users ON orders.user_id = users.id
        // Where orders.ordered_at >= NOW() - '2026-01-01' 
        // GROUP BY users.id
        // ORDER BY NumberOfOrders DESC
        $request->validate([
            'period' => ['string' , 'nullable' , Rule::in(['month' , 'week'])]
        ]);

        $report = DB::table('orders')->join('order_items' , 'order_items.order_id' , '=' , 'orders.id')
        ->join('users' , 'users.id' , '=' , 'orders.user_id')->select('users.name' , 
        DB::raw('COUNT(Distinct orders.id) as orders_count') , DB::raw('Count(order_items.id) as books_count'))
        ->where('ordered_at' , '>=' , self::calcTime($request->period))->groupBy('users.name')->orderBy('orders_count' , SortDirection::Descending)
        ->get();

        return response()->json($report);
    }

    public static function globalReport(Request $request)
    {
        Gate::authorize('view-reports');
        $usersNum = User::where('is_admin' , false)->count();
        $booksNum = Book::count();
        $ordersNum = Order::count();

        return response()->json(
            [
                'books' => $booksNum,
                'users' => $usersNum,
                'orders' => $ordersNum
            ]
        );

    }

    private static function calcTime(String $period) : Carbon // used to get the starttime for the report
    {
        $startDate = match($period)
        {
            'week' => now()->subWeek(),
            'month' => now()->subMonth(),
            default => now()->subMonth()

        };
        return $startDate;
    }
}
