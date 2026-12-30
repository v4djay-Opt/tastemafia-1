# Progress log

- Env: macOS, PHP 8.5 (kettle), no system MySQL → project-local MySQL 8.4.3 in ../.devdb (socket, port 3307), DBs `tastemafia` + `tastemafia_test`.
- Laravel 13 + Boost, dompdf, phpspreadsheet, razorpay-php, simple-qrcode, GSAP via npm/Vite.
- All migrations run green on MySQL. 13 feature tests pass on MySQL incl. mandatory two-device scenario.
- HTTP smoke: / /menu /order /about /offers /gallery /contact /privacy /admin/* all 200; /t/bad 404.
- Pending external: real Razorpay keys + webhook test, physical ESC/POS printer, real menu/photos/contact
  details, accountant-approved tax config, mobile Safari/Android device checks, restore drill, host deployment.
