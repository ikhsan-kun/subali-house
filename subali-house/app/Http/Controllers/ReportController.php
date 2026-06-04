<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reports.index');
    }

    public function revenue(Request $request)
    {
        $dateFrom = $request->date_from ?? now()->startOfMonth()->format('Y-m-d');
        $dateTo = $request->date_to ?? now()->format('Y-m-d');

        $dailyRevenue = Payment::selectRaw('DATE(paid_at) as date, SUM(amount) as total, COUNT(*) as count')
            ->whereBetween('paid_at', [$dateFrom, $dateTo . ' 23:59:59'])
            ->where('payment_status', 'success')
            ->groupBy(DB::raw('DATE(paid_at)'))
            ->orderBy('date')
            ->get();

        $monthlyRevenue = Payment::selectRaw('MONTH(paid_at) as month, YEAR(paid_at) as year, SUM(amount) as total, COUNT(*) as count')
            ->whereYear('paid_at', now()->year)
            ->where('payment_status', 'success')
            ->groupBy(DB::raw('YEAR(paid_at), MONTH(paid_at)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        $revenueByMethod = Payment::selectRaw('payment_method, SUM(amount) as total, COUNT(*) as count')
            ->whereBetween('paid_at', [$dateFrom, $dateTo . ' 23:59:59'])
            ->where('payment_status', 'success')
            ->groupBy('payment_method')
            ->get();

        $summary = [
            'total_revenue' => Payment::whereBetween('paid_at', [$dateFrom, $dateTo . ' 23:59:59'])
                ->where('payment_status', 'success')
                ->sum('amount'),
            'total_transactions' => Payment::whereBetween('paid_at', [$dateFrom, $dateTo . ' 23:59:59'])
                ->where('payment_status', 'success')
                ->count(),
            'average_transaction' => Payment::whereBetween('paid_at', [$dateFrom, $dateTo . ' 23:59:59'])
                ->where('payment_status', 'success')
                ->avg('amount') ?? 0,
        ];

        return view('admin.reports.revenue', compact(
            'dailyRevenue',
            'monthlyRevenue',
            'revenueByMethod',
            'summary',
            'dateFrom',
            'dateTo'
        ));
    }

    public function occupancy(Request $request)
    {
        $dateFrom = $request->date_from ?? now()->startOfMonth()->format('Y-m-d');
        $dateTo = $request->date_to ?? now()->format('Y-m-d');

        $roomsByStatus = Room::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();

        $roomsByFloor = Room::selectRaw('floor, COUNT(*) as total')
            ->groupBy('floor')
            ->orderBy('floor')
            ->get();

        $activeBookings = Booking::with('room')
            ->where('payment_status', 'paid')
            ->where('start_date', '<=', now())
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now());
            })
            ->get();

        $roomUtilization = Room::with(['bookings' => function ($q) use ($dateFrom, $dateTo) {
            $q->where('payment_status', 'paid')
                ->whereDate('start_date', '<=', $dateTo)
                ->where(function ($query) use ($dateFrom) {
                    $query->whereNull('end_date')->orWhereDate('end_date', '>=', $dateFrom);
                });
        }])
            ->get()
            ->map(function ($room) use ($dateFrom, $dateTo) {
                $totalDays = Carbon::parse($dateFrom)->diffInDays(Carbon::parse($dateTo)) + 1;

                $bookedDays = $room->bookings->sum(function ($booking) use ($dateFrom, $dateTo) {
                    $start = Carbon::parse($booking->start_date)->greaterThan(Carbon::parse($dateFrom))
                        ? Carbon::parse($booking->start_date)
                        : Carbon::parse($dateFrom);

                    $end = $booking->end_date
                        ? Carbon::parse($booking->end_date)
                        : Carbon::parse($dateTo);

                    $end = $end->lessThan(Carbon::parse($dateTo)) ? $end : Carbon::parse($dateTo);

                    return max(0, $start->diffInDays($end) + 1);
                });

                $room->utilization_rate = $totalDays > 0 ? round(($bookedDays / $totalDays) * 100, 1) : 0;
                $room->booked_days = $bookedDays;

                return $room;
            })
            ->sortByDesc('utilization_rate');

        return view('admin.reports.occupancy', compact(
            'roomsByStatus',
            'roomsByFloor',
            'activeBookings',
            'roomUtilization',
            'dateFrom',
            'dateTo'
        ));
    }

    public function access(Request $request)
    {
        $dateFrom = $request->date_from ?? now()->startOfMonth()->format('Y-m-d');
        $dateTo = $request->date_to ?? now()->format('Y-m-d');

        $accessLogs = AccessLog::with('tenant')
            ->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59'])
            ->latest()
            ->paginate(15);

        return view('admin.reports.access', compact('accessLogs', 'dateFrom', 'dateTo'));
    }

    public function export(Request $request)
    {
        return back()->with('success', 'Export laporan berhasil diproses.');
    }
}