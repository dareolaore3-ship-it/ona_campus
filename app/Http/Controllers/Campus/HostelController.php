<?php

namespace App\Http\Controllers\Campus;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Hostel;
use App\Models\HostelRoom;
use App\Models\RoomAllocation;
use App\Models\Student;
use App\Services\Academic\AcademicCalendar;
use App\Services\Notifications\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Accommodation: hostels, rooms and per-session allocations with capacity checks. */
class HostelController extends Controller
{
    use ActsForInstitution;

    public function index(Request $request, AcademicCalendar $calendar)
    {
        $year = $request->input('academic_year', $calendar->currentAcademicYear($this->institutionId()));
        $hostels = Hostel::with(['rooms' => fn ($q) => $q->orderBy('number')->withCount(['allocations as occupied' => fn ($a) => $a->where('academic_year', $year)->whereNull('vacated_at')])])->orderBy('name')->get();
        $allocations = RoomAllocation::with(['room.hostel', 'student.user'])->where('academic_year', $year)->whereNull('vacated_at')->latest()->limit(100)->get();

        return view('campus.hostels.index', compact('hostels', 'allocations', 'year'));
    }

    public function storeHostel(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('hostels')->where('university_id', $this->institutionId())],
            'gender' => ['required', Rule::in(array_keys(Hostel::GENDERS))],
            'warden_name' => 'nullable|string|max:120',
        ]);
        Hostel::create($data);

        return back()->with('success', 'Hostel added.');
    }

    public function storeRoom(Request $request, Hostel $hostel)
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:20', Rule::unique('hostel_rooms')->where('hostel_id', $hostel->id)],
            'capacity' => 'required|integer|min:1|max:50',
            'annual_fee' => 'nullable|numeric|min:0',
        ]);
        $hostel->rooms()->create($data);

        return back()->with('success', "Room {$data['number']} added to {$hostel->name}.");
    }

    public function allocate(Request $request, Notifier $notifier)
    {
        $id = $this->institutionId();
        $data = $request->validate([
            'hostel_room_id' => ['required', 'integer'],
            'student' => ['required', 'string', 'max:60'],
            'academic_year' => ['required', 'regex:/^\d{4}-\d{4}$/'],
        ]);
        $room = HostelRoom::with('hostel')->whereKey($data['hostel_room_id'])->whereHas('hostel')->first();
        abort_unless($room, 404); // Hostel is tenant-scoped, so another institution's room is not found.
        $student = Student::with('user')->where('university_id', $id)->where('student_id', $data['student'])->first();
        if (! $student) {
            throw ValidationException::withMessages(['student' => 'No student at this institution has that number.']);
        }
        if (! $room->is_available) {
            throw ValidationException::withMessages(['hostel_room_id' => 'This room is closed for allocation.']);
        }
        $gender = strtolower((string) ($student->gender ?? $student->user?->gender ?? ''));
        if ($room->hostel->gender !== 'mixed' && $gender !== '' && $gender !== $room->hostel->gender) {
            throw ValidationException::withMessages(['hostel_room_id' => "{$room->hostel->name} is a " . strtolower(Hostel::GENDERS[$room->hostel->gender]) . ' hostel.']);
        }

        $allocation = DB::transaction(function () use ($room, $student, $data, $request) {
            HostelRoom::whereKey($room->id)->lockForUpdate()->first();
            if (RoomAllocation::where('student_id', $student->id)->where('academic_year', $data['academic_year'])->whereNull('vacated_at')->exists()) {
                throw ValidationException::withMessages(['student' => 'This student already has a room for ' . $data['academic_year'] . '.']);
            }
            if ($room->occupants($data['academic_year']) >= $room->capacity) {
                throw ValidationException::withMessages(['hostel_room_id' => "Room {$room->number} is full."]);
            }

            return RoomAllocation::create(['hostel_room_id' => $room->id, 'student_id' => $student->id, 'academic_year' => $data['academic_year'], 'allocated_by' => $request->user()->id]);
        });
        ActivityLog::log('hostel.allocated', "Allocated {$student->student_id} to {$room->hostel->name} room {$room->number}", ['entity_type' => RoomAllocation::class, 'entity_id' => $allocation->id]);
        $notifier->send($student->user_id, 'accommodation', 'Room allocated', "You have been allocated {$room->hostel->name}, room {$room->number}, for {$data['academic_year']}.", ['url' => route('accommodation.mine')]);

        return back()->with('success', "{$student->user?->name} allocated to room {$room->number}.");
    }

    public function vacate(RoomAllocation $allocation)
    {
        abort_if($allocation->vacated_at, 422, 'Already vacated.');
        $allocation->update(['vacated_at' => now()]);
        ActivityLog::log('hostel.vacated', "Allocation #{$allocation->id} vacated", ['entity_type' => RoomAllocation::class, 'entity_id' => $allocation->id]);

        return back()->with('success', 'Room vacated.');
    }

    /** A student's own accommodation. */
    public function mine(Request $request)
    {
        $student = $request->user()->student;
        abort_unless($student, 403);
        $allocations = RoomAllocation::with('room.hostel')->where('student_id', $student->id)->latest()->get();

        return view('campus.hostels.mine', compact('allocations'));
    }
}
