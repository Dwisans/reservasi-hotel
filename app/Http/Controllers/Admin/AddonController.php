<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** CRUD layanan tambahan (route #43, PRD-Frontend.md §5.7). */
class AddonController extends Controller
{
    public function index(Request $request): View
    {
        $addons = Addon::query()
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->string('q')->trim().'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.master.addons.index', [
            'addons' => $addons,
            'search' => (string) $request->query('q', ''),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.addons.form', [
            'addon' => new Addon(['unit_type' => Addon::UNIT_FIXED, 'is_active' => true]),
            'units' => $this->units(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $addon = Addon::create($this->validated($request));

        return redirect()
            ->route('admin.addons.index')
            ->with('success', 'Layanan "'.$addon->name.'" berhasil ditambahkan.');
    }

    public function edit(Addon $addon): View
    {
        return view('admin.master.addons.form', [
            'addon' => $addon,
            'units' => $this->units(),
        ]);
    }

    public function update(Request $request, Addon $addon): RedirectResponse
    {
        $addon->update($this->validated($request));

        return redirect()
            ->route('admin.addons.index')
            ->with('success', 'Layanan "'.$addon->name.'" berhasil diperbarui.');
    }

    public function destroy(Addon $addon): RedirectResponse
    {
        if ($addon->bookingAddons()->exists()) {
            return back()->with('error', 'Layanan tidak dapat dihapus karena sudah dipakai pada riwayat booking.');
        }

        $addon->delete();

        return redirect()
            ->route('admin.addons.index')
            ->with('success', 'Layanan berhasil dihapus.');
    }

    /** @return array<string, string> */
    private function units(): array
    {
        return [
            Addon::UNIT_FIXED => 'Per sekali',
            Addon::UNIT_PER_NIGHT => 'Per malam',
            Addon::UNIT_PER_PERSON => 'Per orang',
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'unit_type' => ['required', Rule::in(array_keys($this->units()))],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }
}
