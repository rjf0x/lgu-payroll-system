<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeDeductionAssignmentRequest;
use App\Models\DeductionType;
use App\Models\Employee;
use App\Models\EmployeeDeductionAssignment;
use App\Models\EmploymentRecord;
use App\Services\EmployeeWorkspaceContext;
use App\Services\ListSearch;
use App\Services\MasterDataMutationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeDeductionAssignmentController extends Controller
{
    public function __construct(private readonly EmployeeWorkspaceContext $workspace) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE'])],
        ]);
        $employeeId = $this->workspace->employeeId();
        $filterEmployee = $employeeId !== null ? Employee::findOrFail($employeeId) : null;

        $assignments = EmployeeDeductionAssignment::query()
            ->with(['employmentRecord.employee', 'employmentRecord.position', 'deductionType'])
            ->when($employeeId !== null, fn ($query) => $query->whereHas('employmentRecord', fn ($employment) => $employment->where('employee_id', $employeeId)))
            ->when($filters['q'] ?? null, fn ($query, $search) => ListSearch::apply($query, $search, ['employmentRecord.employee.first_name', 'employmentRecord.employee.middle_name', 'employmentRecord.employee.last_name', 'employmentRecord.employee.employee_number', 'deductionType.deduction_name', 'reference_number']))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('effective_from')
            ->paginate(15)->withQueryString();

        return view('employee-deduction-assignments.index', compact('assignments', 'filterEmployee', 'filters'));
    }

    public function create(): View
    {
        return view('employee-deduction-assignments.create', $this->formData(new EmployeeDeductionAssignment([
            'employment_id' => $this->workspace->employmentId(),
            'status' => 'ACTIVE',
            'effective_from' => now()->toDateString(),
        ])));
    }

    public function store(EmployeeDeductionAssignmentRequest $request, MasterDataMutationService $mutations): RedirectResponse
    {
        $assignment = $mutations->create(new EmployeeDeductionAssignment, $request->validated(), $request->user());

        return $this->workspace->redirect((int) $assignment->employmentRecord->employee_id, 'deductions', 'Deduction assignment created.') ?? redirect()->route('employee-deduction-assignments.index')->with('status', 'Deduction assignment created.');
    }

    public function edit(EmployeeDeductionAssignment $employeeDeductionAssignment): View
    {
        return view('employee-deduction-assignments.edit', $this->formData($employeeDeductionAssignment));
    }

    public function update(EmployeeDeductionAssignmentRequest $request, EmployeeDeductionAssignment $employeeDeductionAssignment, MasterDataMutationService $mutations): RedirectResponse
    {
        $employeeDeductionAssignment = $mutations->update($employeeDeductionAssignment, $request->validated(), $request->user());

        return $this->workspace->redirect((int) $employeeDeductionAssignment->employmentRecord->employee_id, 'deductions', 'Deduction assignment updated.') ?? redirect()->route('employee-deduction-assignments.index')->with('status', 'Deduction assignment updated.');
    }

    public function destroy(EmployeeDeductionAssignment $employeeDeductionAssignment, MasterDataMutationService $mutations): RedirectResponse
    {
        $mutations->delete($employeeDeductionAssignment, auth()->user());

        return redirect()->route('employee-deduction-assignments.index')->with('status', 'Deduction assignment deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(EmployeeDeductionAssignment $assignment): array
    {
        return [
            'assignment' => $assignment,
            'employments' => EmploymentRecord::with(['employee', 'position'])->get(),
            'deductionTypes' => DeductionType::orderBy('deduction_name')->get(),
        ] + $this->workspace->viewData(employmentId: $assignment->employment_id);
    }
}
