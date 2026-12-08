<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Kerangka dashboard; isi diambil dari GET /api/admin/dashboard (client-side rendering). */
    public function __invoke(): View
    {
        return view('admin.dashboard');
    }
}
