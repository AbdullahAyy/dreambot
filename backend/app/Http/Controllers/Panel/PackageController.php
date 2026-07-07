<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(Request $request): View
    {
        $packages = $request->user()->client->packages()->latest()->get();

        return view('panel.packages.index', compact('packages'));
    }

    public function create(): View
    {
        return view('panel.packages.create', ['package' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->client->packages()->create($this->validatePackage($request));

        return redirect()->route('panel.packages.index')->with('status', 'Paket eklendi.');
    }

    public function edit(Package $package): View
    {
        $this->authorize('update', $package);

        return view('panel.packages.edit', compact('package'));
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $this->authorize('update', $package);

        $package->update($this->validatePackage($request));

        return redirect()->route('panel.packages.index')->with('status', 'Paket güncellendi.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        $this->authorize('delete', $package);

        $package->delete();

        return redirect()->route('panel.packages.index')->with('status', 'Paket silindi.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatePackage(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'price_type' => ['required', 'in:fixed,starting_from,monthly'],
            'description' => ['nullable', 'string'],
            'features' => ['nullable', 'array'],
            'features.*' => ['nullable', 'string', 'max:255'],
            'delivery_time' => ['nullable', 'string', 'max:255'],
            'target_audience' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['features'] = array_values(array_filter($validated['features'] ?? []));

        return $validated;
    }
}
