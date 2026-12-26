<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\BullionStock;
use App\Models\ShopCash;
use App\Models\StockSummaryLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockSummaryEditService
{
    public function __construct(protected StockSummaryService $summaryService) {}

    public function updateBullion(string $metal, float|int|string $fineWeight, ?string $remark, Request $request): array
    {
        $normalizedMetal = strtoupper(trim($metal));
        if (! in_array($normalizedMetal, ['GOLD', 'SILVER'], true)) {
            throw new InvalidArgumentException('Invalid metal type.');
        }

        $shopId = $this->summaryService->shopId();
        $newValue = round((float) $fineWeight, 3);
        $cleanRemark = $this->cleanRemark($remark);
        $userId = $request->user()?->id;

        DB::transaction(function () use ($shopId, $normalizedMetal, $newValue, $cleanRemark, $userId, $request) {
            $row = BullionStock::query()
                ->where('shop_id', $shopId)
                ->where('metal', $normalizedMetal)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                $row = BullionStock::firstOrCreate(
                    ['shop_id' => $shopId, 'metal' => $normalizedMetal],
                    ['fine_weight' => 0]
                );
                $row = BullionStock::query()
                    ->where('id', $row->id)
                    ->lockForUpdate()
                    ->first();
            }

            $oldValue = round((float) $row->fine_weight, 3);
            $row->fine_weight = $newValue;
            $row->updated_by = $userId;
            $row->save();

            StockSummaryLog::create([
                'shop_id' => $shopId,
                'target' => $normalizedMetal === 'GOLD' ? 'BULLION_GOLD' : 'BULLION_SILVER',
                'target_id' => $row->id,
                'old_value' => $oldValue,
                'new_value' => $newValue,
                'remark' => $cleanRemark,
                'user_id' => $userId,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return $this->summaryService->summary($shopId);
    }

    public function updateCash(float|int|string $amount, ?string $remark, Request $request): array
    {
        $shopId = $this->summaryService->shopId();
        $newValue = round((float) $amount, 2);
        $cleanRemark = $this->cleanRemark($remark);
        $userId = $request->user()?->id;

        DB::transaction(function () use ($shopId, $newValue, $cleanRemark, $userId, $request) {
            $row = ShopCash::query()
                ->where('shop_id', $shopId)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                $row = ShopCash::firstOrCreate(
                    ['shop_id' => $shopId],
                    ['amount' => 0]
                );
                $row = ShopCash::query()
                    ->where('id', $row->id)
                    ->lockForUpdate()
                    ->first();
            }

            $oldValue = round((float) $row->amount, 2);
            $row->amount = $newValue;
            $row->updated_by = $userId;
            $row->save();

            StockSummaryLog::create([
                'shop_id' => $shopId,
                'target' => 'SHOP_CASH',
                'target_id' => $row->id,
                'old_value' => $oldValue,
                'new_value' => $newValue,
                'remark' => $cleanRemark,
                'user_id' => $userId,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return $this->summaryService->summary($shopId);
    }

    public function updateBankBalance(Bank $bank, float|int|string $amount, ?string $remark, Request $request): array
    {
        $shopId = $this->summaryService->shopId();
        $newValue = round((float) $amount, 2);
        $cleanRemark = $this->cleanRemark($remark);
        $userId = $request->user()?->id;

        DB::transaction(function () use ($bank, $shopId, $newValue, $cleanRemark, $userId, $request) {
            $locked = Bank::query()
                ->where('id', $bank->id)
                ->where('shop_id', $shopId)
                ->lockForUpdate()
                ->firstOrFail();

            $oldValue = round((float) ($locked->balance ?? 0), 2);
            $locked->balance = $newValue;
            $locked->save();

            StockSummaryLog::create([
                'shop_id' => $shopId,
                'target' => 'BANK',
                'target_id' => $locked->id,
                'old_value' => $oldValue,
                'new_value' => $newValue,
                'remark' => $cleanRemark,
                'user_id' => $userId,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return $this->summaryService->summary($shopId);
    }

    private function cleanRemark(?string $remark): ?string
    {
        if ($remark === null) {
            return null;
        }

        $trimmed = trim($remark);

        return $trimmed === '' ? null : mb_substr($trimmed, 0, 255);
    }
}
