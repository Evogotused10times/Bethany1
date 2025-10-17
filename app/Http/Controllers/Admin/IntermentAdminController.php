<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Interment;
use App\Models\Plot;
use App\Models\Application;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Inertia\Inertia;

class IntermentAdminController extends Controller
{
    public function index(Request $request)
    {
        $q = Interment::query()
            ->with(['plot:id,lot_number,status', 'application:id,applicant_name,deceased_name', 'reservation:id,plot_id']);

        // Filters
        if ($plotId = $request->integer('plot_id')) {
            $q->where('plot_id', $plotId);
        }
        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }
        if ($from = $request->date('from')) {
            $q->where('start_at', '>=', $from->startOfDay());
        }
        if ($to = $request->date('to')) {
            $q->where('end_at', '<=', $to->endOfDay());
        }
        if ($x = trim($request->get('q',''))) {
            $q->where(function($w) use ($x) {
                $w->where('service_type', 'like', "%{$x}%")
                  ->orWhere('rites', 'like', "%{$x}%")
                  ->orWhere('notes', 'like', "%{$x}%")
                  ->orWhereHas('application', fn($qa) => $qa->where('applicant_name','like',"%{$x}%")
                                                            ->orWhere('deceased_name','like',"%{$x}%"));
            });
        }

        // Default range: next 30 days
        if (!$request->has('from') && !$request->has('to')) {
            $q->whereBetween('start_at', [now()->startOfDay(), now()->addDays(30)->endOfDay()]);
        }

        return Inertia::render('Admin/Interments/Index', [
            'interments'    => $q->orderBy('start_at')->paginate(20)->withQueryString(),
            'availablePlots'=> Plot::whereIn('status', ['vacant','reserved','occupied'])->orderBy('lot_number')->get(['id','lot_number','status']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'plot_id'         => 'required|exists:plots,id',
            'application_id'  => 'nullable|exists:applications,id',
            'reservation_id'  => 'nullable|exists:reservations,id',
            'start_at'        => 'required|date',
            'end_at'          => 'required|date|after:start_at',
            'status'          => 'required|in:scheduled,completed,cancelled',
            'service_type'    => 'nullable|string|max:100',
            'rites'           => 'nullable|string|max:100',
            'officiant_name'  => 'nullable|string|max:100',
            'officiant_contact'=> 'nullable|string|max:100',
            'notes'           => 'nullable|string',
        ]);

        // Prevent overlapping bookings (same plot, not-cancelled)
        $overlap = Interment::query()
            ->where('plot_id', $data['plot_id'])
            ->where('status', '!=', 'cancelled')
            ->where(function($q) use ($data) {
                $q->whereBetween('start_at', [$data['start_at'], $data['end_at']])
                  ->orWhereBetween('end_at',   [$data['start_at'], $data['end_at']])
                  ->orWhere(function ($w) use ($data) {
                      $w->where('start_at', '<=', $data['start_at'])
                        ->where('end_at',   '>=', $data['end_at']);
                  });
            })
            ->exists();

        if ($overlap) {
            return back()->withErrors(['start_at' => 'This plot already has an interment overlapping this time window.']);
        }

        Interment::create($data);

        return back()->with('success', 'Interment scheduled.');
    }

    public function updateStatus(Request $request, Interment $interment)
    {
        $data = $request->validate([
            'status' => 'required|in:scheduled,completed,cancelled',
        ]);

        $interment->update(['status' => $data['status']]);

        return back()->with('success', 'Interment status updated.');
    }

    public function update(Request $request, Interment $interment)
    {
        $data = $request->validate([
            'plot_id'         => 'required|exists:plots,id',
            'application_id'  => 'nullable|exists:applications,id',
            'reservation_id'  => 'nullable|exists:reservations,id',
            'start_at'        => 'required|date',
            'end_at'          => 'required|date|after:start_at',
            'status'          => 'required|in:scheduled,completed,cancelled',
            'service_type'    => 'nullable|string|max:100',
            'rites'           => 'nullable|string|max:100',
            'officiant_name'  => 'nullable|string|max:100',
            'officiant_contact'=> 'nullable|string|max:100',
            'notes'           => 'nullable|string',
        ]);

        $overlap = Interment::query()
            ->where('plot_id', $data['plot_id'])
            ->where('id', '!=', $interment->id)
            ->where('status', '!=', 'cancelled')
            ->where(function($q) use ($data) {
                $q->whereBetween('start_at', [$data['start_at'], $data['end_at']])
                  ->orWhereBetween('end_at',   [$data['start_at'], $data['end_at']])
                  ->orWhere(function ($w) use ($data) {
                      $w->where('start_at', '<=', $data['start_at'])
                        ->where('end_at',   '>=', $data['end_at']);
                  });
            })
            ->exists();

        if ($overlap) {
            return back()->withErrors(['start_at' => 'This plot already has an interment overlapping this time window.']);
        }

        $interment->update($data);

        return back()->with('success', 'Interment updated.');
    }

    public function destroy(Interment $interment)
    {
        $interment->delete();
        return back()->with('success', 'Interment deleted.');
    }
}
