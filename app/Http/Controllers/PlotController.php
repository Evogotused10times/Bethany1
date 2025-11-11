<?php

namespace App\Http\Controllers;

use App\Models\Plot;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class PlotController extends Controller
{
    /**
     * PUBLIC: Read-only GeoJSON of plots for the front-facing map.
     * Route: GET /api/public/plots
     */
    public function index(): JsonResponse
{
    try {
        $plots = Plot::query()
            ->with(['latestApprovedApplication', 'latestActiveReservation'])
            ->get();

        $features = $plots->map(function (Plot $plot) {
            // Accept either geojson (TEXT/JSON) or geometry (JSON)
            $raw = $plot->geojson ?? $plot->geometry ?? null;

            // Normalize to array safely
            $geom = null;
            if (is_string($raw)) {
                $raw = trim($raw);
                if ($raw !== '') {
                    $tmp = json_decode($raw, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $geom = $tmp;
                    }
                }
            } elseif (is_array($raw)) {
                $geom = $raw;
            }

            // Skip invalid shapes
            if (!is_array($geom) || !isset($geom['type'])) {
                return null;
            }

            $application = $plot->latestApprovedApplication;
            $reservation = $plot->latestActiveReservation;

            // 🔹 Build a best-effort display name for occupied / reserved lots
            $displayName =
                $plot->occupant_name
                ?? optional($reservation)->reserved_by_name   // adjust to your Reservation column name
                ?? optional($reservation)->applicant_name     // adjust if needed
                ?? optional($application)->deceased_name
                ?? optional($application)->deceased_full_name
                ?? optional($application)->applicant_name
                ?? optional($application)->applicant_full_name
                ?? null;

            return [
                'type'     => 'Feature',
                'id'       => $plot->id, // top-level id for promoteId: 'id'
                'geometry' => $geom,
                'properties' => [
                    'id'          => $plot->id,
                    'lot_number'  => $plot->lot_number,
                    'status'      => $plot->status,
                    'section'     => $plot->section_code ?? null,
                    'block'       => $plot->block_level ?? null,
                    // 🔹 Expose the computed name to the frontend
                    'occupant_name' => $displayName,
                    // if you want, you can also expose raw pieces:
                    // 'deceased_name'   => optional($application)->deceased_name,
                    // 'reserved_by_name'=> optional($reservation)->reserved_by_name,
                ],
            ];
        })->filter()->values();

        return response()->json([
            'type'     => 'FeatureCollection',
            'features' => $features,
        ]);
    } catch (\Throwable $e) {
        Log::error('GET /api/public/plots failed: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
        ]);

        return response()->json(['message' => 'Server error'], 500);
    }
}
}
