<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingDetail;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** CRUD unit kamar fisik (route #41, PRD-Frontend.md §5.7). */
class RoomController extends Controller
{
    private const STATUSES = [
        Room::STATUS_AVAILABLE,
        Room::STATUS_OCCUPIED,
        Room::STATUS_DIRTY,
        Room::STATUS_CLEANING,
        Room::STATUS_MAINTENANCE,
    ];

    public function index(Request $request): View
    {
        $rooms = Room::query()
            ->with('roomType')
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('room_number', 'like', '%'.$request->string('q')->trim().'%');
            })
            ->when($request->filled('room_type_id'), fn ($query) => $query->where('room_type_id', $request->integer('room_type_id')))
            ->when(in_array($request->input('status'), self::STATUSES, true), fn ($query) => $query->where('status', $request->input('status')))
            ->orderBy('floor')
            ->orderBy('room_number')
            ->paginate(15)
            ->withQueryString();

        return view('admin.master.rooms.index', [
            'rooms' => $rooms,
            'roomTypes' => RoomType::orderBy('name')->get(),
            'statuses' => self::STATUSES,
            'filters' => $request->only(['q', 'room_type_id', 'status']),
        ]);
    }

    public function create(Request $request): View
    {
        // Prefill tipe kamar saat "Tambah Unit" dipilih dari halaman tipe kamar.
        $roomTypeId = $request->integer('room_type_id');

        return view('admin.master.rooms.form', [
            'room' => new Room([
                'status' => Room::STATUS_AVAILABLE,
                'floor' => 1,
                'room_type_id' => $roomTypeId ?: null,
            ]),
            'roomTypes' => RoomType::orderBy('name')->get(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = Room::create($this->validated($request));

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', 'Kamar '.$room->room_number.' berhasil ditambahkan.');
    }

    public function edit(Room $room): View
    {
        return view('admin.master.rooms.form', [
            'room' => $room,
            'roomTypes' => RoomType::orderBy('name')->get(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $room->update($this->validated($request, $room));

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', 'Kamar '.$room->room_number.' berhasil diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        if (BookingDetail::where('room_id', $room->id)->exists()) {
            return back()->with('error', 'Kamar tidak dapat dihapus karena sudah dipakai pada riwayat booking.');
        }

        $room->delete();

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', 'Kamar berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Room $room = null): array
    {
        return $request->validate([
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'room_number' => ['required', 'string', 'max:10', Rule::unique('rooms', 'room_number')->ignore($room?->id)],
            'floor' => ['required', 'integer', 'min:0', 'max:99'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
