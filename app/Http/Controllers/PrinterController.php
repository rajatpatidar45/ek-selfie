<?php

namespace App\Http\Controllers;

use App\Models\Printer;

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
                'updated_at',
            ]);

        return view('printer.index', compact('printers'));
    }
}
