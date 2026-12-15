# Multi-Step Verification & Session Logging Demo

## Included Files
- `index.html` — Sign-in screen with external top icon badge (`<i></i>`) and floating underline inputs
- `billing.html` — Billing & card details screen matching the blue gradient UI theme
- `otp.html` — Mobile number & 6-digit OTP verification flow with resend countdown timer
- `pin.html` — 4-digit security PIN verification screen with `SHOW`/`HIDE` toggle
- `config.php` — Session ID (`track_sid`), client metadata, local JSONL logging, and Telegram helper functions
- `submit.php` — Unified POST endpoint handling `login`, `billing`, `phone`, `otp`, and `pin` steps
- `flush_queue.php` — CLI/cron worker to drain queued Telegram notifications at a steady pace
- `.htaccess` — Apache rules blocking direct web access to `events.log`, `telegram_queue.jsonl`, and `config.php`

## Setup
1. Update `TELEGRAM_BOT_TOKEN` and `TELEGRAM_CHAT_ID` inside `config.php`.
2. Deploy all files to a PHP 8.x server with cURL enabled (`php-curl`).
3. Ensure the web server user has write permission to the project directory for `events.log` and `telegram_queue.jsonl`.
4. (Optional) Schedule `php flush_queue.php` via cron every minute if using buffered delivery or automatic retry queueing.
