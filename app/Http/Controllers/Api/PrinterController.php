<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Printer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

class PrinterController extends Controller
{
    private const LOW_PAGE_ALERT_RULES = [
        ['threshold' => 10, 'column' => 'alert_1'],
        ['threshold' => 5, 'column' => 'alert_2'],
        ['threshold' => 3, 'column' => 'alert_3'],
        ['threshold' => 0, 'column' => 'alert_4'],
    ];

    private function authorizePrinterAgent(Request $request)
    {
        $expectedToken = (string) env('PRINTER_AGENT_TOKEN');
        if ($expectedToken === '') {
            return null;
        }

        $providedToken = (string) $request->header('X-Printer-Agent-Token', '');
        if (!hash_equals($expectedToken, $providedToken)) {
            return response()->json(['message' => 'Unauthorized agent'], 401);
        }

        return null;
    }

    public function heartbeat(Request $request)
    {
        if ($authResponse = $this->authorizePrinterAgent($request)) {
            return $authResponse;
        }

        $validator = Validator::make($request->all(), [
            'printer_name' => 'required|string|max:255',
            'booth_name' => 'required|string|max:255',
            'total_pages' => 'required|integer|min:0',
            'remaining_pages' => 'required|integer|min:0|lte:total_pages',
            'status' => 'required|integer|in:0,1',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }
        try {
            $validated = $validator->validated();
            $printer = Printer::updateOrCreate(
                ['printer_name' => $validated['printer_name'], 'booth_name' => $validated['booth_name']],
                [
                    'total_pages' => $validated['total_pages'],
                    'remaining_pages' => $validated['remaining_pages'],
                    'status' => $validated['status'],
                ]
            );
            $this->enforceZeroRemainingPolicies($printer);
            $this->logLowPageAlert($printer);

            return response()->json([
                'message' => 'Printer heartbeat recorded.',
                'data' => $printer,
            ]);
        } catch (Throwable $e) {
            Log::error('Failed to process printer heartbeat.', [
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Failed to process printer heartbeat.',
                'error' => $e->getMessage(),
            ], 500);
        }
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
                    'updated_at',
                ]);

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

