<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PackageController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:20000'],
        ];
    }

    public function index()
    {
        return Inertia::render('Packages/Index', [
            'packages' => Package::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Package::create($request->validate($this->rules()));

        return back()->with('success', 'Package created.');
    }

    public function update(Request $request, Package $package)
    {
        $package->update($request->validate($this->rules()));

        return back()->with('success', 'Package updated.');
    }

    public function destroy(Package $package)
    {
        $package->delete();

        return back()->with('success', 'Package deleted.');
    }
}
