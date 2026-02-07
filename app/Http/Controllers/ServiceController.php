<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Support\AuditLogger;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $services = Service::orderBy('name')->paginate(20);

        return view('services.index', compact('services'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('services.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $this->validateService($request);
        $data['is_active'] = $request->boolean('is_active');

        $service = Service::create($data);
        AuditLogger::log($request->user(), 'created', $service, null, $service->toArray(), $request);

        return redirect()->route('services.show', $service)->with('success', 'Service created.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Service $service)
    {
        return view('services.show', compact('service'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Service $service)
    {
        return view('services.edit', compact('service'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Service $service)
    {
        $data = $this->validateService($request);
        $data['is_active'] = $request->boolean('is_active');

        $before = $service->toArray();
        $service->update($data);
        AuditLogger::log($request->user(), 'updated', $service, $before, $service->toArray(), $request);

        return redirect()->route('services.show', $service)->with('success', 'Service updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Service $service)
    {
        $before = $service->toArray();
        $service->delete();
        AuditLogger::log(request()->user(), 'deleted', $service, $before, null, request());

        return redirect()->route('services.index')->with('success', 'Service deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateService(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'price_cents' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
