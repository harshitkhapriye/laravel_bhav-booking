<?php

namespace App\Services;

use App\Models\Bank;
use App\Models\BullionStock;
use App\Models\ShopCash;

class StockSummaryService
{
    public function shopId(?int $shopId = null): int
    {
        return $shopId ?? (int) config('shop.id', 1);
    }

    /**
     * Inventory stock summary.
     * TODO: Read from future `stock_items` / inventory module tables once built.
     */
    public function inventory(?int $shopId = null): array
    {
        return [
            'gold' => [
                'gross' => 0.0,
                'net' => 0.0,
                'fine' => 0.0,
            ],
            'silver' => [
                'gross' => 0.0,
                'net' => 0.0,
                'fine' => 0.0,
            ],
            'artificial' => [
                'items' => 0,
                'cost' => 0.0,
            ],
            'stone' => [
                'items' => 0,
                'net' => 0.0,
                'cost' => 0.0,
            ],
            'franchise' => [
                'net' => 0.0,
                'items' => 0,
                'cost' => 0.0,
            ],
        ];
    }

    /**
     * Bullion pure metal reserves from `bullion_stocks`.
     * Auto-creates GOLD and SILVER rows with fine_weight = 0 on first read.
     */
    public function bullion(?int $shopId = null): array
    {
        $sid = $this->shopId($shopId);

        $rows = BullionStock::query()
            ->where('shop_id', $sid)
            ->get(['id', 'shop_id', 'metal', 'fine_weight'])
            ->keyBy(fn (BullionStock $row) => strtoupper((string) $row->metal));

        foreach (['GOLD', 'SILVER'] as $metal) {
            if (! $rows->has($metal)) {
                $rows->put(
                    $metal,
                    BullionStock::firstOrCreate(
                        ['shop_id' => $sid, 'metal' => $metal],
                        ['fine_weight' => 0]
                    )
                );
            }
        }

        return [
            'gold_fine' => round((float) $rows->get('GOLD')->fine_weight, 3),
            'silver_fine' => round((float) $rows->get('SILVER')->fine_weight, 3),
        ];
    }

    /**
     * Kaccha (informal / loose) stock summary.
     * TODO: Read from future `kaccha_stocks` / loose udhar module table once built.
     */
    public function kaccha(?int $shopId = null): array
    {
        return [
            'gold' => [
                'weight' => 0.0,
                'fine' => 0.0,
                'pcs' => 0,
            ],
            'silver' => [
                'weight' => 0.0,
                'fine' => 0.0,
                'pcs' => 0,
            ],
        ];
    }

    /**
     * Girvi (pledged items & principal lent) summary.
     * TODO: Read from future `girvi_loans` / `girvi_items` tables once built.
     */
    public function girvi(?int $shopId = null): array
    {
        return [
            'total_given' => 0.0,
            'recovered' => 0.0,
            'pending' => 0.0,
            'total_items' => 0,
        ];
    }

    /**
     * Udhari (Credit / Jama & Debit / Udhar) summary.
     * Sign convention: total = in - out (signed; negative means shop is net out / receivable or payable per ledger).
     * TODO: Read from future `udhari_entries` / party ledger table once built.
     */
    public function udhari(?int $shopId = null): array
    {
        return [
            'amount' => [
                'out' => 0.0,
                'in' => 0.0,
                'total' => 0.0,
            ],
            'gold' => [
                'out' => 0.0,
                'in' => 0.0,
                'total' => 0.0,
            ],
            'silver' => [
                'out' => 0.0,
                'in' => 0.0,
                'total' => 0.0,
            ],
        ];
    }

