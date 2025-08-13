<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::orderBy('name')->get();
        return response()->json($products);
    }


    public function store(Request $request)
    {
    try {
            $validatedData = $request->validate([
                'code' => 'required|unique:products|max:255',
                'name' => 'required|max:255',
                'price' => 'required|numeric|min:0',
            ]);

            $product = Product::create($validatedData);

            return response()->json([
                'message' => 'Product created successfully.',
                'product' => $product
            ], Response::HTTP_CREATED);

        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An unexpected error occurred.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    public function show(Product $product)
    {
        return response()->json($product);
    }


    public function update(Request $request, Product $product)
    {
        try {
            $validatedData = $request->validate([
                'code' => 'required|max:255|unique:products,code,' . $product->id,
                'name' => 'required|max:255',
                'price' => 'required|numeric|min:0',
            ]);

            $product->update($validatedData);

            return response()->json([
                'message' => 'Product updated successfully.',
                'product' => $product
            ], Response::HTTP_OK);

        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors()
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An unexpected error occurred.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    public function destroy(Product $product)
    {
        try {
            $product->delete();
            return response()->json([
                'message' => 'Product deleted successfully.'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to delete the product.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

}
