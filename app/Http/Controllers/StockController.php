<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index()
    {
        $stockMovements = StockMovement::all();
        return response()->json($stockMovements);
    }

    public function show(StockMovement $stockMovement)
    {
        return response()->json($stockMovement);
    }

    public function store(Request $request)
    {
        $stockMovements = StockMovement::create($request->all());
        return response()->json($stockMovements, 201);
    }

    public function update(Request $request, StockMovement $stockMovement)
    {
        $stockMovement->update($request->all());
        return response()->json($stockMovement);
    }

    public function destroy(StockMovement $stockMovement)
    {
        $stockMovement->delete();
        return response()->json(null, 204);
    }
}

