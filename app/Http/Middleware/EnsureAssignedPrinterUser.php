<?php

namespace App\Http\Middleware;

use App\Models\Printer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class EnsureAssignedPrinterUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $authenticatedUser = $request->user();
        // Log::info('user', ['user' => $authenticatedUser]);
        // Log::info("Authenticated user ID: " . ($authenticatedUser ? $authenticatedUser->getAuthIdentifier() : 'None'));

        if (!$authenticatedUser) {
            return response()->json([
                'message' => 'Unauthorized.',
            ], 401);
        }

        $boothName = (string) $request->input('booth_name', '');
        $printerName = (string) $request->input('printer_name', '');

        if ($boothName === '' || $printerName === '') {
            return response()->json([
                'message' => 'booth_name and printer_name are required for printer authorization.',
            ], 422);
        }

        $printer = Printer::query()
            ->select('id', 'user_id', 'booth_name', 'printer_name')
            ->where('booth_name', $boothName)
            ->where('printer_name', $printerName)
            ->first();

        if (!$printer) {
            return response()->json([
                'message' => 'Printer not found.',
            ], 404);
        }

        if (is_null($printer->user_id)) {
            return response()->json([
                'message' => 'This printer is not assigned to any printer user.',
            ], 403);
        }

        if ((int) $printer->user_id !== (int) $authenticatedUser->getAuthIdentifier()) {
            return response()->json([
                'message' => 'You are not authorized to access this printer.',
            ], 403);
        }

        $request->attributes->set('authorized_printer', $printer);

        return $next($request);
    }
}
