<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\RoomRequest;
use App\Models\Polyclinic;
use App\Models\Room;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function __construct(private readonly MasterDataService $masterService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $roomType = $request->input('room_type');
        $status = $request->input('status');

        $rooms = Room::query()
            ->with('polyclinic:id,code,name')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('room_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('ward_name', 'like', "%{$search}%")
                        ->orWhere('class_name', 'like', "%{$search}%");
                });
            })
            ->when(filled($roomType), fn ($q) => $q->where('room_type', $roomType))
            ->when($status !== null && $status !== '', fn ($q) => $q->where('is_active', (bool) $status))
            ->orderBy('room_code')
            ->paginate(12)
            ->withQueryString();

        $polyclinics = Polyclinic::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);

        return view('master.rooms.index', compact('rooms', 'polyclinics', 'search', 'roomType', 'status'));
    }

    public function store(RoomRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->masterService->createRecord(
            Room::class,
            $data,
            'master_rooms',
            "Menambahkan master ruangan: {$data['name']} ({$data['room_code']})"
        );

        return redirect()->route('master.rooms.index')
            ->with('success', "Ruangan {$data['name']} berhasil ditambahkan.");
    }

    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        $this->masterService->updateRecord(
            $room,
            $request->validated(),
            'master_rooms',
            "Memperbarui master ruangan: {$room->name} ({$room->room_code})"
        );

        return redirect()->route('master.rooms.index')
            ->with('success', "Ruangan {$room->name} berhasil diperbarui.");
    }

    public function destroy(Room $room): RedirectResponse
    {
        $name = $room->name;
        $this->masterService->deleteRecord(
            $room,
            'master_rooms',
            "Menghapus (arsip) master ruangan: {$name} ({$room->room_code})"
        );

        return redirect()->route('master.rooms.index')
            ->with('success', "Ruangan {$name} berhasil diarsipkan.");
    }
}
