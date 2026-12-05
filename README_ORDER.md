# Custom Jewellery Order Module (`myapp10`)

Full-lifecycle custom jewellery order management module built on Laravel alongside the existing Bhav Booking module, sharing the `customers` table (`parties`) and `daily_rates` while keeping its own isolated routes, controllers, services, views, and tables.

---

## Order Flow
1. **Create / Edit (`status = 0`, stage `order`)**
   - Customer/Supplier selection (reuses `customers` table) + multi-item entry (`GOLD` / `SILVER`, weights, touch %, wastage, making `per_gram` / `per_piece` / `fixed`, labour), misc charges, cash/online advances (`ORDER_ADVANCE` in `order_payments`), and gold/silver metal advances.
   - Server recalculates all weights, making, totals, and `balance_due` via `OrderCalculator` and snapshots `making_weight_basis`, `fine_formula`, and `amount_round` onto `orders`, and `making_total` / `metal_value` onto `order_items`.
   - Idempotent via `orders.request_token`; order numbers generated sequentially (`ORD-000001`) with row locking.
2. **Assign & Issue to Karigar (`status = 1`, stage `karigar`)**
   - Assigns pending items to a `Karigar` via `OrderService::issueToKarigar()`, creating `order_karigar_assignments` (`status = 'issued'`), setting item `karigar_assignment_id` and `status = 'in_process'`, and locking order edit/delete.
   - Printable Karigar Issue Slip (`vendor.orders.assign.print`).
3. **Receive from Karigar (`status = 1` partial -> `status = 2` ready, stage `billing`)**
   - Receives per-item gross/less/net/wastage/fine/labour via `OrderService::receiveItems()`.
   - Recalculates item and order totals (`total_making`, `total_payable`, `balance_due`) inside the same DB transaction using the order's **saved calculation snapshot** and logs `old_values` & `new_values` (`RECEIVED`).
   - Closes an assignment (`status = 'received'`) once all its items are received, and moves the order to `status = 2` (`Ready`) once every item of the order is received.
4. **Bill & Deliver (`status = 3`, stage `delivered`)**
   - Only `status = 2` orders can be billed (one bill per order, `BILL-000001` sequence, idempotent via `request_token`).
   - Deducts `advance_adjusted` (`ORDER_ADVANCE` payments + `metal_adv_amount`), validates `discount <= total`, records `SALE_SETTLEMENT` `order_payments`, marks items `delivered`, and prints the sale bill (`vendor.orders.bill.print`).
   - Negative balance (refund) requires explicit `allow_refund` confirmation and displays `Refund ₹X` on the bill.

---

## Main Files
- **Routes**: [routes/orders.php](routes/orders.php) (included at the end of `routes/web.php`)
- **Controllers**:
  - `app/Http/Controllers/Vendor/Order/OrderController.php`
  - `app/Http/Controllers/Vendor/Order/OrderSettingController.php`
- **Services**:
  - `app/Services/OrderService.php`
  - `app/Services/OrderCalculator.php`
- **Requests**:
  - `app/Http/Requests/StoreOrderRequest.php`
  - `app/Http/Requests/UpdateOrderRequest.php`
- **Models**: `Order`, `OrderItem`, `OrderKarigarAssignment`, `OrderPayment`, `OrderBill`, `OrderLog`, `OrderSetting`, `Karigar`, `Bank`, `JewelleryType`, `JewelleryProduct`, `Customer` (extended with `orders()` relation + view accessors)
- **Configs**: `config/shop.php`, `config/order.php`, `config/order_settings.php`, `config/india_locations.php`
- **Views**: `resources/views/vendors/orders/**` and `resources/views/layouts/vendors/app.blade.php`

---

## Settings & Security (M-PIN)
- Schema & categories are defined in `config/order_settings.php` and persisted per shop in `order_settings.settings` (JSON).
- Non-sensitive settings are exposed to the UI via `window.JU_ORDER_SET` (`OrderSetting::forShop()`).
- **Delete M-PIN (`delete_mpin`)**:
  - Stored **only as a bcrypt hash** (`Hash::make`); never exposed by `forShop()`, `get()`, `toArray()`, or any HTTP response/log.
  - Default fallback M-PIN comes from `config('order.delete_pin')` when no custom M-PIN is set.
  - Changing the M-PIN requires the current M-PIN (when set), 4–6 digit confirmation match, logs `MPIN_CHANGED` (without the PIN), and rate-limits wrong attempts (5 tries / 10 minutes -> HTTP `429`).
  - Deleting an order (`vendor.orders.destroy` / `vendor.orders.bulk_delete`) enforces the same 5-attempt/10-minute `429` rate limit and only allows soft-deleting pending orders (`status = 0`) with no progressed items and no bills.

---

## Calculation Snapshot
- On `create()` / `update()`, `OrderService` persists `making_weight_basis` (`gross` | `net`), `fine_formula` (`tunch_wastage` | `tunch`), and `amount_round` (`0` | `1` | `10`) on `orders`, plus `making_total` and `metal_value` on `order_items`.
- Receipts (`doc.blade.php`), order detail modals (`detail_content.blade.php`), bulk print (`bulk_print.blade.php`), and Karigar receive recalculations (`OrderService::receiveItems`) read the saved item columns / order snapshot so later setting changes never alter existing orders.
- Legacy orders with `making_weight_basis = NULL` cleanly fall back to the current shop settings.

---

## Running Tests
Tests run exclusively against `myapp10_test` (configured in `phpunit.xml`):
```powershell
php artisan test --filter=Order
php artisan test
```
