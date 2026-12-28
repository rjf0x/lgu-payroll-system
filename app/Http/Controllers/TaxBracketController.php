<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaxBracketRequest;
use App\Models\TaxBracket;
use App\Services\ListSearch;
use App\Services\MasterDataMutationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxBracketController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $brackets = TaxBracket::query()
            ->when($filters['q'] ?? null, fn ($query, $search) => ListSearch::apply($query, $search, ['tax_type', 'pay_frequency']))
            ->orderBy('tax_type')
            ->orderBy('effective_from')
            ->orderBy('minimum_income')
            ->paginate(30)->withQueryString();

        return view('tax-brackets.index', compact('brackets', 'filters'));
    }

    public function create(): View
    {
        return view('tax-brackets.create', [
            'bracket' => new TaxBracket([
                'tax_type' => 'ANNUAL',
                'pay_frequency' => 'ANNUAL',
                'minimum_income' => 0,
                'base_tax' => 0,
                'marginal_tax_rate' => 0,
                'effective_from' => now()->startOfYear()->toDateString(),
            ]),
            'taxTypes' => TaxBracket::query()->distinct()->orderBy('tax_type')->pluck('tax_type'),
            'payFrequencies' => TaxBracket::query()->distinct()->orderBy('pay_frequency')->pluck('pay_frequency'),
        ]);
    }

    public function store(TaxBracketRequest $request, MasterDataMutationService $mutations): RedirectResponse
    {
        $mutations->create(new TaxBracket, $request->validated(), $request->user());

        return redirect()->route('tax-brackets.index')->with('status', 'Tax bracket created.');
    }

    public function edit(TaxBracket $taxBracket): View
    {
        return view('tax-brackets.edit', [
            'bracket' => $taxBracket,
            'taxTypes' => TaxBracket::query()->distinct()->orderBy('tax_type')->pluck('tax_type'),
            'payFrequencies' => TaxBracket::query()->distinct()->orderBy('pay_frequency')->pluck('pay_frequency'),
        ]);
    }

    public function update(TaxBracketRequest $request, TaxBracket $taxBracket, MasterDataMutationService $mutations): RedirectResponse
    {
        $taxBracket = $mutations->update($taxBracket, $request->validated(), $request->user());

        return redirect()->route('tax-brackets.index')->with('status', 'Tax bracket updated.');
    }

    public function destroy(TaxBracket $taxBracket, MasterDataMutationService $mutations): RedirectResponse
    {
        $mutations->delete($taxBracket, auth()->user());

        return redirect()->route('tax-brackets.index')->with('status', 'Tax bracket deleted.');
    }
}
