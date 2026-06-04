<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Tenant;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\AccessLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class DashboardController extends Controller
{
    /**
     * Display user dashboard
     */
    public function userDashboard()
{
    $tenant = Tenant::where('email', Auth::user()->email)->first();

    $currentBooking = null;
    $currentRoom = null;
    $booking = null;
    $room = null;
    $bookings = collect();
    $accessLogs = collect();
    $latestAccessLogs = collect();

    if ($tenant) {
        $currentBooking = Booking::with(['room', 'tenant'])
            ->where('tenant_id', $tenant->id)
            ->whereIn('payment_status', ['paid', 'success', 'settlement', 'capture'])
            ->whereDate('start_date', '<=', now())
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', now());
            })
            ->latest('end_date')
            ->first();

        $currentRoom = $currentBooking ? $currentBooking->room : null;

        $booking = $currentBooking;
        $room = $currentRoom;

        $bookings = Booking::with('room')
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->take(5)
            ->get();

        $accessLogs = AccessLog::where('tenant_id', $tenant->id)
            ->latest()
            ->take(5)
            ->get();

        $latestAccessLogs = $accessLogs;
    }

    $view = view()->exists('frontend.dashboard.index')
        ? 'frontend.dashboard.index'
        : (view()->exists('frontend.dashboard') ? 'frontend.dashboard' : 'dashboard');

    return view($view, compact(
        'tenant',
        'currentBooking',
        'currentRoom',
        'booking',
        'room',
        'bookings',
        'accessLogs',
        'latestAccessLogs'
    ));
}

    /**
     * Display admin dashboard
     */
    public function adminDashboard()
    {
        // Room Statistics
        $roomStats = [
            'total' => Room::count(),
            'available' => Room::where('status', 'available')->count(),
            'booked' => Room::where('status', 'booked')->count(),
            'occupied' => Room::where('status', 'occupied')->count(),
            'maintenance' => Room::where('status', 'maintenance')->count(),
        ];

        // Tenant Statistics (count active via direct status OR paid bookings)
        $tenantActiveCount = Tenant::where(function ($q) {
            $q->where('status', 'active')
              ->orWhereHas('bookings', function ($bq) {
                  $bq->whereIn('payment_status', ['paid', 'success', 'settlement', 'capture']);
              })
              ->orWhereHas('bookings.payments', function ($pq) {
                  $pq->where('payment_status', 'success');
              });
        })->count();

        $tenantStats = [
            'total'   => Tenant::count(),
            'active'  => $tenantActiveCount,
            'pending' => Tenant::where('status', 'pending')
                ->whereDoesntHave('bookings', function ($q) {
                    $q->whereIn('payment_status', ['paid', 'success', 'settlement', 'capture']);
                })
                ->count(),
        ];

        // Booking Statistics
        $bookingStats = [
            'total' => Booking::count(),
            'pending' => Booking::where('payment_status', 'pending')->count(),
            'paid' => Booking::where('payment_status', 'paid')->count(),
            'expired' => Booking::where('payment_status', 'expired')->count(),
        ];

        // Revenue Statistics
        $revenueStats = [
            'today' => Payment::whereDate('paid_at', now()->format('Y-m-d'))
                ->where('payment_status', 'success')
                ->sum('amount'),
            'this_week' => Payment::whereBetween('paid_at', [
                now()->startOfWeek(),
                now()->endOfWeek()
            ])
                ->where('payment_status', 'success')
                ->sum('amount'),
            'this_month' => Payment::whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->where('payment_status', 'success')
                ->sum('amount'),
            'total' => Payment::where('payment_status', 'success')
                ->sum('amount'),
        ];

        // Recent Bookings
        $recentBookings = Booking::with(['tenant', 'room'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Recent Payments
        $recentPayments = Payment::with(['booking.tenant'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Recent Access Logs
        $recentAccess = AccessLog::with('tenant')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Access Statistics
        $accessStats = [
            'today' => AccessLog::whereDate('created_at', now()->format('Y-m-d'))->count(),
            'this_week' => AccessLog::whereBetween('created_at', [
                now()->startOfWeek(),
                now()->endOfWeek()
            ])->count(),
            'success' => AccessLog::where('access_status', 'success')
                ->whereDate('created_at', now()->format('Y-m-d'))
                ->count(),
            'denied' => AccessLog::where('access_status', 'denied')
                ->whereDate('created_at', now()->format('Y-m-d'))
                ->count(),
        ];

        // Monthly Revenue Chart Data (Last 6 months)
        $monthlyRevenue = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $revenue = Payment::whereMonth('paid_at', $month->month)
                ->whereYear('paid_at', $month->year)
                ->where('payment_status', 'success')
                ->sum('amount');
            $monthlyRevenue[] = [
                'month' => $month->format('M Y'),
                'revenue' => (float) $revenue,
            ];
        }

        // Room Occupancy Chart Data
        $occupancyData = [
            ['status' => 'Tersedia', 'count' => $roomStats['available'], 'color' => '#4CAF50'],
            ['status' => 'Terbooking', 'count' => $roomStats['booked'], 'color' => '#FFC107'],
            ['status' => 'Ditempati', 'count' => $roomStats['occupied'], 'color' => '#2196F3'],
            ['status' => 'Perbaikan', 'count' => $roomStats['maintenance'], 'color' => '#F44336'],
        ];

        return view('admin.dashboard.index', compact(
            'roomStats',
            'tenantStats',
            'bookingStats',
            'revenueStats',
            'recentBookings',
            'recentPayments',
            'recentAccess',
            'accessStats',
            'monthlyRevenue',
            'occupancyData'
        ));
    }
}