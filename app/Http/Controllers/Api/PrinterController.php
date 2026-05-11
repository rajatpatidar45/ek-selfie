<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Printer;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

    public function heartbeat(Request $request)
    {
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
            $printer = Printer::query()
                ->where('printer_name', $validated['printer_name'])
                ->where('booth_name', $validated['booth_name'])
                ->first();

            if (!$printer) {
                return response()->json([
                    'message' => 'Printer not found.',
                ], 404);
            }

            // $now = now();
            // $previousPcStatus = $this->resolvePcStatus($printer->heartbeat_updated_at, $now);

            $printer->fill([
                'total_pages' => $validated['total_pages'],
                'remaining_pages' => $validated['remaining_pages'],
                'status' => $validated['status'],
                'heartbeat_updated_at' => now(),
            ])->save();

            // $currentPcStatus = $this->resolvePcStatus($printer->heartbeat_updated_at, $now);
            // if ($previousPcStatus !== $currentPcStatus) {
            //     $activity = activity()
            //         ->performedOn($printer)
            //         ->event('updated')
            //         ->withProperties([
            //             'old' => [
            //                 'pc_status' => $previousPcStatus,
            //             ],
            //             'attributes' => [
            //                 'pc_status' => $currentPcStatus,
            //             ],
            //         ]);

            //     if (Auth::check()) {
            //         $activity->causedBy(Auth::user());
            //     }

            //     $activity->log('pc_status_changed');
            // }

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

    public function refillReset(Request $request)
    {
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
                $printer,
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
                    $printer,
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
        Printer $printer,
        string $subject,
        string $view,
        string $boothName,
        string $printerName,
        int $availablePages,
        string $remainingCapacity
    ): void {
        $recipients = $this->resolvePrinterAlertRecipients($printer);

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

    private function resolvePrinterAlertRecipients(Printer $printer): array
    {
        $emails = $this->extractEmails($printer->alert_emails);

        if (!empty($emails)) {
            return array_values(array_unique($emails));
        }

        Log::info('No printer alert recipients configured for this printer.', [
            'printer_id' => $printer->id,
            'printer_name' => $printer->printer_name,
            'booth_name' => $printer->booth_name,
        ]);
        return [];
    }

    private function formatRemainingCapacity(int $remainingPages, int $totalPages): string
    {
        if ($totalPages <= 0) {
            return '0%';
        }

        return round(($remainingPages / $totalPages) * 100, 2) . '%';
    }

    private function extractEmails(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), function ($email) {
            return filter_var($email, FILTER_VALIDATE_EMAIL);
        }));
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
            'heartbeat_updated_at' => $printer->heartbeat_updated_at,
            'created_at' => $printer->created_at,
            'updated_at' => $printer->updated_at,
            'booth_name' => $printer->booth_name,
        ];
    }

    public function sendMail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'printer_name' => 'required|string|max:255',
            'booth_name' => 'required|string|max:255',
            'total_pages' => 'required|integer|min:0',
            'remaining_pages' => 'required|integer|min:0|lte:total_pages',
        ]);

        if ($validator->fails()) {
            Log::warning('Validation failed for printer mail request.', [
                'errors' => $validator->errors(),
            ]);
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $validated = $validator->validated();
            $printer = Printer::query()
                ->where('printer_name', $validated['printer_name'])
                ->where('booth_name', $validated['booth_name'])
                ->first();

            if (!$printer) {
                return response()->json([
                    'message' => 'Printer not found.',
                ], 404);
            }

            $alert = $this->sendLowPageAlertFromPayload(
                $printer,
                (int) $validated['total_pages'],
                (int) $validated['remaining_pages']
            );

            return response()->json([
                'message' => $alert ? 'Printer mail sent successfully.' : 'No printer mail sent.',
                'data' => [
                    'printer_name' => $printer->printer_name,
                    'booth_name' => $printer->booth_name,
                    'threshold' => $alert['threshold'] ?? null,
                    'remaining_capacity' => $alert['remaining_capacity'] ?? $this->formatRemainingCapacity(
                        (int) $validated['remaining_pages'],
                        (int) $validated['total_pages']
                    ),
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Failed to send printer mail.', [
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'Failed to send printer mail.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function sendLowPageAlertFromPayload(Printer $printer, int $totalPages, int $remainingPages): ?array
    {
        if ($totalPages <= 0) {
            return null;
        }

        $remainingPercent = (int) floor(($remainingPages / $totalPages) * 100);

        foreach (self::LOW_PAGE_ALERT_RULES as $rule) {
            $threshold = $rule['threshold'];

            if (
                floor($totalPages * $threshold  / 100) == $remainingPages
            ) {
                $subject = ($threshold === 0) ? 'Printer out of pages!' : 'Printer low pages alert';

                $this->sendPrinterMail(
                    $printer,
                    $subject,
                    'email.printer_alert_mail',
                    $printer->booth_name,
                    $printer->printer_name,
                    $remainingPages,
                    $remainingPercent . '%'
                );

                return [
                    'threshold' => $threshold,
                    'remaining_capacity' => $remainingPercent . '%',
                ];
            }
        }

        return null;
    }

    private function resolvePcStatus(?CarbonInterface $heartbeatUpdatedAt, ?CarbonInterface $now = null): string
    {
        if (!$heartbeatUpdatedAt) {
            return 'Offline';
        }

        $offlineAfterSeconds = max((int) config('printer.heartbeat_offline_after_seconds', 60), 1);
        $reference = $now ?? now();

        return $heartbeatUpdatedAt->diffInSeconds($reference) >= $offlineAfterSeconds
            ? 'Offline'
            : 'Online';
    }
}
