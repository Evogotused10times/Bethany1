<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ApplicationStatusToApplicant;
use App\Models\Application;
use App\Models\Plot;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class ApplicationAdminController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Applications', [
            'applications'   => Application::query()->latest()->paginate(10),
            // Only vacant plots for the Approve dropdown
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
     * - Requires assigned_plot_id.
     * - Sets application to approved and keeps plot 'reserved' unless it is already 'occupied' or has active reservation.
     * - Sends email to applicant (guarded).
     */
    public function approve(Request $request, Application $application)
    {
        // Guard BEFORE any state change
        if ($application->status !== 'pending') {
            return $this->errorResponse($request, 'This application is already decided and cannot be changed.');
        }

        $data = $request->validate([
            'assigned_plot_id' => 'required|exists:plots,id',
            'admin_notes'      => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($application, $data) {
            // Lock the plot row to avoid race conditions
            $plot = Plot::lockForUpdate()->findOrFail($data['assigned_plot_id']);

            // Update application first
            $application->update([
                'status'           => 'approved',
                'assigned_plot_id' => $plot->id,
                'admin_notes'      => $data['admin_notes'] ?? null,
            ]);

            // If there is no active reservation, keep the plot reserved (blocked)
            $hasActive = Reservation::query()
                ->where('plot_id', $plot->id)
                ->whereIn('status', ['reserved', 'confirmed'])
                ->exists();

            if (!$hasActive && $plot->status !== 'occupied') {
                $plot->status = 'reserved';
                $plot->save();
            }

            // Email (guarded)
            if (!empty($application->applicant_email)) {
                Mail::to($application->applicant_email)->send(
                    new ApplicationStatusToApplicant($application, [
                        'plot'        => $plot,
                        'reservation' => Reservation::where('plot_id', $plot->id)->latest()->first(),
                        'action'      => 'approved',
                    ])
                );
            }
        });

        return $this->okResponse($request, 'Application approved.');
    }

    /**
     * Deny an application:
     * - Denies and notifies (optional).
     */
    public function deny(Request $request, Application $application)
    {
        // Guard BEFORE any state change
        if ($application->status !== 'pending') {
            return $this->errorResponse($request, 'This application is already decided and cannot be changed.');
        }

        $data = $request->validate([
            'admin_notes' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($application, $data) {
            $application->update([
                'status'      => 'denied',
                'admin_notes' => $data['admin_notes'] ?? null,
            ]);

            if (!empty($application->applicant_email)) {
                Mail::to($application->applicant_email)->send(
                    new ApplicationStatusToApplicant($application, ['action' => 'denied'])
                );
            }
        });

        return $this->okResponse($request, 'Application denied.');
    }

    /**
     * (Optional) Generic status update endpoint (kept for compatibility)
     */
    public function updateStatus(Request $request, Application $application)
    {
        $data = $request->validate([
            'status' => 'required|in:approved,denied',
        ]);

        if ($application->status !== 'pending') {
            return $this->errorResponse($request, 'This application is already decided and cannot be changed.');
        }

        $application->update(['status' => $data['status']]);

        return $this->okResponse($request, 'Application status updated successfully.');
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

    /**
     * Lightweight JSON inspector for the modal viewer
     */
    public function inspect(Application $application)
    {
        $application->loadMissing(['assignedPlot.section']);

        return response()->json([
            'application' => [
                'id'               => $application->id,
                'status'           => $application->status,
                'applicant_name'   => $application->applicant_name,
                'applicant_email'  => $application->applicant_email,
                'applicant_phone'  => $application->applicant_phone,
                'applicant_address'=> $application->applicant_address,
                'service_type'     => $application->service_type,
                'schedule_date'    => $application->schedule_date,
                'schedule_time'    => $application->schedule_time,
                'deceased_name'    => $application->deceased_name,
                'remarks'          => $application->remarks,
                'created_at'       => $application->created_at,
                'updated_at'       => $application->updated_at,
                'assigned_plot_id' => $application->assigned_plot_id,
                'plot' => $application->assignedPlot ? [
                    'lot_number' => $application->assignedPlot->lot_number,
                    'section'    => optional($application->assignedPlot->section)->name,
                    'block'      => $application->assignedPlot->block_level,
                ] : null,
                'documents' => [], // plug your relation if any
                'timeline'  => [], // optional
            ],
            'endpoints' => [
                'back'    => route('admin.applications.index'),
                // Use your actual edit/show route names; change if you have a dedicated edit route
                // 'edit' => route('admin.applications.edit', $application),
                'approve' => route('admin.applications.approve', $application),
                'deny'    => route('admin.applications.deny',    $application),
                'delete'  => route('admin.applications.destroy', $application),
            ],
        ]);
    }

    /* ------------------------ helpers ------------------------ */

    private function okResponse(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }
        return back()->with('success', $message);
    }

    private function errorResponse(Request $request, string $message, int $code = 422)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], $code);
        }
        return back()->withErrors(['status' => $message]);
    }
}
