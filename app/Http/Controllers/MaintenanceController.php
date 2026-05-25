<?php

namespace App\Http\Controllers;

use App\Models\Maintenance;
use App\Models\Monitor;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class MaintenanceController extends Controller
{
    public function index()
    {
        $maintenances = Maintenance::with('monitors')->orderBy('created_at', 'desc')->get();
        return view('maintenances.index', compact('maintenances'));
    }

    public function create()
    {
        $monitors = Monitor::where('active', true)->orderBy('name')->get();
        return view('maintenances.create', compact('monitors'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'active' => 'boolean',
            'monitors' => 'array',
        ]);

        $validated['active'] = $request->has('active');
        $maintenance = Maintenance::create($validated);
        
        if (isset($validated['monitors'])) {
            $maintenance->monitors()->sync($validated['monitors']);
        }

        return redirect()->route('maintenances.index')->with('success', 'Maintenance created successfully');
    }

    public function destroy(Maintenance $maintenance)
    {
        $maintenance->delete();
        return redirect()->route('maintenances.index')->with('success', 'Maintenance deleted successfully');
    }
}