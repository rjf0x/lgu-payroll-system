<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeductionTypeRequest;
use App\Models\DeductionType;
use App\Services\ListSearch;
use App\Services\MasterDataMutationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DeductionTypeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE'])],
        ]);
        $deductionTypes = DeductionType::query()
            ->when($filters['q'] ?? null, fn ($query, $search) => ListSearch::apply($query, $search, ['deduction_name', 'deduction_category']))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('deduction_category')
            ->orderBy('deduction_name')
            ->paginate(25)->withQueryString();

        return view('deduction-types.index', compact('deductionTypes', 'filters'));
    }

    public function create(): View
    {
        return view('deduction-types.create', [
            'deductionType' => new DeductionType([
                'computation_type' => 'MANUAL',
                'is_statutory' => false,
                'is_pre_tax' => false,
                'status' => 'ACTIVE',
            ]),
            'categories' => DeductionType::query()->distinct()->orderBy('deduction_category')->pluck('deduction_category'),
        ]);
    }

    public function store(DeductionTypeRequest $request, MasterDataMutationService $mutations): RedirectResponse
    {
        $mutations->create(new DeductionType, $request->validated(), $request->user());

        return redirect()->route('deduction-types.index')->with('status', 'Deduction type created.');
    }

    public function edit(DeductionType $deductionType): View
    {
        return view('deduction-types.edit', [
            'deductionType' => $deductionType,
            'categories' => DeductionType::query()->distinct()->orderBy('deduction_category')->pluck('deduction_category'),
        ]);
    }

    public function update(DeductionTypeRequest $request, DeductionType $deductionType, MasterDataMutationService $mutations): RedirectResponse
    {
        $deductionType = $mutations->update($deductionType, $request->validated(), $request->user());

        return redirect()->route('deduction-types.index')->with('status', 'Deduction type updated.');
    }

    public function destroy(DeductionType $deductionType, MasterDataMutationService $mutations): RedirectResponse
    {
        $mutations->delete($deductionType, auth()->user());

        return redirect()->route('deduction-types.index')->with('status', 'Deduction type deleted.');
    }
}
