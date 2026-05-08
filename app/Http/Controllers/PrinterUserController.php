<?php

namespace App\Http\Controllers;

use App\Models\Printer;
use App\Models\User;
use App\Utils\Constants;
use Exception;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class PrinterUserController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $printerUsers = User::select('id', 'name', 'email')
                ->where('role', Constants::ROLE_PRINTER)
                ->orderByDesc('id')
                ->get();

            return DataTables::of($printerUsers)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    return '<button type="button" class="btn btn-danger delete-data btn-sm" '
                        .'onclick="ConfirmForDeletePrinterUser(\''.route('printer.users.destroy', ['user' => $row['id']]).'\')">'
                        .'<i class="fa fa-trash"></i></button>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('printer.users');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|confirmed|min:8',
        ]);

        try {
            User::create([
                'name' => $request->input(Constants::USER_NAME),
                'email' => $request->input(Constants::USER_EMAIL),
                'password' => bcrypt($request->input(Constants::USER_PASSWORD)),
                'role' => Constants::ROLE_PRINTER,
            ]);
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Printer user saved successfully!');
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($user->role === Constants::ROLE_PRINTER, 404);

        $assignedPrinter = Printer::query()
            ->select('id', 'booth_name', 'printer_name')
            ->where('user_id', $user->id)
            ->first();

        if ($assignedPrinter) {
            $message = 'This printer user is assigned to printer '
                .$assignedPrinter->booth_name.' - '.$assignedPrinter->printer_name
                .'. You cannot delete it.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                ], 422);
            }

            return redirect()->back()->with('error', $message);
        }

        $user->forceDelete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Printer user deleted successfully!',
            ]);
        }

        return redirect()->back()->with('success', 'Printer user deleted successfully!');
    }
}
