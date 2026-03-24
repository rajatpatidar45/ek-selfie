<?php

namespace App\Http\Controllers;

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
                ->get();

            return DataTables::of($printerUsers)
                ->addIndexColumn()
                ->addColumn('action', function ($row) {
                    return '<a href="'.route('printer.users.destroy', ['user' => $row['id']]).'" '
                        .'onclick="return ConfirmForDeletePrinterUser()" class="btn btn-sm theme-color delete-data">'
                        .'<i class="fa fa-trash"></i></a>';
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

    public function destroy(User $user)
    {
        abort_unless($user->role === Constants::ROLE_PRINTER, 404);

        $user->forceDelete();

        return redirect()->back()->with('success', 'Printer user deleted successfully!');
    }
}