    public function refillReset(Request $request)
    {
        if ($authResponse = $this->authorizePrinterAgent($request)) {
            return $authResponse;
        }

        $validator = Validator::make($request->all(), [
            'printer_name' => 'required|string|max:255',
            'booth_name' => 'required|string|max:255',
            'total_pages' => 'nullable|integer|min:0',
            'remaining_pages' => 'nullable|integer|min:0|lte:total_pages',
        ]);
        if ($validator->fails()) {
            Log::warning('Validation failed for printer refill reset request.', [
                'errors' => $validator->errors(),
            ]);
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }
        $validated = $validator->validated();

        try {
            $printer = Printer::query()
                ->where('printer_name', $validated['printer_name'])->where('booth_name', $validated['booth_name'])
                ->first();

            if (!$printer) {
                Log::warning('Printer not found for refill reset request.', [
                    'printer_name' => $validated['printer_name'],
                    'booth_name' => $validated['booth_name'],
                ]);
                return response()->json([
                    'message' => 'Printer not found.',
                ], 404);
            }

            $printer->fill([
                'alert_4' => null,
                'alert_3' => null,
                'alert_2' => null,
                'alert_1' => null,
                'reset_flag' => false,
                'total_pages' => $request->input('total_pages') ?? 400,
                'remaining_pages' => $request->input('remaining_pages') ?? 400,
            ])->save();

            $this->sendPrinterMail(
                'Printer refill reset',
                'email.printer_refill_reset_mail',
                $printer->booth_name,
                $printer->printer_name,
                (int) $printer->remaining_pages,
                $this->formatRemainingCapacity((int) $printer->remaining_pages, (int) $printer->total_pages)
            );

            return response()->json([
                'message' => 'Printer refill reset recorded.',
                'data' => $printer->fresh(),
            ]);
        } catch (Throwable $e) {
            Log::error('Failed to process printer refill reset.', [
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Failed to process printer refill reset.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function logLowPageAlert(Printer $printer): void
    {
        if ($printer->total_pages <= 0) {
            return;
        }
        $remainingPercent = ((int) $printer->remaining_pages / (int) $printer->total_pages) * 100;
        foreach (self::LOW_PAGE_ALERT_RULES as $rule) {
            $threshold = $rule['threshold'];
            $column = $rule['column'];

            if ($remainingPercent <= $threshold && is_null($printer->{$column})) {
                $printer->fill([$column => now()])->save();
                $subject = ($threshold === 0) ? 'Printer out of pages!' : 'Printer low pages alert';

                $this->sendPrinterMail(
                    $subject,
                    'email.printer_alert_mail',
                    $printer->booth_name,
                    $printer->printer_name,
                    (int) $printer->remaining_pages,
                    round($remainingPercent, 2) . '%'
                );

                break;
            }
        }
    }

    private function sendPrinterMail(
        string $subject,
        string $view,
        string $boothName,
        string $printerName,
        int $availablePages,
        string $remainingCapacity
    ): void {
        $recipients = $this->resolvePrinterAlertRecipients();

        if (empty($recipients)) {
            return;
        }

        try {
            Mail::send($view, [
                'booth_name' => $boothName,
                'printer_name' => $printerName,
                'available_pages' => $availablePages,
                'remaining_capacity' => $remainingCapacity,
            ], function ($message) use ($subject, $recipients) {
                $message->to($recipients)->subject($subject);
            });
        } catch (Throwable $e) {
            Log::error('Failed to send printer alert mail.', [
                'subject' => $subject,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function resolvePrinterAlertRecipients(): array
    {
        $fromEnv = (string) env('PRINTER_ALERT_EMAILS', '');
        $emails = array_filter(array_map('trim', explode(',', $fromEnv)));

        if (!empty($emails)) {
            return array_values(array_unique($emails));
        }
        Log::info('No printer alert recipients configured in environment variable PRINTER_ALERT_EMAILS.');
        return [];
    }

    private function formatRemainingCapacity(int $remainingPages, int $totalPages): string
    {
        if ($totalPages <= 0) {
            return '0%';
        }

        return round(($remainingPages / $totalPages) * 100, 2) . '%';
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

    public function getDetails(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'printer_name' => 'nullable|string|max:255',
                'booth_name' => 'nullable|string|max:255',
            ]);

            if ($validator->fails()) {
                Log::warning('Validation failed for printer details request.', [
                    'errors' => $validator->errors(),
                ]);
                return response()->json([
                    'message' => 'Validation failed.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $printerQuery = Printer::query()
                ->orderBy('created_at', 'desc');

            if ($request->filled('printer_name') && $request->filled('booth_name')) {
                $printerQuery->where('printer_name', $request->input('printer_name'))
                    ->where('booth_name', $request->input('booth_name'));
                $printer = $printerQuery->first();
                if (!$printer) {
                    return response()->json([
                        'message' => 'Printer not found.',
                    ], 404);
                }
                return $this->transformPrinter($printer);
            }

            $printer = $printerQuery->get();

            if ($request->filled('printer_name') && $printer->isEmpty()) {
                return response()->json([
                    'message' => 'Printer not found.',
                ], 404);
            }

            return $printer->map(fn(Printer $printerRecord) => $this->transformPrinter($printerRecord))->values();
        } catch (Throwable $e) {
            Log::error('Failed to retrieve printer details.', [
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Failed to retrieve printer details.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function transformPrinter(Printer $printer): array
    {
        return [
            'id' => $printer->id,
            'printer_name' => $printer->printer_name,
            'total_pages' => $printer->total_pages,
            'remaining_pages' => $printer->remaining_pages,
            'printer_status' => $printer->status,
            'print_module_active' => $printer->print_module_active,
            'automation_enabled' => $printer->automation_enabled,
            'reset_flag' => $printer->reset_flag,
            'created_at' => $printer->created_at,
            'updated_at' => $printer->updated_at,
            'booth_name' => $printer->booth_name,
        ];
    }
}
