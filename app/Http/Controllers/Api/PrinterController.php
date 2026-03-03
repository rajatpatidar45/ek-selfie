<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Printer;
use Illuminate\Http\Request;

class PrinterController extends Controller
{
    public function heartbeat(Request $request)
    {
        $validated = $request->validate([
            'printer_name' => 'required|string|max:255',
            'total_pages' => 'required|integer|min:0',
            'remaining_pages' => 'required|integer|min:0|lte:total_pages',
            'status' => 'required|integer|in:0,1', // Assuming status is either 0 (offline) or 1 (online)
        ]);

        $printer = Printer::updateOrCreate(
            ['printer_name' => $validated['printer_name']],
            [
                'total_pages' => $validated['total_pages'],
                'remaining_pages' => $validated['remaining_pages'],
                'status' => $validated['status'],
            ]
        );

        return response()->json([
            'message' => 'Printer heartbeat recorded.',
            'data' => $printer,
        ]);
    }

    public function stats()
    {
        $printers = Printer::query()
            ->orderBy('created_at', 'desc')
            ->get(['id', 'printer_name', 'total_pages', 'remaining_pages', 'status', 'updated_at']);

        return response()->json([
            'data' => $printers,
        ]);
    }
}
