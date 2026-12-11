<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** CRUD voucher/promo (route #47, PRD-Frontend.md §5.8). */
class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        $vouchers = Voucher::query()
            ->when($request->filled('q'), fn ($query) => $query->where('code', 'like', '%'.strtoupper($request->string('q')->trim()).'%'))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pricing.vouchers.index', [
            'vouchers' => $vouchers,
            'search' => (string) $request->query('q', ''),
        ]);
    }

    public function create(): View
    {
        return view('admin.pricing.vouchers.form', [
            'voucher' => new Voucher([
                'type' => Voucher::TYPE_PERCENT,
                'min_spend' => 0,
                'used_count' => 0,
                'is_active' => true,
                'start_date' => now()->startOfMonth(),
                'end_date' => now()->endOfYear(),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $voucher = Voucher::create($this->validated($request));

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', 'Voucher '.$voucher->code.' berhasil ditambahkan.');
    }

    public function edit(Voucher $voucher): View
    {
        return view('admin.pricing.vouchers.form', ['voucher' => $voucher]);
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        $voucher->update($this->validated($request, $voucher));

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', 'Voucher '.$voucher->code.' berhasil diperbarui.');
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        if ($voucher->usages()->exists()) {
            return back()->with('error', 'Voucher tidak dapat dihapus karena sudah pernah dipakai. Nonaktifkan saja.');
        }

        $voucher->delete();

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', 'Voucher berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Voucher $voucher = null): array
    {
        // Kode disimpan huruf besar; normalisasi dulu agar cek unik konsisten
        // antara input "promo50" dan data tersimpan "PROMO50".
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('vouchers', 'code')->ignore($voucher?->id)],
            'type' => ['required', Rule::in([Voucher::TYPE_FIXED, Voucher::TYPE_PERCENT])],
            'value' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'min_spend' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'max_discount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($data['type'] === Voucher::TYPE_PERCENT && (float) $data['value'] > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'value' => 'Diskon persen maksimal 100%.',
            ]);
        }

        $data['code'] = strtoupper(trim($data['code']));
        $data['min_spend'] = $data['min_spend'] ?? 0;
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }
}
