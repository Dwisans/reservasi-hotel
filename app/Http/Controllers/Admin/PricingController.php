<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use App\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Tarif dasar per tipe kamar (route #45, PRD-Frontend.md §5.8). */
class PricingController extends Controller
{
    public function index(PricingService $pricing): View
    {
        $roomTypes = RoomType::with(['seasonalPrices' => fn ($query) => $query->orderByDesc('priority')])
            ->orderBy('name')
            ->get();

        // Contoh tanggal untuk mempreview urutan prioritas High Season > Weekend > Weekday.
        $weekday = Carbon::today()->next(Carbon::TUESDAY);
        $weekend = Carbon::today()->next(Carbon::FRIDAY);

        $previews = $roomTypes->mapWithKeys(function (RoomType $roomType) use ($pricing, $weekday, $weekend) {
            $season = $roomType->seasonalPrices->first(fn ($price) => $price->start_date->lte($weekday)
                && $price->end_date->gte($weekday));

            return [$roomType->id => [
                'weekday' => $pricing->calculateNightlyRate($roomType, $weekday),
                'weekend' => $pricing->calculateNightlyRate($roomType, $weekend),
                'season' => $season?->price,
                'season_name' => $season?->name,
            ]];
        });

        return view('admin.pricing.index', [
            'roomTypes' => $roomTypes,
            'previews' => $previews,
            'weekdayDate' => $weekday,
            'weekendDate' => $weekend,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'prices' => ['required', 'array'],
            'prices.*.base_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'prices.*.weekend_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $updated = 0;

        foreach ($data['prices'] as $roomTypeId => $price) {
            $roomType = RoomType::find((int) $roomTypeId);

            if ($roomType === null) {
                continue;
            }

            $roomType->update([
                'base_price' => $price['base_price'],
                'weekend_price' => $price['weekend_price'],
            ]);

            $updated++;
        }

        return redirect()
            ->route('admin.pricing.index')
            ->with('success', $updated.' tipe kamar berhasil diperbarui tarifnya.');
    }
}
