<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Support\Facades\Log;

use Inertia\Inertia;

class AnnouncementController extends Controller
{

public function index()
{
   $items = Announcement::query()
    ->where(function($q){
        $q->where('is_published', true)
          ->orWhereNull('is_published'); // keep compatibility if you already created rows
    })
    ->orderByDesc('pinned')
    ->orderByDesc('published_at')
    ->orderByDesc('created_at')
    ->get(['id','title','body','category','pinned','published_at','created_at','slug'])
    ->map(function($a){
        return [
            'id'       => $a->id,
            'title'    => $a->title,
            'body'     => $a->body,
            'category' => strtolower($a->category ?? 'news'),
            'pinned'   => (bool)$a->pinned,
            'date'     => optional($a->published_at ?? $a->created_at)->toIso8601String(),
            'href'     => route('announcements.show', $a->slug ?? $a->id),
        ];
    });

    Log::debug('PUBLIC announcements count = '.count($items));

    return inertia('Public/Announcements', [
        'items' => $items,   // <-- your Vue expects "items"
        'canManage' => false,
        'loading' => false,
    ]);
}

}

