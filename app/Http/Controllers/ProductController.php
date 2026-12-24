<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Services\ProductStore;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly ProductStore $store)
    {
    }

    public function index(): View
    {
        return view('products.index');
    }

    public function list(): JsonResponse
    {
        return $this->respond();
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $this->store->create($request->validated());

        return $this->respond(201);
    }

    public function update(ProductRequest $request, string $id): JsonResponse
    {
        abort_if($this->store->update($id, $request->validated()) === null, 404, 'Product not found.');

        return $this->respond();
    }

    private function respond(int $status = 200): JsonResponse
    {
        $products = $this->store->all();

        return response()->json([
            'products' => $products,
            'grand_total' => round(array_sum(array_column($products, 'total_value')), 2),
        ], $status);
    }
}
