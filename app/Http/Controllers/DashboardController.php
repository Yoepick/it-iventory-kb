<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'customers' => 0,
            'suppliers' => 0,
            'raw_materials' => 0,
            'semi_finished' => 0,
            'finished_goods' => 0,
            'employees' => 0,
            'boms' => 0,
        ];

        return view('dashboard', compact('stats'));
    }
}