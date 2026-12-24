<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Product Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/products.css') }}" rel="stylesheet">
</head>
<body>
<main class="container py-5" style="max-width: 960px;">
    <h1 class="h3 mb-4">Product Inventory</h1>

    <div id="alert" class="alert d-none" role="alert"></div>

    <div class="card shadow-sm mb-5">
        <div class="card-body">
            <h2 class="h5 mb-3" id="form-title">Add a product</h2>
            <form id="product-form" novalidate
                  data-list-url="{{ route('products.list') }}"
                  data-store-url="{{ route('products.store') }}"
                  data-update-url="{{ url('products') }}">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Product name</label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="255" autocomplete="off">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-3">
                        <label for="quantity" class="form-label">Quantity in stock</label>
                        <input type="text" class="form-control" id="quantity" name="quantity" inputmode="numeric" autocomplete="off">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-3">
                        <label for="price" class="form-label">Price per item</label>
                        <input type="text" class="form-control" id="price" name="price" inputmode="decimal" autocomplete="off">
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary" id="submit-button">Submit</button>
                    <button type="button" class="btn btn-outline-secondary d-none" id="cancel-button">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle" id="products-table">
            <thead class="table-dark">
            <tr>
                <th>Product name</th>
                <th class="text-end">Quantity in stock</th>
                <th class="text-end">Price per item</th>
                <th>Datetime submitted</th>
                <th class="text-end">Total value number</th>
                <th class="text-center">Actions</th>
            </tr>
            </thead>
            <tbody></tbody>
            <tfoot>
            <tr class="fw-bold">
                <td colspan="4" class="text-end">Sum total</td>
                <td class="text-end" id="grand-total">0.00</td>
                <td></td>
            </tr>
            </tfoot>
        </table>
    </div>
</main>
<script src="{{ asset('js/products.js') }}"></script>
</body>
</html>
