<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Support\CollectionPaginator;
use App\Support\ListFilter;
use App\Support\ListSorting;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Log keamanan, hanya bisa dibaca. Isinya sudah tanpa password, token, atau key (lihat AuditLogger). */
class SecurityLogController extends Controller
{
    public function index(Request $request): View
    {
        $event = AuditEvent::tryFrom(ListFilter::text($request, 'event', 40));
        $sorting = ListSorting::fromRequest($request, ['time' => 'desc'], 'time');

        // Log bisa terus bertambah, jadi difilter dan dibagi per halaman di database.
        $logs = AuditLog::with('user')
            ->when($event, fn ($query) => $query->where('event', $event))
            ->orderBy('id', $sorting->direction)
            ->paginate(CollectionPaginator::perPage())
            ->withQueryString();

        return view('security-log.index', [
            'logs' => $logs,
            'event' => $event,
            'events' => AuditEvent::cases(),
            'sorting' => $sorting,
        ]);
    }
}
