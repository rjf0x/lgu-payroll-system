<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompensationProfileRequest;
use App\Models\CompensationProfile;
use App\Models\Employee;
use App\Models\EmploymentRecord;
use App\Models\SalaryGradeStep;
use App\Services\EmployeeWorkspaceContext;
use App\Services\ListSearch;
use App\Services\MasterDataMutationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompensationProfileController extends Controller
{
    public function __construct(private readonly EmployeeWorkspaceContext $workspace) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $employeeId = $this->workspace->employeeId();
        $filterEmployee = $employeeId !== null ? Employee::findOrFail($employeeId) : null;

        $profiles = CompensationProfile::query()
            ->with(['employmentRecord.employee', 'employmentRecord.position', 'gradeStep.salarySchedule'])
            ->when($employeeId !== null, fn ($query) => $query->whereHas('employmentRecord', fn ($employment) => $employment->where('employee_id', $employeeId)))
            ->when($filters['q'] ?? null, fn ($query, $search) => ListSearch::apply($query, $search, ['employmentRecord.employee.first_name', 'employmentRecord.employee.middle_name', 'employmentRecord.employee.last_name', 'employmentRecord.employee.employee_number', 'employmentRecord.position.position_title']))
            ->orderByDesc('effective_from')
            ->paginate(15)->withQueryString();

        return view('compensation-profiles.index', compact('profiles', 'filterEmployee', 'filters'));
    }

    public function create(): View
    {
        return view('compensation-profiles.create', $this->formData(new CompensationProfile([
            'employment_id' => $this->workspace->employmentId(),
            'basis' => 'GRADE_STEP',
            'pay_basis' => CompensationProfile::BASIS_MONTHLY,
            'service_fraction' => 1.0000,
            'effective_from' => now()->toDateString(),
        ])));
    }

    public function store(CompensationProfileRequest $request, MasterDataMutationService $mutations): RedirectResponse
    {
        $profile = $mutations->create(new CompensationProfile, $this->payload($request), $request->user());

        return $this->workspace->redirect((int) $profile->employmentRecord->employee_id, 'compensation', 'Compensation profile created.') ?? redirect()
            ->route('compensation-profiles.show', $profile)
            ->with('status', 'Compensation profile created.');
    }

    public function show(CompensationProfile $compensationProfile): View
    {
        $compensationProfile->load([
            'employmentRecord.employee',
            'employmentRecord.position',
            'gradeStep.salarySchedule',
        ]);

        return view('compensation-profiles.show', ['profile' => $compensationProfile]);
    }

    public function edit(CompensationProfile $compensationProfile): View
    {
        $compensationProfile->basis = $compensationProfile->grade_step_id !== null ? 'GRADE_STEP' : 'DIRECT_RATE';

        return view('compensation-profiles.edit', $this->formData($compensationProfile));
    }

    public function update(CompensationProfileRequest $request, CompensationProfile $compensationProfile, MasterDataMutationService $mutations): RedirectResponse
    {
        $compensationProfile = $mutations->update($compensationProfile, $this->payload($request), $request->user());

        return $this->workspace->redirect((int) $compensationProfile->employmentRecord->employee_id, 'compensation', 'Compensation profile updated.') ?? redirect()
            ->route('compensation-profiles.show', $compensationProfile)
            ->with('status', 'Compensation profile updated.');
    }

    public function destroy(CompensationProfile $compensationProfile, MasterDataMutationService $mutations): RedirectResponse
    {
        $mutations->delete($compensationProfile, auth()->user());

        return redirect()
            ->route('compensation-profiles.index')
            ->with('status', 'Compensation profile deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(CompensationProfileRequest $request): array
    {
        return $request->safe()->except('basis');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(CompensationProfile $profile): array
    {
        return [
            'profile' => $profile,
            'employments' => EmploymentRecord::with(['employee', 'position'])->get(),
            'gradeSteps' => SalaryGradeStep::with('salarySchedule')
                ->orderBy('salary_schedule_id')
                ->orderBy('grade_number')
                ->orderBy('step_number')
                ->get(),
        ] + $this->workspace->viewData(employmentId: $profile->employment_id);
    }
}
