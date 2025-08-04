{{-- resources/views/products/_product_row.blade.php --}}

<tr id="product-{{ $product->id }}">
    <td>{{ $product->code }}</td>
    <td>{{ $product->name }}</td>
    <td class="text-end">{{ number_format($product->price, 2) }}</td>
    <td class="text-end">
        <button class="btn btn-sm btn-secondary"
            hx-get="{{ route('products.edit', $product) }}"
            hx-target="#modal-content"
            hx-swap="innerHTML">
            Edit
        </button>

        <button class="btn btn-sm btn-danger"
            hx-delete="{{ route('products.destroy', $product) }}"
            hx-confirm="Are you sure?"
            hx-target="#product-{{ $product->id }}"
            hx-swap="delete"
            hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'>
            Delete
        </button>
    </td>
</tr>
