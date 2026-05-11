<?php

namespace App\Http\Controllers;

use App\Models\Printer;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Utils\Constants;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;
use Illuminate\Support\Facades\Auth;

class PrinterController extends Controller
{
    public function index()
    {
        $printers = $this->printerQueryForCurrentUser()
            ->with('user:id,email')
            ->orderBy('created_at', 'desc')
            ->get([
                'id',
                'printer_name',
                'booth_name',
                'user_id',
                'total_pages',
                'remaining_pages',
                'status',
                'print_module_active',
                'automation_enabled',
                'reset_flag',
                'alert_emails',
                'heartbeat_updated_at',
                'updated_at',
            ])
            ->map(fn(Printer $printer) => $this->transformPrinter($printer));

        $printerUsers = User::query()
            ->where('role', Constants::ROLE_PRINTER)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('printer.index', compact('printers', 'printerUsers'));
    }

    public function alerts()
    {
        $printers = $this->printerQueryForCurrentUser()
            ->with('user:id,email')
            ->orderBy('created_at', 'desc')
            ->get([
                'id',
                'printer_name',
                'booth_name',
                'user_id',
                'alert_emails',
                'updated_at',
            ]);

        return view('printer.alerts', compact('printers'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'booth_name' => 'required|string|max:255',
            'printer_name' => 'required|string|max:255',
            'user_id' => 'required|integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Validation failed.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect()->back()->withErrors($validator, 'createPrinter')->withInput();
        }

        $validated = $validator->validated();
        $printerUser = User::query()->findOrFail($validated['user_id']);

        if ($printerUser->role !== Constants::ROLE_PRINTER) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Validation failed.',
                    'errors' => [
                        'user_id' => ['Selected user must be a printer user.'],
                    ],
                ], 422);
            }

            return redirect()->back()->withErrors([
                'user_id' => 'Selected user must be a printer user.',
            ], 'createPrinter')->withInput();
        }

        $existingPrinter = Printer::query()
            ->where('booth_name', $validated['booth_name'])
            ->where('printer_name', $validated['printer_name'])
            ->first();

        if ($existingPrinter) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Validation failed.',
                    'errors' => [
                        'printer_name' => ['This booth and printer name already exists.'],
                    ],
                ], 422);
            }

            return redirect()->back()->withErrors([
                'printer_name' => 'This booth and printer name already exists.',
            ], 'createPrinter')->withInput();
        }

        $existingPrinterForUser = Printer::query()
            ->where('user_id', $validated['user_id'])
            ->first();

        if ($existingPrinterForUser) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Validation failed.',
                    'errors' => [
                        'user_id' => ['Selected user is already assigned to another printer.'],
                    ],
                ], 422);
            }

            return redirect()->back()->withErrors([
                'user_id' => 'Selected user is already assigned to another printer.',
            ], 'createPrinter')->withInput();
        }

        Printer::create([
            'booth_name' => $validated['booth_name'],
            'printer_name' => $validated['printer_name'],
            'user_id' => $validated['user_id'],
            'total_pages' => 0,
            'remaining_pages' => 0,
            'status' => '0',
            'print_module_active' => false,
            'automation_enabled' => false,
            'reset_flag' => false,
            'alert_emails' => null,
            'heartbeat_updated_at' => null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Printer created successfully!',
            ]);
        }

        return redirect()->back()->with('success', 'Printer created successfully!');
    }

    public function stats()
    {
        try {
            $printerModels = $this->printerQueryForCurrentUser()
                ->with('user:id,email')
                ->orderBy('created_at', 'desc')
                ->get([
                    'id',
                    'printer_name',
                    'booth_name',
                    'user_id',
                    'total_pages',
                    'remaining_pages',
                    'status',
                    'print_module_active',
                    'automation_enabled',
                    'reset_flag',
                    'heartbeat_updated_at',
                    'updated_at',
                    'pc_status',
                ])
                ;
            foreach ($printerModels as $printer) {
                $derivedPcStatus = $this->resolvePcStatus($printer->heartbeat_updated_at);
                if ($printer->pc_status !== $derivedPcStatus) {
                    $printer->pc_status = $derivedPcStatus;
                    $printer->save();
                }
            }

            $printers = $printerModels
                ->map(fn(Printer $printer) => $this->transformPrinter($printer))
                ->values();

            return response()->json([
                'data' => $printers,
                'server_time' => now()->toIso8601String(),
                'app_timezone' => config('app.timezone'),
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

    public function destroy(Request $request, Printer $printer)
    {
        $printer->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Printer deleted successfully!',
            ]);
        }

        return redirect()->back()->with('success', 'Printer deleted successfully!');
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
            $user = Auth::user();
            if ($user && $user->role === Constants::ROLE_GUEST) {
                $guestPrinterIds = $this->getGuestPrinterIds($user);
                if (!in_array((int) $printer->id, $guestPrinterIds, true)) {
                    return response()->json([
                        'message' => 'Unauthorized printer access.',
                    ], 403);
                }
            }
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

    public function updateAlertRecipients(Request $request, Printer $printer)
    {
        $validator = Validator::make($request->all(), [
            'alert_emails' => ['nullable', 'string'],
        ]);

        $validator->after(function ($validator) use ($request) {
            $emails = $this->normalizeAlertEmails($request->input('alert_emails'));

            foreach ($emails as $email) {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $validator->errors()->add('alert_emails', 'Each recipient email must be valid.');
                    break;
                }
            }
        });

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'printerAlerts')->withInput();
        }

        $printer->fill([
            'alert_emails' => $this->formatAlertEmailsForStorage($request->input('alert_emails')),
        ])->save();

        return redirect()->route('printer.alerts.index')->with('success', 'Alert recipients updated successfully.');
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
        $pcStatus = $printer->pc_status ?? 'Offline';
        // $pcStatus = $this->resolvePcStatus($printer->heartbeat_updated_at);
        $printerStatus = $pcStatus === 'Online' && (string) $printer->status === '1'
            ? 'Online'
            : 'Offline';

        return [
            'id' => $printer->id,
            'printer_name' => $printer->printer_name,
            'selected_user' => optional($printer->user)->email,
            'total_pages' => $printer->total_pages,
            'remaining_pages' => $printer->remaining_pages,
            'status' => $printer->status,
            'pc_status' => $pcStatus,
            'printer_status' => $printerStatus,
            'print_module_active' => $printer->print_module_active,
            'automation_enabled' => $printer->automation_enabled,
            'reset_flag' => $printer->reset_flag,
            'alert_emails' => $printer->alert_emails,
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

    private function normalizeAlertEmails(?string $alertEmails): array
    {
        if ($alertEmails === null) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $alertEmails))));
    }

    private function formatAlertEmailsForStorage(?string $alertEmails): ?string
    {
        $emails = array_values(array_unique($this->normalizeAlertEmails($alertEmails)));

        if (empty($emails)) {
            return null;
        }

        return implode(',', $emails);
    }

    private function printerQueryForCurrentUser()
    {
        $query = Printer::query();
        $user = Auth::user();

        if ($user && $user->role === Constants::ROLE_GUEST) {
            $guestPrinterIds = $this->getGuestPrinterIds($user);
            if (!empty($guestPrinterIds)) {
                $query->whereIn('id', $guestPrinterIds);
            } else {
                $query->whereRaw('1=0');
            }
        }

        return $query;
    }

    private function getGuestPrinterIds(User $user): array
    {
        $ids = $user->guestPrinters()->pluck('printers.id')->map(fn($id) => (int) $id)->toArray();

        if (empty($ids) && !empty($user->guest_printer_id)) {
            $ids[] = (int) $user->guest_printer_id;
        }

        return array_values(array_unique($ids));
    }
}
