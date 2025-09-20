<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Invoice;
use App\Models\SessionAttendance;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $branchId = (int) $request->get('branch_id', 1); 

        $monthStart = now()->startOfMonth()->startOfDay();
        $nextMonthStart = $monthStart->copy()->addMonth()->startOfDay();

        // For DATE column filtering on attendance
        $monthStartDate = $monthStart->toDateString();
        $nextMonthStartDate = $nextMonthStart->toDateString();

        $invoiceAgg = DB::table('invoices')
            ->where('branch_id', $branchId)
            ->selectRaw('
                COALESCE(SUM(CASE WHEN status = ? AND created_at >= ? AND created_at < ? THEN amount ELSE 0 END), 0) AS totalRevenue,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS unpaidInvoices
            ', ['paid', $monthStart, $nextMonthStart, 'unpaid'])
            ->first();

        $totalRevenue = (float) ($invoiceAgg->totalRevenue ?? 0.0);
        $unpaidInvoices = (int) ($invoiceAgg->unpaidInvoices ?? 0);

        //  New users this month
        $newUsers = DB::table('users')
            ->where('branch_id', $branchId)
            ->where('created_at', '>=', $monthStart)
            ->where('created_at', '<', $nextMonthStart)
            ->count();

        $sessionAttendance = DB::table('session_attendance')
            ->where('branch_id', $branchId)
            ->where('attended_day', '>=', $monthStartDate)
            ->where('attended_day', '<', $nextMonthStartDate)
            ->select('attended_day as date', DB::raw('COUNT(*) as total'))
            ->groupBy('attended_day')
            ->orderBy('attended_day')
            ->get();

        return view('dashboard.index', [
            'totalRevenue' => $totalRevenue,
            'unpaidInvoices' => $unpaidInvoices,
            'newUsers' => $newUsers,
            'sessionAttendance' => $sessionAttendance,
        ]);
    }
}

