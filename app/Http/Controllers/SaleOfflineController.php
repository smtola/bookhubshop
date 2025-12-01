<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SaleOffline;

class SaleOfflineController extends Controller
{
    public function index()
    {
        $sale_offlins = SaleOffline::all();
        return response()->json($sale_offlines);
    }

    public function show(SaleOffline $sale_offline)
    {
        return response()->json($sale_offline);
    }

    public function store(Request $request)
    {
        $sale_offlines = SaleOffline::create($request->all());
        return response()->json($sale_offlines, 201);
    }

    public function update(Request $request, SaleOffline $sale_offline)
    {
        $sale_offline->update($request->all());
        return response()->json($sale_offline);
    }

    public function destroy(SaleOffline $sale_offline)
    {
        $sale_offline->delete();
        return response()->json(null, 204);
    }
}
