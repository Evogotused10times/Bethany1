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
            $plots = Plot::query()->get(); // same as /api/plots admin endpoint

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

                return [
                    'type' => 'Feature',
                    // top-level id for promoteId: 'id'
                    'id'   => $plot->id,
                    'geometry' => $geom,
                    'properties' => [
                        'id'         => $plot->id,
                        'lot_number' => $plot->lot_number,
                        'status'     => $plot->status,
                        // Public only needs section/ block + maybe occupant name
                        'section'    => $plot->section_code ?? null,
                        'block'      => $plot->block_level ?? null,
                        // OPTIONAL: expose occupant_name, or remove if you want full privacy
                        'occupant_name' => $plot->occupant_name,
                    ],
                ];
            })->filter()->values();

            return response()->json([
                'type'     => 'FeatureCollection',
                'features' => $features,
            ]);
        } catch (\Throwable $e) {
            Log::error('GET /api/public/plots failed: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Server error'], 500);
        }
    }
}
