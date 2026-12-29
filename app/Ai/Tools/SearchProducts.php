<?php

namespace App\Ai\Tools;

use App\Models\Product;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use PhpParser\Node\Stmt\Catch_;
use Stringable;

class SearchProducts implements Tool
{
    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Search for products in the database, can filter according to '
        .'category (Electronics, Office Supplies, Furniture, Software, Hardware) '
        .' search by keyword in product name or description and '
        .' filter by maximum and minimum price '
        .' use this when the user ask about product recommendation, product infomration or details, prices, category, availability or product within budget.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        try{

        $category = $request['category'] ?? null;
        $keyword = $request['keyword'] ?? null;
        $maxPrice = $request['max_price'] ?? null;

        $query=Product::query();

        if($category){
            $query->where(function($q) use ($keyword){
                $q->where('name','LIKE', "%{$keyword}%")
                ->orWhere('description','LIKE',"%{$keyword}%");
            });
        }
        
        if($keyword){
            $query->where(function($q) use ($keyword){
                $q->where('name','LIKE', "%{$keyword}%")
                ->orWhere('description','LIKE',"%{$keyword}%");
            });
        }

        if($maxPrice){
            $query->where('price','<=',$maxPrice);
        }

        $products=$query->where('in_stock',true)->orderBy('price')->limit(10)->get();

        if($products->isEmpty()){
           return 'No product matching the given criteria.'; 
        }

        return $products->map(function($product){
            return "{$product->name} - NGN ".number_format($product->price)
            ." {$product->category} "." - {$product->description} ";
        })
        ->implode('\n\n');
        }
        catch(\Throwable $e){
            report($e);
            return 'Search Failed, please try again';
        }
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'category' => $schema->string()
            ->enum(['Electronics', 'Office Supplies', 'Furniture', 'Software', 'Hardware'])
            ->description('Product category to filter by'),

            'keyword' => $schema->string()
            ->description('Keyword to search in product name or description'),
            
            'max_price' => $schema->integer()
            ->description('Maximum product price in NGN '),
        ];
    }
}
