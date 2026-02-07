<?php

namespace App\Http\Controllers;

use App\Models\ClinicSetting;
use Illuminate\Http\Request;

class ClinicSettingsController extends Controller
{
    public function edit()
    {
        $settings = ClinicSetting::query()->pluck('value', 'key');

        $defaults = [
            'workday_start' => '08:00',
            'workday_end' => '20:00',
            'slot_minutes' => '30',
        ];

        $settings = $defaults + $settings->toArray();

        return view('settings.clinic', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'workday_start' => ['required', 'date_format:H:i'],
            'workday_end' => ['required', 'date_format:H:i'],
            'slot_minutes' => ['required', 'integer', 'min:5', 'max:120'],
        ]);

        foreach ($data as $key => $value) {
            ClinicSetting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        return redirect()->route('settings.clinic')->with('success', 'Settings updated.');
    }
}
