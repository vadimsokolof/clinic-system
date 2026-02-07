<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;

class LoginLogController extends Controller
{
    public function index()
    {
        $query = LoginLog::with('user')->orderByDesc('created_at');

        if (request()->filled('event')) {
            $query->where('event', request()->string('event'));
        }
        if (request()->filled('email')) {
            $email = trim(request()->string('email'));
            $query->where('email', 'ilike', "%{$email}%");
        }

        $logs = $query->paginate(30)->withQueryString();

        return view('login-logs.index', compact('logs'));
    }
}
