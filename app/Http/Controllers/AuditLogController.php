<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;

class AuditLogController extends Controller
{
    public function index()
    {
        $logs = AuditLog::with('user')
            ->orderByDesc('created_at')
            ->paginate(30);

        return view('audit.index', compact('logs'));
    }

    public function show(AuditLog $log)
    {
        $log->load('user');

        return view('audit.show', compact('log'));
    }
}
