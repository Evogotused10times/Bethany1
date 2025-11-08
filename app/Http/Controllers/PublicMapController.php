<?php

namespace App\Http\Controllers;

use App\Models\Plot;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicMapController extends Controller
{
    /**
     * Simple public, read-only map view.
     * Shows lot number + status only (no sensitive owner info).
     */
    public function index(Request $request)
    {
        $plots = Plot::query()
            ->orderBy('lot_number')
            ->get([
                'id',
                'lot_number',
                'status',
                // add more display-only fields here if you have them, e.g. 'section', 'row', 'col'
            ]);

        return Inertia::render('Public/Map', [
            'plots' => $plots,
        ]);
    }
}
