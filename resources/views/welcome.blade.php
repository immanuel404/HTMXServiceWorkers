<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">

    <div class="card text-center p-4 shadow-sm">
        <div class="card-body">
            <p class="card-text text-muted mb-4">
                Using Laravel, HTMX, and Bootstrap 5.
            </p>
            <a href="{{ route('products.index') }}" class="btn btn-dark px-4 py-2">
                🚀 Go to Products
            </a>
        </div>
    </div>

</body>
</html>
