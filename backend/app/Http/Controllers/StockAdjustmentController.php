<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockAdjustment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class StockAdjustmentController extends Controller
{
    public function index(Product $product): JsonResponse
    {
        $adjustments = $product->stockAdjustments()
            ->with('user:id,name,email')
            ->latest('id')
            ->get();

        return response()->json([
            'message' => 'Stock adjustments retrieved successfully',
            'data' => $adjustments,
        ], 200);
    }

    public function store(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reference_code' => ['required', 'string', 'max:50', 'unique:stock_adjustments,reference_code'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        [$adjustment, $updatedStock] = DB::transaction(function () use ($request, $product, $validated) {
            $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);

            if ($validated['type'] === 'out') {
                $todayOutboundCount = StockAdjustment::where('product_id', $lockedProduct->id)
                    ->where('type', 'out')
                    ->whereDate('created_at', now()->toDateString())
                    ->count();

                if ($todayOutboundCount >= 3) {
                    throw ValidationException::withMessages([
                        'type' => ['Batas maksimal 3 penyesuaian stok keluar per hari untuk produk ini telah tercapai.'],
                    ]);
                }

                if ($lockedProduct->stock < $validated['quantity']) {
                    throw ValidationException::withMessages([
                        'quantity' => ['Stok produk tidak mencukupi untuk penyesuaian keluar.'],
                    ]);
                }

                $lockedProduct->stock -= $validated['quantity'];
            } else {
                $lockedProduct->stock += $validated['quantity'];
            }

            $lockedProduct->save();

            $record = StockAdjustment::create([
                'product_id' => $lockedProduct->id,
                'user_id' => $request->user()->id,
                'type' => $validated['type'],
                'quantity' => $validated['quantity'],
                'reference_code' => $validated['reference_code'],
                'reason' => $validated['reason'],
            ]);

            return [$record, $lockedProduct->stock];
        });

        Log::info('Stock adjustment recorded', [
            'actor' => $request->user()->id,
            'ip_address' => $request->ip(),
            'action' => 'store_stock_adjustment',
            'product_id' => $product->id,
            'type' => $adjustment->type,
            'quantity' => $adjustment->quantity,
            'reference_code' => $adjustment->reference_code,
            'current_stock' => $updatedStock,
        ]);

        return response()->json([
            'message' => 'Stock adjustment recorded successfully',
            'data' => $adjustment->load('user:id,name,email'),
            'current_stock' => $updatedStock,
        ], 201);
    }
}
