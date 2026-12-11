<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use App\Models\SeasonalPrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** CRUD tarif high season (route #46, PRD-Frontend.md §5.8). */
class SeasonRateController extends Controller
{
    public function index(Request $request): View
    {
        $seasons = SeasonalPrice::query()
            ->with('roomType')
            ->when($request->filled('room_type_id'), fn ($query) => $query->where('room_type_id', $request->integer('room_type_id')))
            ->orderBy('start_date')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pricing.seasons.index', [
            'seasons' => $seasons,
            'roomTypes' => RoomType::orderBy('name')->get(),
            'roomTypeId' => $request->input('room_type_id'),
        ]);
    }

    public function create(): View
    {
        return view('admin.pricing.seasons.form', [
            'season' => new SeasonalPrice(['priority' => 0]),
            'roomTypes' => RoomType::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $season = SeasonalPrice::create($data);

        return redirect()
            ->route('admin.pricing.seasons.index')
            ->with('success', 'Periode "'.$season->name.'" berhasil ditambahkan.');
    }

    public function edit(SeasonalPrice $season): View
    {
        return view('admin.pricing.seasons.form', [
            'season' => $season,
            'roomTypes' => RoomType::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, SeasonalPrice $season): RedirectResponse
    {
        $season->update($this->validated($request, $season));

        return redirect()
            ->route('admin.pricing.seasons.index')
            ->with('success', 'Periode "'.$season->name.'" berhasil diperbarui.');
    }

    public function destroy(SeasonalPrice $season): RedirectResponse
    {
        $season->delete();

        return redirect()
            ->route('admin.pricing.seasons.index')
            ->with('success', 'Periode high season berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?SeasonalPrice $season = null): array
    {
        $data = $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'name' => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:255'],
        ]);

        $overlap = SeasonalPrice::query()
            ->where('room_type_id', $data['room_type_id'])
            ->when($season !== null, fn ($query) => $query->whereKeyNot($season->id))
            ->whereDate('start_date', '<=', $data['end_date'])
            ->whereDate('end_date', '>=', $data['start_date'])
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_date' => 'Periode beririsan dengan high season lain untuk tipe kamar yang sama.',
            ]);
        }

        $data['priority'] = (int) ($data['priority'] ?? 0);

        return $data;
    }
}
