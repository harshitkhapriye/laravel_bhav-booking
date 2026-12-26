<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockSummary\UpdateBankBalanceRequest;
use App\Http\Requests\StockSummary\UpdateBullionRequest;
use App\Http\Requests\StockSummary\UpdateCashRequest;
use App\Models\Bank;
use App\Services\StockSummaryEditService;
use App\Services\StockSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class StockSummaryController extends Controller
{
    public function __construct(
        protected StockSummaryService $summaryService,
        protected StockSummaryEditService $editService
    ) {}

    public function index(): View
    {
        return view('vendors.stock_summary.index', [
            'summary' => $this->summaryService->summary(),
        ]);
    }

    public function updateBullion(UpdateBullionRequest $request, string $metal): JsonResponse
    {
        $summary = $this->editService->updateBullion(
            $metal,
            $request->validated('fine_weight'),
            $request->validated('remark'),
            $request
        );

        $label = strtolower($metal) === 'gold' ? 'Fine Gold 24K' : 'Fine Silver 999';

        return response()->json([
            'status' => 'success',
            'message' => "{$label} updated successfully.",
            'summary' => $summary,
        ]);
    }

    public function updateCash(UpdateCashRequest $request): JsonResponse
    {
        $summary = $this->editService->updateCash(
            $request->validated('amount'),
            $request->validated('remark'),
            $request
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Shop Cash updated successfully.',
            'summary' => $summary,
        ]);
    }

    public function updateBank(UpdateBankBalanceRequest $request, Bank $bank): JsonResponse
    {
        $summary = $this->editService->updateBankBalance(
            $bank,
            $request->validated('amount'),
            $request->validated('remark'),
            $request
        );

        return response()->json([
            'status' => 'success',
            'message' => "{$bank->name} balance updated successfully.",
            'summary' => $summary,
        ]);
    }
}
