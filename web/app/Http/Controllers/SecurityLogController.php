<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\View\View;

/** Log keamanan, hanya bisa dibaca. Isinya sudah tanpa password, token, atau key (lihat AuditLogger). */
class SecurityLogController extends Controller
{
    public function index(): View
    {
        return view('security-log.index', [
            'logs' => AuditLog::with('user')->latest('id')->limit(50)->get(),
        ]);
    }
}
