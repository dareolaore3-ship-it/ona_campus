<?php

namespace App\Http\Controllers\Campus;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\ParentChildLink;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Document management. Files live on the private disk and are streamed only
 * after a server-side check: staff see everything in their institution; a
 * student sees community documents and their own records; a verified parent
 * sees community documents and records of their linked children.
 */
class DocumentController extends Controller
{
    use ActsForInstitution;

    private const STAFF_ROLES = ['university-admin', 'registrar', 'bursar'];

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Document::with(['student.user', 'uploader'])->latest();
        if (! $this->isStaff($user)) {
            $studentIds = $this->visibleStudentIds($user);
            $query->where(fn ($q) => $q->where('visibility', 'community')
                ->orWhere(fn ($w) => $w->where('visibility', 'student')->whereIn('student_id', $studentIds)));
        }

        return view('campus.documents.index', [
            'documents' => $query->paginate(30),
            'canManage' => $this->isStaff($user),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($this->isStaff($request->user()), 403);
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'category' => ['required', Rule::in(array_keys(Document::CATEGORIES))],
            'visibility' => ['required', Rule::in(array_keys(Document::VISIBILITY))],
            'student_number' => ['nullable', 'string', 'max:60', 'required_if:visibility,student'],
            'file' => 'required|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,txt',
        ]);
        $studentId = null;
        if (! empty($data['student_number'])) {
            $studentId = Student::where('university_id', $this->institutionId())->where('student_id', $data['student_number'])->value('id');
            if (! $studentId) {
                throw ValidationException::withMessages(['student_number' => 'No student at this institution has that number.']);
            }
        }
        $file = $request->file('file');
        $path = $file->store('documents/' . $this->institutionId(), 'local');
        $document = Document::create([
            'student_id' => $studentId, 'uploaded_by' => $request->user()->id, 'title' => $data['title'],
            'category' => $data['category'], 'visibility' => $data['visibility'], 'file_path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255), 'mime' => $file->getMimeType(), 'size' => $file->getSize(),
        ]);
        ActivityLog::log('documents.uploaded', "Uploaded document \"{$document->title}\" ({$document->visibility})", ['entity_type' => Document::class, 'entity_id' => $document->id]);

        return back()->with('success', 'Document uploaded.');
    }

    public function download(Request $request, Document $document)
    {
        abort_unless($this->canView($request->user(), $document), 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function destroy(Request $request, Document $document)
    {
        abort_unless($this->isStaff($request->user()), 403);
        Storage::disk('local')->delete($document->file_path);
        ActivityLog::log('documents.deleted', "Deleted document \"{$document->title}\"", ['entity_type' => Document::class, 'entity_id' => $document->id, 'severity' => 'warning']);
        $document->delete();

        return back()->with('success', 'Document deleted.');
    }

    private function isStaff(User $user): bool
    {
        return in_array($user->role?->slug, self::STAFF_ROLES, true);
    }

    private function canView(User $user, Document $document): bool
    {
        if ((int) $document->university_id !== (int) $user->university_id) {
            return false;
        }
        if ($this->isStaff($user) || $document->visibility === 'community') {
            return true;
        }

        return $document->visibility === 'student' && in_array($document->student_id, $this->visibleStudentIds($user), true);
    }

    /** @return array<int, int> */
    private function visibleStudentIds(User $user): array
    {
        if ($user->student) {
            return [$user->student->id];
        }
        if ($user->parent) {
            return ParentChildLink::where('parent_id', $user->parent->id)->active()->pluck('student_id')->map(fn ($id) => (int) $id)->all();
        }

        return [];
    }
}
