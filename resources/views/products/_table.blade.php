<table class="table table-bordered">
    <thead>
        <tr>
            <th>Code</th>
            <th>Name</th>
            <th class="text-end">Price</th>
            <th class="text-end">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($products as $product)
            @include('products._product_row', ['product' => $product])
        @endforeach
    </tbody>
</table>
{{ $products->withQueryString()->links('pagination::bootstrap-5') }}
