<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Reservation;
use App\Models\Plot;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // ---- Applications ----
        $appsQuery = Application::query();
        $appsCounts = [
            'total'    => (clone $appsQuery)->count(),
            'pending'  => (clone $appsQuery)->where('status', 'pending')->count(),
            'approved' => (clone $appsQuery)->where('status', 'approved')->count(),
            'denied'   => (clone $appsQuery)->where('status', 'denied')->count(),
        ];
        $recentApplications = Application::latest()->take(5)->get([
            'id','applicant_name','applicant_email','service_type','status','created_at','assigned_plot_id'
        ]);

        // ---- Reservations ----
        $resQuery = Reservation::query();
        $resCounts = [
            'total'     => (clone $resQuery)->count(),
            'pending'   => (clone $resQuery)->where('status','pending')->count(),
            'reserved'  => (clone $resQuery)->where('status','reserved')->count(),
            'confirmed' => (clone $resQuery)->where('status','confirmed')->count(),
        ];
        $recentReservations = Reservation::with('plot:id,lot_number')
            ->latest()->take(5)->get(['id','plot_id','reserved_by_name','status','start_date','expires_at','created_at']);

        // ---- Plots ----
        $plotsQuery = Plot::query();
        $plotCounts = [
            'total'    => (clone $plotsQuery)->count(),
            'vacant'   => (clone $plotsQuery)->where('status','vacant')->count(),
            'reserved' => (clone $plotsQuery)->where('status','reserved')->count(),
            'occupied' => (clone $plotsQuery)->where('status','occupied')->count(),
            'unmapped' => (clone $plotsQuery)->whereNull('geojson')->orWhere('geojson', '[]')->count(),
        ];

        return Inertia::render('Admin/Dashboard', [
            'appsCounts'          => $appsCounts,
            'resCounts'           => $resCounts,
            'plotCounts'          => $plotCounts,
            'recentApplications'  => $recentApplications,
            'recentReservations'  => $recentReservations,
        ]);
    }
}
