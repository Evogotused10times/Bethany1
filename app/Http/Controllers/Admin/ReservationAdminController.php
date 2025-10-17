<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Plot;
use App\Models\Application;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReservationAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Reservation::query()
            ->with([
                'plot:id,lot_number,status',
                'application:id,applicant_name,applicant_email',
            ])
            ->latest();

        if ($status = trim((string) $request->get('status', ''))) {
            $query->where('status', $status);
        }

        if ($plotId = (int) $request->get('plot_id', 0)) {
            if ($plotId > 0) {
                $query->where('plot_id', $plotId);
            }
        }

        if ($q = trim((string) $request->get('q', ''))) {
            $query->where(function ($w) use ($q) {
                $w->where('reserved_by_name', 'like', "%{$q}%")
                  ->orWhere('reserved_by_email', 'like', "%{$q}%")
                  ->orWhere('reserved_by_phone', 'like', "%{$q}%");
            });
        }

        return Inertia::render('Admin/Reservations/Index', [
            'reservations'   => $query->paginate(15)->withQueryString(),
            // Only show truly available plots in the dropdown
            'availablePlots' => Plot::available()->orderBy('id')->get(['id','lot_number','status']),
        ]);
    }

    /**
     * Create a reservation.
     * - Backfills reserved_by_* from Application if application_id is given and fields are missing.
     * - Plot status sync is handled by Reservation model hooks (saved/deleted) to avoid duplication.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'plot_id'           => 'required|exists:plots,id',
            'application_id'    => 'nullable|exists:applications,id',
            'reserved_by_name'  => 'nullable|string|max:255',
            'reserved_by_email' => 'nullable|email|max:255',
            'reserved_by_phone' => 'nullable|string|max:50',
            'status'            => 'nullable|in:pending,reserved,confirmed,cancelled,expired',
            'start_date'        => 'nullable|date',
            'expires_at'        => 'nullable|date|after_or_equal:start_date',
            'notes'             => 'nullable|string',
        ]);

        // If linked to an application, backfill missing reserved_by_* fields from it
        if (!empty($data['application_id'])) {
            $app = Application::find($data['application_id']);
            if ($app) {
                $data['reserved_by_name']  = $data['reserved_by_name']  ?: ($app->applicant_name ?? $app->deceased_name ?? 'Unknown');
                $data['reserved_by_email'] = $data['reserved_by_email'] ?: ($app->applicant_email ?? null);
                $data['reserved_by_phone'] = $data['reserved_by_phone'] ?: ($app->applicant_phone ?? null);
            }
        }

        // Default status to 'reserved' if not provided
        $data['status'] = $data['status'] ?? 'reserved';

        // Create (Reservation model hooks will sync plot state)
        Reservation::create($data);

        return back()->with('success', 'Reservation created.');
    }

    /**
     * Update reservation status.
     * - Model hooks will sync the plot state (reserve/release) automatically.
     */
    public function updateStatus(Request $request, Reservation $reservation)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,reserved,confirmed,cancelled,expired',
        ]);

        $reservation->update(['status' => $validated['status']]);

        return back()->with('success', 'Reservation status updated.');
    }

    /**
     * Delete reservation.
     * - Model hooks will release the plot if no other active reservations remain.
     */
    public function destroy(Reservation $reservation)
    {
        $reservation->delete();

        return back()->with('success', 'Reservation deleted.');
    }
}
