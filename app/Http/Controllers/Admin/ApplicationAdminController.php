<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Plot;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use App\Mail\ApplicationStatusToApplicant;

class ApplicationAdminController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Applications', [
            'applications'   => Application::query()->latest()->paginate(10),
            // Use scopeAvailable() to show only vacant plots in the Approve dropdown
            'availablePlots' => Plot::available()->orderBy('id')->get(['id', 'lot_number', 'status']),
        ]);
    }

    public function show(Application $application)
    {
        return Inertia::render('Admin/Applications/Show', [
            'application' => $application->load('assignedPlot'),
            'plots'       => Plot::query()->get(['id', 'section_id', 'lot_number', 'status', 'geojson']),
        ]);
    }

    /**
     * Approve an application:
     * - Requires assigned_plot_id (front-end ensures this).
     * - Does NOT set plot to 'occupied' here.
     * - If no reservation was created, we set the plot to 'reserved' defensively.
     */

    public function approve(Request $request, Application $application)
    {
        $data = $request->validate([
        'assigned_plot_id' => 'required|exists:plots,id',
        'admin_notes'      => 'nullable|string|max:255',
    ]);

    $plot = \App\Models\Plot::findOrFail($data['assigned_plot_id']);

    $application->update([
        'status'           => 'approved',
        'assigned_plot_id' => $plot->id,
        'admin_notes'      => $data['admin_notes'] ?? null,
    ]);
    
    // If no active reservation exists, we defensively keep the plot blocked
    $hasActiveReservation = \App\Models\Reservation::query()
        ->where('plot_id', $plot->id)
        ->whereIn('status', ['reserved','confirmed'])
        ->exists();

    if (!$hasActiveReservation && $plot->status !== 'occupied') {
        $plot->status = 'reserved';
        $plot->save();
    }

    if ($application->status !== 'pending') {
        return back()->withErrors(['status' => 'This application is already decided and cannot be changed.']);
    }

    // ✅ Send email to applicant (guard if email exists)
    if (!empty($application->applicant_email)) {
        Mail::to($application->applicant_email)
            ->send(new ApplicationStatusToApplicant($application, [
                'plot' => $plot,
                // If you want to include the newest reservation, pass it:
                'reservation' => \App\Models\Reservation::where('plot_id', $plot->id)
                    ->latest()->first(),
                'action' => 'approved',
            ]));
    }

    return back()->with('success', 'Application approved (email sent).');
}


    public function deny(Request $request, Application $application)
    {
        $data = $request->validate([
            'admin_notes' => 'nullable|string|max:255',
        ]);

        $application->update([
            'status'      => 'denied',
            'admin_notes' => $data['admin_notes'] ?? null,
        ]);

        // Notify applicant (optional)
        if (!empty($application->applicant_email)) {
            Mail::to($application->applicant_email)
                ->send(new \App\Mail\ApplicationStatusToApplicant($application));
        }

        if ($application->status !== 'pending') {
            return back()->withErrors(['status' => 'This application is already decided and cannot be changed.']);
        }

        return back()->with('success', 'Application denied; applicant has been notified.');
    }

    /**
     * (Optional) Generic status update endpoint (kept for compatibility)
     */
    public function updateStatus(Request $request, Application $application)
    {
        $data = $request->validate([
            'status' => 'required|in:approved,denied',
        ]);

        $application->update(['status' => $data['status']]);

        return back()->with('success', 'Application status updated successfully.');
    }

    // ---- Standard CRUD (unchanged) ----

    public function store(Request $request)
    {
        $data = $request->validate([
            'applicant_name'  => 'required|string|max:255',
            'applicant_email' => 'required|email',
            'service_type'    => 'required|in:Lawn Lot,Garden Lot,Mausoleum,Community Vaults',
            'status'          => 'nullable|string',
            'remarks'         => 'nullable|string',
        ]);

        Application::create($data);

        return back()->with('success', 'Application created successfully.');
    }

    public function update(Request $request, Application $application)
    {
        $data = $request->validate([
            'applicant_name'  => 'required|string|max:255',
            'applicant_email' => 'required|email',
            'service_type'    => 'required|in:Lawn Lot,Garden Lot,Mausoleum,Community Vaults',
            'status'          => 'nullable|string',
            'remarks'         => 'nullable|string',
        ]);

        $application->update($data);

        return back()->with('success', 'Application updated successfully.');
    }

    public function destroy(Application $application)
    {
        if ($application->status !== 'pending') {
            return back()->withErrors(['status' => 'Approved/Denied applications cannot be deleted.']);
        }

        $application->delete();
        
        return back()->with('success', 'Application deleted successfully.');
    }
}
