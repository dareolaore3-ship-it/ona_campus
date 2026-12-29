<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Concerns\ActsForInstitution;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    use ActsForInstitution;

    public function index(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->where('university_id', $this->institutionId())
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', $request->string('action') . '%'))
            ->latest('id')->paginate(40)->withQueryString();

        return view('academics.audit-log', compact('logs'));
    }
}
