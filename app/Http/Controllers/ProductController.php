<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;


class ProductController extends Controller
{

    public function index(Request $request)
    {
        $query = Product::query();

        if ($search = $request->get('search')) {
            $query->where('name', 'like', "%$search%")
                  ->orWhere('code', 'like', "%$search%");
        }
        $products = $query->latest()->paginate(10);

        if ($request->header('HX-Request')) {
            return view('products._table', compact('products'));
        }

        return view('products.index', compact('products'));
    }


    public function create()
    {
        return view('products.create_form');
    }


    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code'  => 'required|string|max:10|unique:products',
            'name'  => 'required|string|max:50',
            'price' => 'required|numeric|min:1',
        ]);

        if ($validator->fails()) {
            $errorString = implode('<br>', $validator->errors()->all());
            return response($errorString, 422)
                ->header('Content-Type', 'text/plain'); // Explicitly set content type
        }

        $product = Product::create($validator->validated());

        return response(
            view('products._product_row', compact('product'))
        )->header('HX-Trigger', json_encode([
            'showToast' => [
                'message' => 'Product saved successfully.',
                'type' => 'success' //'danger','warning'
            ],
            'closeModal' => true
        ]));
    }


    public function edit(Product $product)
    {
        return view('products.edit_form', compact('product'));
    }


    public function update(Request $request, Product $product)
    {
        $validator = Validator::make($request->all(), [
            'code'  => 'required|string|max:10|unique:products,code,' . $product->id,
            'name'  => 'required|string|max:50',
            'price' => 'required|numeric|min:1',
        ]);

        if ($validator->fails()) {
            $errorString = implode('<br>', $validator->errors()->all());
            return response($errorString, 422)
                ->header('Content-Type', 'text/plain'); // Explicitly set content type
        }

        $product->update($validator->validated());

        $updatedProduct = Product::find($product->id);

        return response(
            view('products._product_row', ['product' => $updatedProduct])
        )->header('HX-Trigger', json_encode([
            'showToast' => [
                'message' => 'Product updated successfully.',
                'type' => 'success' //'danger','warning'
            ],
            'closeModal' => true
        ]));
    }


    public function destroy(Product $product)
    {
        $product->delete();

        return response(null, 200)
            ->header('HX-Trigger', json_encode([
                'showToast' => [
                    'message' => '🗑️ Product deleted.',
                    'type' => 'success' //'danger','warning'
                ]
            ]));
    }
}
