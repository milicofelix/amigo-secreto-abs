<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use App\Models\OrganizerRequest;
use App\Services\OrganizerEnrollment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SuperAdminOrganizerRequestsController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['status' => ['nullable', Rule::in(array_keys(OrganizerRequest::LABELS))]]);
        $status = $request->has('status') ? ($data['status'] ?? null) : OrganizerRequest::REVIEW;
        $applications = OrganizerRequest::query()->with('reviewer:id,name')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();
        $labels = OrganizerRequest::LABELS;

        return view('amigo-secreto.super-admin.organizer-requests', compact('applications', 'status', 'labels'));
    }

    public function decide(Request $request, OrganizerRequest $application, OrganizerEnrollment $enrollment)
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['approve', 'reject'])]]);
        $enrollment->decide($application->id, $request->user(), $data['decision'] === 'approve');

        return back()->with('status', 'Decisão registrada. O aviso foi encaminhado para envio.');
    }

    public function resend(OrganizerRequest $application, OrganizerEnrollment $enrollment)
    {
        $enrollment->resend($application->id);

        return back()->with('status', 'O aviso foi encaminhado para reenvio.');
    }
}
