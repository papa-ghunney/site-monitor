<?php

namespace App\Http\Controllers;

use App\Models\StatusPage;
use App\Models\StatusPageGroup;
use App\Models\Maintenance;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class StatusPageController extends Controller
{
    public function index()
    {
        $statusPages = StatusPage::withCount('monitors')->get();
        return view('status-pages.index', compact('statusPages'));
    }

    public function create()
    {
        return view('status-pages.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|unique:status_pages,slug|regex:/^[a-z0-9-]+$/',
        ]);
        
        $statusPage = StatusPage::create([
            'title' => $validated['name'],
            'slug' => $validated['slug'],
        ]);
        
        StatusPageGroup::create([
            'status_page_id' => $statusPage->id,
            'name' => 'Services',
            'order' => 0,
        ]);
        
        return redirect()->route('status-pages.show', $statusPage->slug)
            ->with('success', 'Status page created successfully');
    }

    public function show($slug)
    {
        $statusPage = StatusPage::where('slug', $slug)->firstOrFail();
        $groups = $statusPage->groups()->with('monitors')->get();
        
        $maintenances = Maintenance::whereHas('statusPages', function($q) use ($statusPage) {
            $q->where('status_page_id', $statusPage->id);
        })->where('active', true)->get();
        
        return view('status-pages.show', compact('statusPage', 'groups', 'maintenances'));
    }

    public function edit($slug)
    {
        $statusPage = StatusPage::where('slug', $slug)->firstOrFail();
        return view('status-pages.edit', compact('statusPage'));
    }

    public function update(Request $request, $slug)
    {
        $statusPage = StatusPage::where('slug', $slug)->firstOrFail();
        
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'footer_text' => 'nullable|string',
        ]);
        
        $statusPage->update($validated);
        
        return redirect()->route('status-pages.show', $statusPage->slug)
            ->with('success', 'Status page updated successfully');
    }

    public function destroy($slug)
    {
        $statusPage = StatusPage::where('slug', $slug)->firstOrFail();
        $statusPage->delete();
        
        return redirect()->route('status-pages.index')
            ->with('success', 'Status page deleted successfully');
    }
}