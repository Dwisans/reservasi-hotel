<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** CRUD fasilitas kamar (route #42, PRD-Frontend.md §5.7). */
class AmenityController extends Controller
{
    public function index(Request $request): View
    {
        $amenities = Amenity::query()
            ->withCount('roomTypes')
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->string('q')->trim().'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.master.amenities.index', [
            'amenities' => $amenities,
            'search' => (string) $request->query('q', ''),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.amenities.form', ['amenity' => new Amenity()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $amenity = Amenity::create($this->validated($request));

        return redirect()
            ->route('admin.amenities.index')
            ->with('success', 'Fasilitas "'.$amenity->name.'" berhasil ditambahkan.');
    }

    public function edit(Amenity $amenity): View
    {
        return view('admin.master.amenities.form', ['amenity' => $amenity]);
    }

    public function update(Request $request, Amenity $amenity): RedirectResponse
    {
        $amenity->update($this->validated($request, $amenity));

        return redirect()
            ->route('admin.amenities.index')
            ->with('success', 'Fasilitas "'.$amenity->name.'" berhasil diperbarui.');
    }

    public function destroy(Amenity $amenity): RedirectResponse
    {
        $amenity->roomTypes()->detach();
        $amenity->delete();

        return redirect()
            ->route('admin.amenities.index')
            ->with('success', 'Fasilitas berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Amenity $amenity = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('amenities', 'name')->ignore($amenity?->id)],
            'icon' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
