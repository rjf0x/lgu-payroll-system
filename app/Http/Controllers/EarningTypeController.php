<?php

namespace App\Http\Controllers;

use App\Http\Requests\EarningTypeRequest;
use App\Models\EarningType;
use App\Services\ListSearch;
use App\Services\MasterDataMutationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EarningTypeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE'])],
        ]);
        $earningTypes = EarningType::query()
            ->when($filters['q'] ?? null, fn ($query, $search) => ListSearch::apply($query, $search, ['earning_name', 'earning_category']))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('earning_name')->paginate(15)->withQueryString();

        return view('earning-types.index', compact('earningTypes', 'filters'));
    }

    public function create(): View
    {
        return view('earning-types.create', [
            'earningType' => new EarningType([
                'computation_type' => 'MANUAL',
                'is_taxable' => false,
                'is_recurring' => true,
                'status' => 'ACTIVE',
            ]),
            'categories' => EarningType::query()->distinct()->orderBy('earning_category')->pluck('earning_category'),
        ]);
    }

    public function store(EarningTypeRequest $request, MasterDataMutationService $mutations): RedirectResponse
    {
        $mutations->create(new EarningType, $request->validated(), $request->user());

        return redirect()->route('earning-types.index')->with('status', 'Earning type created.');
    }

    public function edit(EarningType $earningType): View
    {
        return view('earning-types.edit', [
            'earningType' => $earningType,
            'categories' => EarningType::query()->distinct()->orderBy('earning_category')->pluck('earning_category'),
        ]);
    }

    public function update(EarningTypeRequest $request, EarningType $earningType, MasterDataMutationService $mutations): RedirectResponse
    {
        $earningType = $mutations->update($earningType, $request->validated(), $request->user());

        return redirect()->route('earning-types.index')->with('status', 'Earning type updated.');
    }

    public function destroy(EarningType $earningType, MasterDataMutationService $mutations): RedirectResponse
    {
        $mutations->delete($earningType, auth()->user());

        return redirect()->route('earning-types.index')->with('status', 'Earning type deleted.');
    }
}
