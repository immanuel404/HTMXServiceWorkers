@extends('layouts.app')

@section('content')

    <h2 class="mb-4">All Products</h2>
    <hr/>

    <button class="btn btn-primary mb-3"
        hx-get="{{ route('products.create') }}"
        hx-target="#modal-content"
        hx-trigger="click"
        hx-swap="innerHTML">
        ➕ Add Product
    </button>

    <input type="text" class="form-control mb-3" placeholder="Search by name or code..."
        hx-get="{{ route('products.index') }}"
        hx-target="#product-table"
        hx-trigger="keyup changed delay:300ms"
        name="search"
        autocomplete="off">

    <div id="product-table">
        @include('products._table', ['products' => $products])
    </div>

    <br/>
    <a href="/" class="btn btn-dark btn-sm px-4 py-2">Go Back</a>
@endsection
