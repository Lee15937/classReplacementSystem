<?php

/**
 * Replacement requests, student appeals, and administrative review.
 *
 * @author Lee Mee Liang (23WMR07651) - Class Replacement & Appeal Module
 */

namespace App\Http\Controllers\ReplacementModule;

use App\Http\Controllers\Controller;
use App\Models\CourseEnrollment;
use App\Models\Replacement;
use App\Models\ReplacementAppeal;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Venue;
use App\Notifications\ReplacementWorkflowNotification;
use App\Services\ReplacementModule\ReplacementRosterService;
use App\Services\ReplacementModule\TimetableApiClient;
use App\Services\ReplacementModule\VenueApiClient;
use App\Services\VenueModule\VenueAvailabilityService;
use App\Support\IfaResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ReplacementAppealController extends Controller
{
    public function __construct(
        private readonly VenueAvailabilityService $venueAvailability,
        private readonly TimetableApiClient $timetableApiClient,
        private readonly VenueApiClient $venueApiClient,
        private readonly ReplacementRosterService $rosterService
    ) {}

    public function index(Request $request): View
    {
        $query = ReplacementAppeal::query()
            ->with(['replacement.timetable.courseSubject.subject', 'student'])
            ->latest('created_at');

        $this->applyAppealFilters($query, $request);

        return view('admin.replacementModule.appeal_list', [
            'appeals' => $query->paginate(10)->withQueryString(),
            'statuses' => ['pending', 'approved', 'rejected'],
        ]);
    }

    public function showAppeal(string $appealId): View
    {
        $appeal = ReplacementAppeal::with([
            'replacement.timetable.courseSubject.subject',
            'replacement.timetable.classGroup',
            'replacement.venueAllocation.venue',
            'replacement.roster.student',
            'student',
            'reviewer',
        ])->findOrFail($appealId);

        return view('admin.replacementModule.appeal_detail', compact('appeal'));
    }

    public function downloadEvidence(string $appealId)
    {
        $appeal = ReplacementAppeal::findOrFail($appealId);
        abort_unless($appeal->evidencePath && Storage::disk('local')->exists($appeal->evidencePath), 404);

        return response()->download(Storage::disk('local')->path($appeal->evidencePath));
    }

    public function reviewAppeal(Request $request, string $appealId): RedirectResponse
    {
        $request->merge([
            'adminRemarks' => strip_tags(trim((string) $request->input('adminRemarks'))),
        ]);
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'adminRemarks' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($appealId, $data, $request): void {
            $appeal = ReplacementAppeal::query()->lockForUpdate()->findOrFail($appealId);
            if ($appeal->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Only pending appeals can be reviewed.',
                ]);
            }

            $appeal->update([
                'status' => $data['status'],
                'adminRemarks' => $data['adminRemarks'] ?: null,
                'reviewedBy' => $request->user()->userId,
            ]);
        });

        return redirect()->route('admin.appeals.show', $appealId)
            ->with('success', 'The appeal decision has been recorded.');
    }

    public function adminReplacements(Request $request): View
    {
        $query = Replacement::query()
            ->with(['timetable.courseSubject.subject', 'requester', 'requestedVenue', 'venueAllocation.venue'])
            ->latest('created_at');

        if ($request->filled('status') && in_array($request->string('status')->toString(), ['pending', 'approved', 'rejected', 'cancelled'], true)) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('q')) {
            $term = trim($request->string('q')->toString());
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('replacementId', 'like', "%{$term}%")
                    ->orWhere('timetableId', 'like', "%{$term}%")
                    ->orWhereHas('requester', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$term}%"));
            });
        }

        return view('admin.replacementModule.replacements', [
            'replacements' => $query->paginate(10)->withQueryString(),
        ]);
    }

    public function decideReplacement(Request $request, string $replacementId): RedirectResponse
    {
        $rules = [
            'status' => ['required', Rule::in(['approved', 'rejected'])],
        ];
        if ($request->input('status') === 'approved') {
            $rules['cancellationVerified'] = ['required', 'accepted'];
        }
        $data = $request->validate($rules);

        $replacement = DB::transaction(function () use ($replacementId, $data): Replacement {
            $replacement = Replacement::query()->lockForUpdate()->findOrFail($replacementId);
            if ($replacement->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Only pending replacement requests can be decided.',
                ]);
            }

            if ($data['status'] === 'approved') {
                if (! $replacement->requestedVenueId) {
                    throw ValidationException::withMessages([
                        'venueId' => 'A requested venue is required before approving this replacement.',
                    ]);
                }

                $replacement->update(['status' => 'approved']);
            } else {
                $replacement->update(['status' => 'rejected']);
            }

            return $replacement->fresh();
        });

        if ($data['status'] === 'approved') {
            try {
                $this->venueApiClient->allocateReplacement(
                    $replacement->replacementId,
                    $replacement->requestedVenueId
                );
            } catch (Throwable $exception) {
                $allocationConfirmed = $replacement->venueAllocation()
                    ->where('venueId', $replacement->requestedVenueId)
                    ->whereDate('allocationDate', $replacement->replacementDate)
                    ->where('status', 'locked')
                    ->exists();

                Log::log($allocationConfirmed ? 'warning' : 'error', 'Module 4 venue allocation request did not return a confirmed response.', [
                    'replacementId' => $replacement->replacementId,
                    'venueId' => $replacement->requestedVenueId,
                    'exception' => $exception->getMessage(),
                ]);

                if (! $allocationConfirmed) {
                    DB::transaction(function () use ($replacement): void {
                        $current = Replacement::query()->lockForUpdate()->findOrFail($replacement->replacementId);
                        if ($current->status === 'approved' && ! $current->venueAllocation()->where('status', 'locked')->exists()) {
                            $current->update(['status' => 'pending']);
                        }
                    });

                    throw ValidationException::withMessages([
                        'venueId' => 'The venue service could not confirm the allocation. The request remains pending; please retry.',
                    ]);
                }
            }

            DB::transaction(fn () => $this->rosterService->sync($replacement->fresh()));

            $replacement->requester?->notify(new ReplacementWorkflowNotification($replacement, 'approved'));

            CourseEnrollment::query()
                ->with('student')
                ->where('classGroupId', $replacement->timetable->classGroupId)
                ->where('status', 'active')
                ->each(function (CourseEnrollment $enrollment) use ($replacement): void {
                    $enrollment->student?->notify(
                        new ReplacementWorkflowNotification($replacement, 'class_approved')
                    );
                });
        } else {
            $replacement->requester?->notify(new ReplacementWorkflowNotification($replacement, 'rejected'));
        }

        return redirect()->route('admin.replacements.index')
            ->with('success', 'The replacement request has been '.$data['status'].'.');
    }

    public function createReplacement(): View
    {
        $timetables = Timetable::query()
            ->with(['courseSubject.subject', 'classGroup'])
            ->where('lecturerId', auth()->user()->userId)
            ->orderBy('timetableId')
            ->get();

        $venues = Venue::query()->where('status', 'available')->orderBy('venueCode')->get();

        return view('lecturer.replacementModule.createReplacement', compact('timetables', 'venues'));
    }

    public function storeReplacement(Request $request): RedirectResponse
    {
        $request->merge(['reason' => strip_tags(trim((string) $request->input('reason')))]);
        $data = $request->validate([
            'timetableId' => ['required', 'string', Rule::exists('timetables', 'timetableId')->where('lecturerId', $request->user()->userId)],
            'originalDate' => ['required', 'date', 'before_or_equal:today'],
            'replacementDate' => ['required', 'date', 'after:today'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', 'after:startTime'],
            'requestedVenueId' => ['required', 'string', Rule::exists('venues', 'venueId')->where('status', 'available')],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        try {
            $apiTimetable = $this->timetableApiClient->getTimetableById($data['timetableId']);
        } catch (Throwable $exception) {
            Log::warning('Unable to verify replacement timetable with Module 3 API.', [
                'timetableId' => $data['timetableId'],
                'error' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'timetableId' => 'The timetable service could not verify this class slot. Please retry after the timetable API is available.',
            ]);
        }
        if (($apiTimetable['lecturerId'] ?? null) !== $request->user()->userId) {
            throw ValidationException::withMessages([
                'timetableId' => 'The timetable slot is not assigned to your lecturer account.',
            ]);
        }

        $timetable = Timetable::with('classGroup')->findOrFail($data['timetableId']);
        if (Carbon::parse($data['originalDate'])->format('l') !== $timetable->dayOfWeek) {
            throw ValidationException::withMessages([
                'originalDate' => 'The missed date must fall on this timetable’s scheduled weekday.',
            ]);
        }

        $headcount = CourseEnrollment::query()
            ->where('classGroupId', $timetable->classGroupId)
            ->where('status', 'active')
            ->count();

        if (! $this->venueAvailability->isAvailable(
            $data['requestedVenueId'],
            $data['replacementDate'],
            $data['startTime'],
            $data['endTime'],
            $headcount
        )) {
            throw ValidationException::withMessages([
                'requestedVenueId' => 'The requested venue conflicts with a regular/replacement class or has insufficient capacity.',
            ]);
        }

        $replacement = Replacement::create([
            'replacementId' => $this->nextId(Replacement::class, 'replacementId', 'R'),
            'timetableId' => $timetable->timetableId,
            'requestedBy' => $request->user()->userId,
            'requestedVenueId' => $data['requestedVenueId'],
            'originalDate' => $data['originalDate'],
            'replacementDate' => $data['replacementDate'],
            'startTime' => $data['startTime'],
            'endTime' => $data['endTime'],
            'reason' => $data['reason'],
            'headcount' => $headcount,
            'status' => 'pending',
        ]);

        User::query()->where('role', 'admin')->each(function (User $admin) use ($replacement): void {
            $admin->notify(new ReplacementWorkflowNotification($replacement, 'submitted'));
        });

        return redirect()->route('lecturer.replacements.create')
            ->with('success', 'Replacement request submitted for administrative review.');
    }

    public function createAppeal(string $replacementId): View
    {
        $replacement = $this->findStudentReplacement($replacementId, auth()->user());

        return view('student.replacementModule.appeal_form', compact('replacement'));
    }

    public function storeAppeal(Request $request, string $replacementId): RedirectResponse
    {
        $replacement = $this->findStudentReplacement($replacementId, $request->user());

        $request->merge(['reason' => strip_tags(trim((string) $request->input('reason')))]);
        $data = $request->validate([
            'appealType' => ['required', Rule::in(['clash', 'medical'])],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'evidence' => [
                Rule::requiredIf($request->input('appealType') === 'medical'),
                'nullable',
                'file',
                'max:5120',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
            ],
        ]);

        if ($data['appealType'] === 'clash' && ! $this->studentHasClash($request->user(), $replacement)) {
            throw ValidationException::withMessages([
                'appealType' => 'No timetable clash was found for your enrolled classes at this replacement time.',
            ]);
        }

        if (ReplacementAppeal::query()
            ->where('replacementId', $replacementId)
            ->where('studentId', $request->user()->userId)
            ->exists()) {
            throw ValidationException::withMessages([
                'replacementId' => 'You have already submitted an appeal for this replacement.',
            ]);
        }

        $evidencePath = null;
        if ($request->hasFile('evidence')) {
            $file = $request->file('evidence');
            $evidencePath = $file->storeAs(
                'appeal-evidence',
                Str::uuid().'.'.strtolower($file->extension()),
                'local'
            );
            if ($evidencePath === false) {
                Log::error('Unable to store replacement appeal evidence.', [
                    'studentId' => $request->user()->userId,
                    'replacementId' => $replacement->replacementId,
                ]);
                throw ValidationException::withMessages([
                    'evidence' => 'The evidence file could not be stored. Please try again.',
                ]);
            }
        }

        try {
            DB::transaction(function () use ($data, $evidencePath, $replacement, $request): void {
                ReplacementAppeal::create([
                    'appealId' => $this->nextId(ReplacementAppeal::class, 'appealId', 'RA'),
                    'replacementId' => $replacement->replacementId,
                    'studentId' => $request->user()->userId,
                    'reason' => $data['reason'],
                    'appealType' => $data['appealType'],
                    'evidencePath' => $evidencePath,
                    'status' => 'pending',
                ]);
            });
        } catch (Throwable $exception) {
            if ($evidencePath && ! Storage::disk('local')->delete($evidencePath)) {
                Log::warning('Unable to remove evidence for a failed replacement appeal.', [
                    'replacementId' => $replacement->replacementId,
                    'evidencePath' => $evidencePath,
                ]);
            }

            throw $exception;
        }

        return redirect()->route('student.appeals.index')
            ->with('success', 'Your appeal has been submitted.');
    }

    public function myAppeals(): View
    {
        $studentId = auth()->user()->userId;
        $appeals = ReplacementAppeal::query()
            ->with(['replacement.timetable.courseSubject.subject', 'replacement.venueAllocation.venue'])
            ->where('studentId', $studentId)
            ->latest('created_at')
            ->paginate(10);
        $availableReplacements = Replacement::query()
            ->with(['timetable.courseSubject.subject', 'venueAllocation.venue'])
            ->where('status', 'approved')
            ->whereHas('timetable.classGroup.enrollments', fn (Builder $query) => $query
                ->where('userId', $studentId)
                ->where('status', 'active'))
            ->whereDoesntHave('appeals', fn (Builder $query) => $query->where('studentId', $studentId))
            ->whereHas('venueAllocation', fn (Builder $query) => $query->where('status', 'locked'))
            ->orderBy('replacementDate')
            ->get();

        return view('student.replacementModule.my_appeals', compact('appeals', 'availableReplacements'));
    }

    public function apiReplacements(Request $request): JsonResponse
    {
        try {
            $replacements = Replacement::with(['timetable', 'requester', 'venueAllocation.venue'])
                ->orderBy('replacementId')
                ->get();

            return IfaResponse::success($replacements, 'Class replacements retrieved successfully.', $request, 200, $replacements->count());
        } catch (Throwable $exception) {
            Log::error('Unable to retrieve replacements.', ['exception' => $exception->getMessage()]);

            return IfaResponse::error('Unable to retrieve replacements.', $request, 500);
        }
    }

    public function apiShowReplacement(Request $request, string $id): JsonResponse
    {
        try {
            $replacement = Replacement::with(['timetable', 'requester', 'venueAllocation.venue'])
                ->find($id);
            if (! $replacement) {
                return IfaResponse::fail("Replacement '{$id}' not found.", null, $request, 404);
            }

            return IfaResponse::success($replacement, 'Replacement retrieved successfully.', $request, 200, 1);
        } catch (Throwable $exception) {
            Log::error('Unable to retrieve replacement.', ['replacementId' => $id, 'exception' => $exception->getMessage()]);

            return IfaResponse::error('Unable to retrieve replacement.', $request, 500);
        }
    }

    public function apiAppealsByStudent(Request $request, string $studentId): JsonResponse
    {
        $role = $request->attributes->get('api_role');
        $callerId = $request->attributes->get('api_user_id');
        $isModuleConsumer = in_array($role, ['module1', 'module4'], true);
        if ($role !== 'admin' && ! $isModuleConsumer && ! ($role === 'student' && $callerId === $studentId)) {
            return IfaResponse::fail('Forbidden. You may only view your own appeals.', null, $request, 403);
        }

        try {
            $appeals = ReplacementAppeal::with('replacement')
                ->where('studentId', $studentId)
                ->orderBy('appealId')
                ->get();
            $appeals->each(function (ReplacementAppeal $appeal) use ($isModuleConsumer): void {
                $appeal->setAttribute('appealStatus', $appeal->status);
                $appeal->append('appealStatus');
                $appeal->makeHidden('evidencePath');
                if ($isModuleConsumer) {
                    $appeal->makeHidden(['reason', 'adminRemarks']);
                }
            });

            return IfaResponse::success($appeals, "Appeals for student '{$studentId}' retrieved successfully.", $request, 200, $appeals->count());
        } catch (Throwable $exception) {
            Log::error('Unable to retrieve student appeals.', ['studentId' => $studentId, 'exception' => $exception->getMessage()]);

            return IfaResponse::error('Unable to retrieve student appeals.', $request, 500);
        }
    }

    private function applyAppealFilters(Builder $query, Request $request): void
    {
        if ($request->filled('status') && in_array($request->string('status')->toString(), ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('faculty')) {
            $faculty = trim($request->string('faculty')->toString());
            $query->whereHas('student', fn (Builder $studentQuery) => $studentQuery->where('department', $faculty));
        }

        if ($request->filled('q')) {
            $term = trim($request->string('q')->toString());
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('appealId', 'like', "%{$term}%")
                    ->orWhere('replacementId', 'like', "%{$term}%")
                    ->orWhere('reason', 'like', "%{$term}%")
                    ->orWhereHas('student', function (Builder $studentQuery) use ($term): void {
                        $studentQuery->where('name', 'like', "%{$term}%")
                            ->orWhere('userId', 'like', "%{$term}%")
                            ->orWhere('department', 'like', "%{$term}%");
                    });
            });
        }
    }

    private function findStudentReplacement(string $replacementId, User $student): Replacement
    {
        $replacement = Replacement::with([
            'timetable.courseSubject.subject',
            'venueAllocation.venue',
        ])->findOrFail($replacementId);

        abort_unless($replacement->status === 'approved' && $replacement->venueAllocation?->status === 'locked', 404);

        $isEnrolled = CourseEnrollment::query()
            ->where('classGroupId', $replacement->timetable->classGroupId)
            ->where('userId', $student->userId)
            ->where('status', 'active')
            ->exists();
        abort_unless($isEnrolled, 403);

        return $replacement;
    }

    private function studentHasClash(User $student, Replacement $replacement): bool
    {
        $classGroupIds = CourseEnrollment::query()
            ->where('userId', $student->userId)
            ->where('status', 'active')
            ->whereNotNull('classGroupId')
            ->pluck('classGroupId');

        return Timetable::query()
            ->whereIn('classGroupId', $classGroupIds)
            ->where('timetableId', '!=', $replacement->timetableId)
            ->where('dayOfWeek', Carbon::parse($replacement->replacementDate)->format('l'))
            ->where('startTime', '<', $replacement->endTime)
            ->where('endTime', '>', $replacement->startTime)
            ->exists();
    }

    private function nextId(string $model, string $column, string $prefix): string
    {
        $maxNumber = $model::query()
            ->pluck($column)
            ->map(fn (string $id) => (int) preg_replace('/\D/', '', $id))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT);
    }
}
