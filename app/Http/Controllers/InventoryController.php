<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Product;
use App\Models\Shipment;

class InventoryController extends Controller
{
    public function index()
    {
        $shipments = Shipment::with('product')->latest()->take(10)->get();
        return view('inventory.scanner', compact('shipments'));
    }

    public function scan(Request $request)
    {
        $request->validate([
            'barcode' => 'required|string',
            'action' => 'required|string|in:scanned,shipped,received'
        ]);

        $product = Product::where('barcode', $request->barcode)->first();

        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Product not found for barcode: ' . $request->barcode], 404);
        }

        // Update stock based on action
        if ($request->action === 'shipped') {
            $product->decrement('stock');
        } elseif ($request->action === 'received') {
            $product->increment('stock');
        }

        $shipment = $product->shipments()->create([
            'status' => ucfirst($request->action)
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Successfully recorded ' . $request->action . ' for ' . $product->name,
            'product' => $product,
            'shipment' => $shipment
        ]);
    }
}
