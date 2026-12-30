# Print connector setup

The hosted app queues print jobs; this connector (on the counter computer) claims and prints them.

1. Install Node 18+ on the counter machine.
2. In admin → Printers, register printers and set `print.connector_token` (CMS settings or `PRINT_CONNECTOR_TOKEN` env).
3. Run: `node connector.mjs --url https://your-domain --token <token> --kind kitchen`
   - `--kind kitchen` claims kitchen KOTs, `--kind receipt` claims receipts; omit for both.
   - `TM_MOCK=1` writes tickets to `./out/` instead of a device (testing).
4. Printer destination is the `destination` field on the printer: a device path (`/dev/usb/lp0`,
   `LPT1:`) or `host:9100` for LAN printers.
5. Jobs move queued → claimed → acknowledged. Failed jobs retry (max 3). If output is
   uncertain (e.g. cable pulled mid-print), the job is flagged `uncertain` — verify the
   ticket physically, then reprint with a reason from admin → Printers.
6. Browser print: open admin → Printers for a manual fallback ticket view.
