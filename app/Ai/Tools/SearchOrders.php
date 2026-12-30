<?php

namespace App\Ai\Tools;

use App\Models\Order;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchOrders implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Search and receive order information from the application database.'
        .' Can filter status by (pending, completed, processing, cancelled)'
        .' can filter by profuct category(Electronics, Office Supplies, Furniture, Software, Hardware) '
        .' and can be filtered by date range.'
        .' can return oder details including product name, customers details '
        .' use this tool when asked about orders, customer purchase, sales, invoices, order or sales status.'
        .' Revenue, income, sales insight, customer innsight and business insight. ';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        //
        try {
            $status=$request['status'] ?? null;
            $category=$request['product_category'] ?? null;
            $since=$request['since'] ?? null;

            $query=Order::with(['product','user']);

            if($status){
                $query->where('status',$status);
            }
            if($category){
                $query->whereHas('product',function ($q) use ($category){
                    $q->where('category',$category);
                });
            }
            if($since){
                $query->where('created_at','>=',$since);
            }

            $orders=$query->latest()->get();

            if($orders->isEmpty()){
                return 'Order not found';
            }

            $totalRevenu=$orders->sum('amount');

            $result=$orders->map(function ($order){
                return "Order #($order->id): {$order->product->name} "
                ." - Quantity: {$order->quantity} "
                ." - NGN"."number_format($order->amount) "
                ." - Status: {$order->status} "
                ." - Customer: {$order->user->name} "
                ." - Date: {$order->created_at->format('d M Y')} ";
            })->implode("\n");

            return "Found {$orders->count()} order(s) Total Revenu:". number_format($totalRevenu)." \n\n"
            .$result;

        } catch (\Throwable $th) {
            report ($th);
            return 'Order search failed, please try again.';
        }
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(
                ['pending', 'completed', 'processing', 'cancelled']
            )->description('Filter orders by status'),
            
            'product_category' => $schema->string()->enum(
                ['Electronics', 'Office Supplies', 'Furniture', 'Software', 'Hardware']
            )->description('Group and filter products by category'),

            'since' => $schema->string()->description('Filter orders from this date onward, format: Y-m-d e.g. 2026-01-20')
        ];
    }
}