    /**
     * Amount summary: shop cash + ALL active banks.
     * Reads `shop_cash` once and `banks` once (no N+1).
     */
    public function amount(?int $shopId = null): array
    {
        $sid = $this->shopId($shopId);

        $cashRow = ShopCash::query()
            ->where('shop_id', $sid)
            ->first(['id', 'shop_id', 'amount']);

        if (! $cashRow) {
            $cashRow = ShopCash::firstOrCreate(
                ['shop_id' => $sid],
                ['amount' => 0]
            );
        }

        $bankRows = Bank::query()
            ->where('shop_id', $sid)
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'account_no', 'account_no_masked', 'balance']);

        $banks = [];
        $bankTotal = 0.0;

        foreach ($bankRows as $bank) {
            $balance = round((float) ($bank->balance ?? 0), 2);
            $bankTotal += $balance;

            $masked = $bank->account_no_masked;
            if ($masked === null || trim((string) $masked) === '') {
                $rawAcct = trim((string) ($bank->account_no ?? ''));
                $masked = $rawAcct !== ''
                    ? '•••• '.substr($rawAcct, -4)
                    : null;
            }

            $banks[] = [
                'id' => (int) $bank->id,
                'name' => (string) $bank->name,
                'account_no_masked' => $masked,
                'balance' => $balance,
            ];
        }

        $shopCash = round((float) $cashRow->amount, 2);
        $bankTotal = round($bankTotal, 2);

        return [
            'shop_cash' => $shopCash,
            'banks' => $banks,
            'bank_total' => $bankTotal,
            'total' => round($shopCash + $bankTotal, 2),
        ];
    }

    /**
     * Physical shop metal stock total (Inventory + Bullion + Kaccha; Udhar NOT included).
     */
    public function shopMetal(
        ?int $shopId = null,
        ?array $inventory = null,
        ?array $bullion = null,
        ?array $kaccha = null
    ): array {
        $sid = $this->shopId($shopId);
        $inv = $inventory ?? $this->inventory($sid);
        $bul = $bullion ?? $this->bullion($sid);
        $kac = $kaccha ?? $this->kaccha($sid);

        $goldFine = round((float) $inv['gold']['fine'] + (float) $bul['gold_fine'] + (float) $kac['gold']['fine'], 3);
        $goldNet = round((float) $inv['gold']['net'] + (float) $bul['gold_fine'] + (float) $kac['gold']['weight'], 3);
        $goldGross = round((float) $inv['gold']['gross'] + (float) $bul['gold_fine'] + (float) $kac['gold']['weight'], 3);

        $silverFine = round((float) $inv['silver']['fine'] + (float) $bul['silver_fine'] + (float) $kac['silver']['fine'], 3);
        $silverNet = round((float) $inv['silver']['net'] + (float) $bul['silver_fine'] + (float) $kac['silver']['weight'], 3);
        $silverGross = round((float) $inv['silver']['gross'] + (float) $bul['silver_fine'] + (float) $kac['silver']['weight'], 3);

        return [
            'gold' => [
                'fine' => $goldFine,
                'net' => $goldNet,
                'gross' => $goldGross,
            ],
            'silver' => [
                'fine' => $silverFine,
                'net' => $silverNet,
                'gross' => $silverGross,
            ],
        ];
    }

    /**
     * Grand total consolidated overview across all sections (includes signed udhari + bank + girvi).
     */
    public function grandTotal(
        ?int $shopId = null,
        ?array $inventory = null,
        ?array $shopMetal = null,
        ?array $udhari = null,
        ?array $girvi = null,
        ?array $amount = null
    ): array {
        $sid = $this->shopId($shopId);
        $inv = $inventory ?? $this->inventory($sid);
        $sm = $shopMetal ?? $this->shopMetal($sid, $inv);
        $udh = $udhari ?? $this->udhari($sid);
        $gir = $girvi ?? $this->girvi($sid);
        $amt = $amount ?? $this->amount($sid);

        $stonePcs = (int) $inv['stone']['items'];
        $artificialPcs = (int) $inv['artificial']['items'];

        $cash = round((float) $amt['shop_cash'], 2);
        $bank = round((float) ($amt['bank_total'] ?? ((float) $amt['total'] - $cash)), 2);
        $udhar = round((float) $udh['amount']['total'], 2);
        $girviPending = round((float) $gir['pending'], 2);

        return [
            'metals' => [
                'gold' => [
                    'fine' => round((float) $sm['gold']['fine'] + (float) $udh['gold']['total'], 3),
                    'net' => round((float) $sm['gold']['net'] + (float) $udh['gold']['total'], 3),
                    'gross' => round((float) $sm['gold']['gross'] + (float) $udh['gold']['total'], 3),
                ],
                'silver' => [
                    'fine' => round((float) $sm['silver']['fine'] + (float) $udh['silver']['total'], 3),
                    'net' => round((float) $sm['silver']['net'] + (float) $udh['silver']['total'], 3),
                    'gross' => round((float) $sm['silver']['gross'] + (float) $udh['silver']['total'], 3),
                ],
            ],
            'stone_pcs' => $stonePcs,
            'artificial_pcs' => $artificialPcs,
            'total_items' => $stonePcs + $artificialPcs,
            'cash' => $cash,
            'bank' => $bank,
            'udhar' => $udhar,
            'girvi' => $girviPending,
            'liquidity' => round($cash + $bank + $udhar + $girviPending, 2),
        ];
    }

    /**
     * Complete summary payload. Reads each DB table at most once.
     */
    public function summary(?int $shopId = null): array
    {
        $sid = $this->shopId($shopId);

        $inventory = $this->inventory($sid);
        $bullion = $this->bullion($sid);
        $kaccha = $this->kaccha($sid);
        $girvi = $this->girvi($sid);
        $udhari = $this->udhari($sid);
        $amount = $this->amount($sid);
        $shopMetal = $this->shopMetal($sid, $inventory, $bullion, $kaccha);
        $grandTotal = $this->grandTotal($sid, $inventory, $shopMetal, $udhari, $girvi, $amount);

        return [
            'inventory' => $inventory,
            'bullion' => $bullion,
            'kaccha' => $kaccha,
            'girvi' => $girvi,
            'udhari' => $udhari,
            'amount' => $amount,
            'shop_metal' => $shopMetal,
            'grand_total' => $grandTotal,
        ];
    }
}
