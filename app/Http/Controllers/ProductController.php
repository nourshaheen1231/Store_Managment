<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class ProductController extends Controller
{
    public function InsertNewProduct(Request $request)
    {
        $validation = $this->validation($request);
        if ($validation) return $validation;
        $data = new Product();
        $data->Arabic_name = $request->Arabic_name;
        $data->Arabic_description = $request->Arabic_description;
        $data->English_name = $request->English_name;
        $data->English_description = $request->English_description;
        $data->category_id = $request->category_id;
        if ($request->hasFile('photo')) {
            $path = $request->photo->store('images/products', 'public');
            $data->photo = '/storage/' . $path;
        }

        $data->save();
        //putting data inide cache as (product_number)
        Cache::put("product_{$data->id}", $data, now()->addMinutes(60));
        //this line to refresh cache when we put new product
        Cache::forget('products');
        return response()->json(
            [
                'message' => 'product insert successfully.',
            ],
            201
        );
    }

    ///////////
    public function UpdateProduct(Request $request)
    {
        $validation = $this->validation($request);
        if ($validation) return $validation;
        $product = Product::findorFail($request->id);
        if ($request->hasFile('photo')) {
            if ($product->photo) {
                $previousImagePath = public_path($product->photo);
                if (File::exists($previousImagePath)) {
                    File::delete($previousImagePath);
                }
            }
            $path = $request->photo->store('images/products', 'public');
            $product->photo = '/storage/' . $path;
        }
        $product->update($request->except(['photo']));
        $product->save();
        Cache::put("product_{$product->id}", $product, now()->addMinutes(60));
        //this line to refresh cache when we update old product
        Cache::forget('products');
        return response()->json(
            [
                'message' => 'product update successfully.'
            ],
            200
        );
    }

    /////////
    public function destroy(Request $request)
    {
        $product = Product::find($request->id);
        $product->delete();
        if ($product->photo) {
            $previousImagePath = public_path($product->photo);
            if (File::exists($previousImagePath)) {
                File::delete($previousImagePath);
            }
        }
        // as we delete this product we need to remove it from cache too
        Cache::forget("product_{$request->id}");
        //this line to refresh cache when we delete product
        Cache::forget('products');
        return response()->json([
            'message' => 'product deleted successfully.',
        ], 200);
    }

    //////
    public function ViewAllProducts()
    {
        //get language from user
        $language = app()->getLocale();
        //To improve website performance and speed up the loading of frequently accessed products, we retrieve product data from the cache
        $products = Cache::get('products');
        if (!$products) {
            $products = Product::all();
            //if these products not in cache we put them there
            Cache::put("products", $products, now()->addMinutes(60));
        }

        $response = [];
        foreach ($products as $product) {
            $category = Category::find($product->category_id);
            $response[] = [
                'id' => $product->id,
                'name' => $language === 'ar' ? $product->Arabic_name : $product->English_name,
                'description' => $language === 'ar' ? $product->Arabic_description : $product->English_description,
                'photo' => $product->photo,
                'category' => $language === 'ar' ? $category->Arabic_name : $category->English_name,
            ];
        }
        return response()->json($response, 200);
    }

    ////////
    public function show(Request $request)
    {
        $language = app()->getLocale();
        $product = Cache::get("product_{$request->id}");
        if (!$product) {
            $product = Product::findOrFail($request->id);
            Cache::put("product_{$request->id}", $product, now()->addMinutes(60));
        }
        $category = Category::find($product->category_id);
        return response()->json([
            'id' => $product->id,
            'name' => $language === 'ar' ? $product->Arabic_name : $product->English_name,
            'description' => $language === 'ar' ? $product->Arabic_description : $product->English_description,
            'photo' => $product->photo,
            'category' => $language === 'ar' ? $category->Arabic_name : $category->English_name,
        ], 200);
    }

    ///////
    public function validation($request)
    {
        $validator = Validator::make($request->all(), [
            'Arabic_name' => 'string',
            'Arabic_description' => 'string',
            'English_name' => 'string',
            'English_description' => 'string',
            'category_id' => 'integer',
            'photo' => 'nullable|image',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validation Error.', 'errors' => $validator->errors()], 422);
        }
    }
}
