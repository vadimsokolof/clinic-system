<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Service::query()->orderBy('name');

        if (!$request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        $services = $query->get();

        return response()->json(['data' => $services]);
    }

    public function show(Service $service, Request $request)
    {
        if (!$service->is_active && !$request->boolean('include_inactive')) {
            abort(404);
        }

        return response()->json(['data' => $service]);
    }
}
