<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use Illuminate\Http\JsonResponse;

class DeliveryLogController extends Controller
{
    public function index(int $shipmentId): JsonResponse
    {
        $logs = Shipment::findOrFail($shipmentId)->logs()->with('updater')->latest()->get();

        return response()->json($logs);
    }
}
