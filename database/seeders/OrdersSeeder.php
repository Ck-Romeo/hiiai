<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use function PHPUnit\Framework\isEmpty;

class OrdersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $user = User::first();
        if(!$user){
            User::factory()->creat([

            ]);
        }

        $products=Product::all();
        if($products->isEmpty()){
           $this->command->error('No product available, run ProductSeeder');
           return;
        }
        $product=$products->where('name','27-inch 4K Monitor')->first();
        $product2=$products->where('name','Noise-Cancelling Wireless Headphones')->first();
        $product3=$products->where('name','Executive Office Chair')->first();
        $product4=$products->where('name','Standing Desk Electric Dual Motor')->first();
        $product5=$products->where('name','Cloud Accounting Software Annual License')->first();
        $product6=$products->where('name','Payroll Processing Extension')->first();
        $product7=$products->where('name','Whiteboard Magnetic 4x3 Feet')->first();
        $product8=$products->where('name','External Blu-ray DVD Writer')->first();
        
        $orders=[
            [
                'product_id'=>$product->id,
                'quantity'=>3,
                'amount'=>$product->price*3,
                'status'=>'completed'
            ],
            [
                'product_id'=>$product2->id,
                'quantity'=>4,
                'amount'=>$product2->price*3,
                'status'=>'completed'
            ],
            [
                'product_id'=>$product3->id,
                'quantity'=>3,
                'amount'=>$product3->price*3,
                'status'=>'completed'
            ],
            [
                'product_id'=>$product4->id,
                'quantity'=>10,
                'amount'=>$product4->price*10,
                'status'=>'completed'
            ],
            [
                'product_id'=>$product5->id,
                'quantity'=>39,
                'amount'=>$product5->price*39,
                'status'=>'completed'
            ],
            [
                'product_id'=>$product6->id,
                'quantity'=>6,
                'amount'=>$product6->price*6,
                'status'=>'completed'
            ],
            [
                'product_id'=>$product7->id,
                'quantity'=>4,
                'amount'=>$product7->price*4,
                'status'=>'completed'
            ],
            [
                'product_id'=>$product8->id,
                'quantity'=>2,
                'amount'=>$product8->price*2,
                'status'=>'pending'
            ],

        ];

        foreach ($orders as $order) {
            if($order['product_id']){
                Order::create(array_merge($order,['user_id'=>$user->id]));
            }
        }
    }
}
