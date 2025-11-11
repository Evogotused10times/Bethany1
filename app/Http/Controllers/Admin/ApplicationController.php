<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

use App\Mail\ApplicationSubmittedToAdmin;
use App\Mail\ApplicationSubmissionReceived;

class ApplicationController extends Controller
{
    public function create()
    {
        return Inertia::render('Public/Apply');
    }

    public function store(Request $request)
    {
        // 1) Validate input (kept your rules)
        $data = $request->validate([
            'applicant_name'       => 'required|string|max:255',
            'applicant_email'      => 'required|email',
            'applicant_phone'      => 'nullable|string|max:50',
            'applicant_address'    => 'nullable|string',
            'facebook_messenger'   => 'nullable|string',
            'next_of_kin'          => 'nullable|string|max:255',
            'next_of_kin_contact'  => 'nullable|string|max:255',

            'deceased_name'        => 'required|string|max:255',
            'deceased_dod'         => 'nullable|date',
            'deceased_age' => 'nullable|integer|min:0|max:120',

            'service_type'         => 'required|in:Lawn Lot,Garden Lot,Mausoleum,Community Vaults',
            'preferred_plots'      => 'nullable|array',
            'preferred_plots.*.lot_number' => 'nullable|string',

            'terms'                => 'nullable|string',
            'remarks'              => 'nullable|string',

            'allow_auto_assign'    => 'nullable|boolean',
            'selection_mode'       => 'nullable|in:staff-guided,map,near-family',
            'family_reference'     => 'nullable|string|max:255',
            'rites'                => 'nullable|string|max:50',
            'rites_notes'          => 'nullable|string',
            'wake_pref'            => 'nullable|string|max:100',
            'interment_window'     => 'nullable|string|max:100',
        ]);

        
    $email = strtolower($request->input('applicant_email'));
    $since = Carbon::now()->subDays(3);   // ← 3-day window

    // ✅ Cap: max 2 submissions in the last 3 days (per email)
    $submissionsWindow = Application::query()
        ->whereRaw('LOWER(applicant_email) = ?', [$email])
        ->where('created_at', '>=', $since)
        ->count();

    if ($submissionsWindow >= 2) {
        return back()
            ->withErrors([
                'applicant_email' =>
                    'You’ve reached the limit of 2 applications within 3 days. Please try again later.'
            ])
            ->withInput();
    }

    // ✅ Optional guard: at most 2 total PENDING for the same email
    $pendingTotal = Application::query()
        ->whereRaw('LOWER(applicant_email) = ?', [$email])
        ->where('status', 'pending')
        ->count();

    if ($pendingTotal >= 2) {
        return back()
            ->withErrors([
                'applicant_email' =>
                    'You already have 2 pending applications. Please wait for a decision before submitting more.'
            ])
            ->withInput();
    }
    // (create, mail, redirect — unchanged)


        // 4) Create the application
        $app = Application::create($data);

        // 5) Notify admin + acknowledge applicant (keep your mails)
        try {
            if (config('memorabeth.admin_email')) {
                Mail::to(config('memorabeth.admin_email'))->send(new ApplicationSubmittedToAdmin($app));
            }
            Mail::to($app->applicant_email)->send(new ApplicationSubmissionReceived($app));
        } catch (\Throwable $e) {
            // Non-fatal: still accept the submission
            report($e);
        }

        // 6) Redirect with success flash
        return redirect()
            ->route('landing')
            ->with('success', 'Application submitted. Check your email for confirmation.');
    }
}
