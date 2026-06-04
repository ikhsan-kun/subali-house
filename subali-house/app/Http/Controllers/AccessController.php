<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\Tenant;
use App\Services\AccessControlService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Excel;
use Maatwebsite\Excel\Facades\Excel as FacadesExcel;

class AccessController extends Controller
{
    protected AccessControlService $accessControl;

    public function __construct(AccessControlService $accessControl)
    {
        $this->accessControl = $accessControl;
    }

    /**
     * Display access control page
     */
    public function index()
    {
        return view('frontend.access.index');
    }

    /**
     * Verify access
     */
    public function verify(Request $request)
    {
        $validated = $request->validate([
            'rfid_code' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        try {
            if ($request->hasFile('photo')) {
                $result = $this->accessControl->verifyByFace($request->file('photo'));
            } elseif ($request->rfid_code) {
                $result = $this->accessControl->verifyByRfid($request->rfid_code);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Please provide RFID code or photo.',
                ], 400);
            }

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display access logs
     */
    public function logs(Request $request)
    {
        $user = Auth::user();
        $tenant = Tenant::where('email', $user->email)->first();

        if (!$tenant) {
            return redirect()->route('home')
                ->with('error', 'Data penghuni tidak ditemukan.');
        }

        $logs = AccessLog::where('tenant_id', $tenant->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('frontend.access.logs', compact('logs'));
    }

    /**
     * Export access logs
     */
    public function exportLogs(Request $request)
    {
        $user = Auth::user();
        $tenant = Tenant::where('email', $user->email)->first();

        if (!$tenant) {
            return redirect()->back()
                ->with('error', 'Data penghuni tidak ditemukan.');
        }

        $logs = AccessLog::where('tenant_id', $tenant->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return FacadesExcel::download(
            new \App\Exports\AccessLogExport($logs),
            'access_logs_' . date('Ymd') . '.xlsx'
        );
    }

    // ==================== ADMIN METHODS ====================

    /**
     * Display all access logs (Admin)
     */
    public function adminIndex(Request $request)
    {
        $query = AccessLog::with('tenant');

        // Filter by tenant
        if ($request->has('tenant_id') && $request->tenant_id) {
            $query->where('tenant_id', $request->tenant_id);
        }

        // Filter by access method
        if ($request->has('access_method') && $request->access_method) {
            $query->where('access_method', $request->access_method);
        }

        // Filter by access status
        if ($request->has('access_status') && $request->access_status) {
            $query->where('access_status', $request->access_status);
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Search by tenant name
        if ($request->has('search') && $request->search) {
            $query->whereHas('tenant', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%');
            });
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(25);
        $tenants = Tenant::where('status', Tenant::STATUS_ACTIVE)->orderBy('name')->get();

        return view('admin.access-logs.index', compact('logs', 'tenants'));
    }

    /**
     * Display access log detail (Admin)
     */
    public function show(AccessLog $log)
    {
        $log->load('tenant');
        return view('admin.access-logs.show', compact('log'));
    }

    /**
     * Export access logs (Admin)
     */
    public function export(Request $request)
    {
        $query = AccessLog::with('tenant');

        // Apply same filters as adminIndex
        if ($request->has('tenant_id') && $request->tenant_id) {
            $query->where('tenant_id', $request->tenant_id);
        }
        if ($request->has('access_method') && $request->access_method) {
            $query->where('access_method', $request->access_method);
        }
        if ($request->has('access_status') && $request->access_status) {
            $query->where('access_status', $request->access_status);
        }
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->orderBy('created_at', 'desc')->get();

        return FacadesExcel::download(
            new \App\Exports\AccessLogExport($logs),
            'access_logs_export_' . date('Ymd_His') . '.xlsx'
        );
    }

    /**
     * Get access statistics (Admin)
     */
    public function statistics(Request $request)
    {
        $dateFrom = $request->date_from ?? now()->startOfMonth()->format('Y-m-d');
        $dateTo = $request->date_to ?? now()->format('Y-m-d');

        $result = $this->accessControl->getAccessStatistics($dateFrom, $dateTo);

        return response()->json($result);
    }
}