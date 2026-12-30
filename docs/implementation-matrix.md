# Implementation matrix (PRD → code)

| PRD item | Implementation | Test |
|---|---|---|
| Public homepage + CMS | SiteController, site_pages/site_sections, admin/cms | flows test + HTTP 200s |
| Menu/catalogue CRUD, badges, sold-out, pause | admin/catalogue, Category.paused_at, Product.is_sold_out | manual + pricing revalidation |
| Integer paise pricing, offers, tax config, rounding, packaging | PricingService (single source) | mandatory scenario |
| QR tables, opaque revocable token, rotate, QR PNG download | DiningTable, TableManager | transfer/rotate flows |
| Visits, visit code / counter approval, multi-device carts | VisitService, visit_devices, carts | mandatory scenario |
| Orders: pending/accept/reject/states, idempotent request_key | OrderService + orders.version (optimistic lock) | double-accept & dup-key tests |
| Shared running bill | BillingService::syncBill | ₹278 assertion |
| Service requests dedupe | service_requests.dedupe_key | — |
| Transfer/merge, blocked during payment | VisitService::transfer/merge | blocked-during-payment test |
| KOT NEW/ADDITION/CANCEL/REPRINT, atomic job | TicketService::issue/enqueue | KOT count assertions |
| Print connector: claim/ack/retry/uncertain/reprint label | /api/print/*, printer-connector/ | claim/ack test |
| Cash/UPI/card/split settle, invoice no, receipt token, PDF, WhatsApp | BillingService::settle, receipt views | split + overpayment test |
| Razorpay signed checkout + webhook verify + dedupe + reconcile | PaymentService, payment_events | webhook test |
| Refunds | payments.refundable, refunds table, owner approval | — |
| Shifts, expected cash formula, discrepancy reason | ShiftService | worked-example test |
| Expenses, cash movements (unique per source) | ExpenseController, cash_movements | worked example |
| Reports + PDF/XLSX export, filters | ReportController | route check |
| Offline cash sales exactly-once | offline_sales + OfflineSyncService | sync-once test |
| Staff roles, approval workflow, audit trail | StaffOnly mw, approval_requests, audit_events | cashier 403 test |
| PWA, polling 4s, connectivity badge | manifest, sw.js, pos.js | — |
| Security: CSRF, throttling, hashed device tokens, private links, escaped output | middleware, hashes | — |
