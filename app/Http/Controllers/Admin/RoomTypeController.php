<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\BookingDetail;
use App\Models\RoomType;
use App\Models\RoomTypeImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CRUD tipe kamar (route #40, PRD-Frontend.md §5.7).
 * Hanya admin (middleware role:admin).
 */
class RoomTypeController extends Controller
{
    public function index(Request $request): View
    {
        $roomTypes = RoomType::query()
            ->with('images')
            ->withCount('rooms')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.master.room-types.index', [
            'roomTypes' => $roomTypes,
            'search' => (string) $request->query('q', ''),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.room-types.form', [
            'roomType' => new RoomType(['is_active' => true]),
            'amenities' => Amenity::orderBy('name')->get(),
            'selectedAmenities' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $roomType = RoomType::create($this->attributes($data));
        $roomType->amenities()->sync($data['amenities'] ?? []);
        $this->storeImages($request, $roomType);

        return redirect()
            ->route('admin.room-types.index')
            ->with('success', 'Tipe kamar "'.$roomType->name.'" berhasil ditambahkan.');
    }

    public function edit(RoomType $roomType): View
    {
        $roomType->load('images');

        return view('admin.master.room-types.form', [
            'roomType' => $roomType,
            'amenities' => Amenity::orderBy('name')->get(),
            'selectedAmenities' => $roomType->amenities()->pluck('amenities.id')->all(),
            'units' => $roomType->rooms()->orderBy('floor')->orderBy('room_number')->get(),
        ]);
    }

    public function update(Request $request, RoomType $roomType): RedirectResponse
    {
        $data = $this->validated($request, $roomType);

        $roomType->update($this->attributes($data));
        $roomType->amenities()->sync($data['amenities'] ?? []);
        $this->storeImages($request, $roomType);

        return redirect()
            ->route('admin.room-types.index')
            ->with('success', 'Tipe kamar "'.$roomType->name.'" berhasil diperbarui.');
    }

    public function destroy(RoomType $roomType): RedirectResponse
    {
        if ($roomType->rooms()->exists()
            || $roomType->seasonalPrices()->exists()
            || BookingDetail::where('room_type_id', $roomType->id)->exists()) {
            return back()->with('error', 'Tipe kamar tidak dapat dihapus karena masih dipakai unit kamar atau riwayat booking.');
        }

        $roomType->amenities()->detach();
        foreach ($roomType->images as $image) {
            if (! str_starts_with($image->image_path, 'landing/')) {
                Storage::disk('public')->delete($image->image_path);
            }
        }
        $roomType->images()->delete();
        $roomType->delete();

        return redirect()
            ->route('admin.room-types.index')
            ->with('success', 'Tipe kamar berhasil dihapus.');
    }

    public function setPrimaryImage(RoomType $roomType, RoomTypeImage $image): RedirectResponse
    {
        abort_if($image->room_type_id !== $roomType->id, 404);

        $roomType->images()->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);

        return back()->with('success', 'Foto utama tipe kamar diperbarui.');
    }

    public function destroyImage(RoomType $roomType, RoomTypeImage $image): RedirectResponse
    {
        abort_if($image->room_type_id !== $roomType->id, 404);

        $wasPrimary = $image->is_primary;

        if (! str_starts_with($image->image_path, 'landing/')) {
            Storage::disk('public')->delete($image->image_path);
        }

        $image->delete();

        if ($wasPrimary) {
            $roomType->images()->first()?->update(['is_primary' => true]);
        }

        return back()->with('success', 'Foto tipe kamar berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?RoomType $roomType = null): array
    {
        // Normalisasi slug sebelum validasi agar slug otomatis dari nama juga dicek keunikannya.
        $rawSlug = trim((string) $request->input('slug', ''));
        $request->merge([
            'slug' => Str::slug($rawSlug !== '' ? $rawSlug : (string) $request->input('name', '')),
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash', Rule::unique('room_types', 'slug')->ignore($roomType?->id)],
            'description' => ['nullable', 'string'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'weekend_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'size' => ['required', 'integer', 'min:1', 'max:1000'],
            'bed_type' => ['required', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['integer', 'exists:amenities,id'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'max:5120'],
        ]);
    }

    /** @param array<string, mixed> $data */
    private function attributes(array $data): array
    {
        $data['slug'] = Str::slug(($data['slug'] ?? null) ?: $data['name']);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        unset($data['amenities'], $data['images']);

        return $data;
    }

    private function storeImages(Request $request, RoomType $roomType): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $hasPrimary = $roomType->images()->where('is_primary', true)->exists();
        $sortBase = $roomType->images()->count();

        foreach ($request->file('images') as $index => $file) {
            $path = $file->store('room-types', 'public');

            RoomTypeImage::create([
                'room_type_id' => $roomType->id,
                'image_path' => $path,
                'is_primary' => ! $hasPrimary && $index === 0,
                'sort_order' => $sortBase + $index,
            ]);
        }
    }
}
