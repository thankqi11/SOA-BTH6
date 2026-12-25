<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;

final class MedicineController extends Controller
{
    public function index(CatalogService $catalog)
    {
        $products = $catalog->available($this->token());
        return $this->jsonRoute() ? response()->json($products) : view('medicines.index', compact('products'));
    }
}
