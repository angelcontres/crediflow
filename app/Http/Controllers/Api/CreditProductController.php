<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CreditProduct;
use Illuminate\Http\JsonResponse;

class CreditProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = CreditProduct::query()
            ->active()
            ->orderBy('min_amount')
            ->get();

        return response()->json([
            'data' => $products,
        ]);
    }
}
