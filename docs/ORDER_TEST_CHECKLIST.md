# Order Module — Manual Browser QA Checklist

Step-by-step browser verification checklist for the **Custom Jewellery Order Module** (`/vendors/orders`).

---

## 1. Order Board & Search / Filters
- **1.1 Load Board Columns**
  - **Steps**: Open `/vendors/orders`, `/vendors/orders/karigar-list`, and `/vendors/orders/billing`.
  - **Expected Result**: All 3 pipeline columns (**All orders**, **Karigar list**, **Billing list**) load via AJAX (`{status: "success", html, paging}`) with correct counts and column totals, newest first, with urgent & overdue badges highlighted.
- **1.2 Search & Date Filter**
  - **Steps**: Type an order number (`ORD-000001`), customer name, mobile, or karigar name into `#keyword`.
  - **Expected Result**: Matching cards update dynamically across columns; clearing search restores full lists.

---

## 2. Create & Edit Order
- **2.1 Create Order with Multi-Item & Advances**
  - **Steps**: Click **+ New order**, select/add a customer, add a Gold (22K) and a Silver item (test `per_gram`, `per_piece`, `fixed`), enter misc charges, cash advance, online advance with bank, and gold advance. Submit.
  - **Expected Result**: Order saves with server-computed `ORD-XXXXXX`, `total_making`, `total_payable`, `balance_due`, and calculation snapshot; appears in **All orders** column.
- **2.2 Double-Submit Protection**
  - **Steps**: Rapidly click Save twice on the same create form (`request_token`).
  - **Expected Result**: Only one order record is created; no duplicate `ORD-` numbers.
- **2.3 Edit Pending Order**
  - **Steps**: Open menu (`⋮`) on a pending order -> **Edit order**, modify item weight or advance, save.
  - **Expected Result**: Order items, `ORDER_ADVANCE` payments, and totals update cleanly; `UPDATED` log is recorded.

---

## 3. Order Detail & Receipt Print
- **3.1 View Order Detail**
  - **Steps**: Click **View detail** on any card.
  - **Expected Result**: Modal shows customer info, items, weights, making & metal values, cash/online payments (with bank name), metal advances, totals, balance due, stage, and activity logs.
- **3.2 Single & Legacy Receipt Print**
  - **Steps**: Click **Print receipt** (`/vendors/orders/{id}/print`) and also test `?old=1`.
  - **Expected Result**: Shop name/address/mobile from `config/shop.php`, order dates, item weights/making/metal values, advances, and balance render cleanly; `PRINTED` log is recorded.
- **3.3 Bulk Print**
  - **Steps**: Check 2+ orders in **All orders** and click **Bulk Print** (`max 50`).
  - **Expected Result**: Batch print sheet opens in a new tab showing all selected orders and batch totals; `PRINTED` logs created.

---

## 4. Delete & Bulk Delete (M-PIN)
- **4.1 Wrong M-PIN & Rate Limit**
  - **Steps**: Click **Delete** on a pending order, enter wrong M-PIN 5 times, then try a 6th time.
  - **Expected Result**: First 5 attempts show `422 Incorrect M-PIN` inline in the modal; 6th attempt returns `429 Too many attempts, try again later`.
- **4.2 Karigar-Locked Order Blocked**
  - **Steps**: Attempt to delete an `in_process`, `ready`, or billed order with the valid M-PIN.
  - **Expected Result**: Blocked with `422 This order is with the karigar and cannot be deleted`; order remains intact.
- **4.3 Valid Single & Bulk Delete**
  - **Steps**: Delete a pending order (and bulk-delete 2 pending orders) with valid M-PIN.
  - **Expected Result**: Orders are soft-deleted, disappear from the board, `DELETED` logs are recorded, and M-PIN never appears in responses or logs.

---

## 5. Karigar Assign, Issue & Receive
- **5.1 Add & Search Karigar**
  - **Steps**: Open **Assign** on a pending order -> click **Add Karigar**, enter Name + 10-digit Phone -> Save. Try adding the same phone again.
  - **Expected Result**: First save succeeds (`201`) and appears in search; duplicate phone is blocked (`422`).
- **5.2 Assign & Issue Metal / Cash**
  - **Steps**: Select the karigar, pick pending sample(s), enter fine/cash/online (with bank) issued, and submit.
  - **Expected Result**: Assignment created, items become `in_process`, order moves to **Karigar list** (`status = 1`), and **Print Receipt** opens the Karigar Assign Slip (`/vendors/orders/assign/{id}/print`). Old udhar updates dynamically. Edit/Delete are now blocked on the order.
- **5.3 Partial & Full Receive**
  - **Steps**: On a multi-item karigar card (`⋮` -> **Receive items**), receive 1 item with updated received weights & labour, confirm; then receive the remaining item(s).
  - **Expected Result**: After 1st receive, order stays in **Karigar list** (`status = 1`), item totals & order `total_payable`/`balance_due` recalculate using the order's saved snapshot. After final item receive, assignment closes (`received`) and order moves to **Billing list** (`status = 2`).

---

## 6. Bill & Deliver + Refund
- **6.1 Bill & Deliver (`status = 2`)**
  - **Steps**: On **Billing list**, click **Bill & deliver**, enter discount and cash/online payment (with bank), and submit.
  - **Expected Result**: Bill `BILL-XXXXXX` created, `SALE_SETTLEMENT` payments recorded, items become `delivered`, order moves to `status = 3`, and Sale Bill opens for printing. Re-billing the same order is blocked (`422`).
- **6.2 Negative Balance / Refund Validation**
  - **Steps**: Enter `cash_paid` exceeding remaining balance without ticking **Allow refund (negative balance)** -> submit. Then tick the checkbox and submit.
  - **Expected Result**: Rejected (`422`) when unticked; succeeds when ticked and Sale Bill clearly shows `Refund ₹X`.

---

## 7. Order Settings & M-PIN Management (`/vendors/orders/settings`)
- **7.1 Calculation Settings Snapshot**
  - **Steps**: Verify the note *"Changes apply to new orders only; saved orders keep their own calculation."* Change `Making weight basis` from `Gross` to `Net` and save. Create a new order and print both an old order and the new order.
  - **Expected Result**: Old order keeps its saved `gross` making & totals; new order uses `net`.
- **7.2 Delete M-PIN Change & Security**
  - **Steps**: In **Security**, verify only `"M-PIN is set"` or `"M-PIN not set (default in use)"` is shown. Try changing M-PIN with a wrong current M-PIN 5 times (6th returns `429`), then change with the valid current M-PIN + matching confirmation.
  - **Expected Result**: `MPIN_CHANGED` logged without PIN; `window.JU_ORDER_SET` never includes `delete_mpin` or its hash.
