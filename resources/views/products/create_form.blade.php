{{-- resources/views/products/create_form.blade.php --}}

<div class="modal-header">
    <h5 class="modal-title">Add Product</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<form hx-post="{{ route('products.store') }}" hx-target="#product-table tbody" hx-swap="afterbegin">
    <div class="modal-body">

        <div id="error-messages"></div>
        @csrf

        <div class="mb-3">
            <label class="form-label">Code</label>
            <input type="text" name="code" class="form-control" value="{{ old('code') }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Price</label>
            <input type="number" name="price" class="form-control" step="0.01" value="{{ old('price') }}" required>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-primary">💾 Save</button>
    </div>
</form>
