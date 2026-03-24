<?php

namespace App\Http\Controllers;

use App\Models\Printer;
use App\Http\Controllers\Controller;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class PrinterController extends Controller
{
    public function index()
    {
        $printers = Printer::query()
            ->orderBy('created_at', 'desc')
            ->get([
                'id',
                'printer_name',
                'booth_name',
                'total_pages',
                'remaining_pages',
                'status',
                'print_module_active',
                'automation_enabled',
                'reset_flag',
                'heartbeat_updated_at',
                'updated_at',
            ])
            ->map(fn(Printer $printer) => $this->transformPrinter($printer));

        return view('printer.index', compact('printers'));
    }

    public function stats()
    {
        try {
            $printers = Printer::query()
                ->orderBy('created_at', 'desc')
                ->get([
                    'id',
                    'printer_name',
                    'booth_name',
                    'total_pages',
                    'remaining_pages',
                    'status',
                    'print_module_active',
                    'automation_enabled',
                    'reset_flag',
                    'heartbeat_updated_at',
                    'updated_at',
                ])
                ->map(fn(Printer $printer) => $this->transformPrinter($printer))
                ->values();

            return response()->json([
                'data' => $printers,
            ]);
        } catch (Throwable $e) {
            Log::error('Failed to retrieve printer stats.', [
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Failed to retrieve printer stats.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateToggle(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:printers,id',
            'field' => 'required|string|in:print_module_active,automation_enabled,reset_flag',
            'value' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        try {
            $printer = Printer::query()->findOrFail($validated['id']);
            $field = $validated['field'];
            $requestedValue = (bool) $validated['value'];

            if (
                (int) $printer->remaining_pages === 0
                && in_array($field, ['print_module_active', 'automation_enabled'], true)
                && $requestedValue
            ) {
                $printer->fill([
                    'print_module_active' => false,
                    'automation_enabled' => false,
                ])->save();

                return response()->json([
                    'message' => 'Cannot enable Print Flow or Automation when remaining pages are 0.',
                    'data' => $this->transformPrinter($printer->fresh()),
                ], 422);
            }

            $printer->{$field} = (bool) $validated['value'];
            $printer->save();
            $this->enforceZeroRemainingPolicies($printer);

            return response()->json([
                'message' => 'Printer setting updated successfully.',
                'data' => $this->transformPrinter($printer->fresh()),
            ]);
        } catch (Throwable $e) {
            Log::error('Failed to update printer toggle.', [
                'error' => $e->getMessage(),
                'printer_id' => $validated['id'] ?? null,
            ]);

            return response()->json([
                'message' => 'Failed to update printer toggle.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function enforceZeroRemainingPolicies(Printer $printer): void
    {
        if ((int) $printer->remaining_pages !== 0) {
            return;
        }

        if (!$printer->print_module_active && !$printer->automation_enabled) {
            return;
        }

        $printer->fill([
            'print_module_active' => false,
            'automation_enabled' => false,
        ])->save();
    }

    private function transformPrinter(Printer $printer): array
    {
        $pcStatus = $this->resolvePcStatus($printer->heartbeat_updated_at);
        $printerStatus = $pcStatus === 'Online' && (string) $printer->status === '1'
            ? 'Online'
            : 'Offline';

        return [
            'id' => $printer->id,
            'printer_name' => $printer->printer_name,
            'total_pages' => $printer->total_pages,
            'remaining_pages' => $printer->remaining_pages,
            'status' => $printer->status,
            'pc_status' => $pcStatus,
            'printer_status' => $printerStatus,
            'print_module_active' => $printer->print_module_active,
            'automation_enabled' => $printer->automation_enabled,
            'reset_flag' => $printer->reset_flag,
            'heartbeat_updated_at' => $printer->heartbeat_updated_at,
            'created_at' => $printer->created_at,
            'updated_at' => $printer->updated_at,
            'booth_name' => $printer->booth_name,
        ];
    }

    private function resolvePcStatus(?CarbonInterface $heartbeatUpdatedAt): string
    {
        if (!$heartbeatUpdatedAt) {
            return 'Offline';
        }

        $offlineAfterSeconds = max((int) config('printer.heartbeat_offline_after_seconds', 60), 1);

        return $heartbeatUpdatedAt->diffInSeconds(now()) >= $offlineAfterSeconds
            ? 'Offline'
            : 'Online';
    }
}
