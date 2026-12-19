<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProductSizeChart;

class ProductSizeChartController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'columns' => 'required|array',
            'rows' => 'required|array',
        ]);

        $chart = ProductSizeChart::updateOrCreate(
            ['product_id' => $request->product_id],
            [
                'chart_columns' => $request->columns,
                'chart_rows' => $request->rows,
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Size chart saved successfully',
            'data' => $chart
        ]);
    }

    // GET (Customer Side)
    public function show($productId)
    {
        try {
            $chart = ProductSizeChart::where('product_id', $productId)->first();

            if (!$chart) {
                return response()->json([
                    'success' => false,
                    'message' => 'Chart not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'columns' => $chart->chart_columns, // cast already handle karega
                    'rows' => $chart->chart_rows
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error($e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Something went wrong'
            ], 500);
        }
    }
}
