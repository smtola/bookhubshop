<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index()
    {
        $sales = sale::all();
        return response()->json($sales);
    }

    public function show(Sale $sale)
    {
        return response()->json($sale);
    }

    public function store(Request $request)
    {
        $sales = Sale::create($request->all());
        return response()->json($sales, 201);
    }

    public function update(Request $request, Sale $sale)
    {
        $sale->update($request->all());
        return response()->json($sale);
    }

    public function destroy(Sale $sale)
    {
        $sale->delete();
        return response()->json(null, 204);
    }
}

