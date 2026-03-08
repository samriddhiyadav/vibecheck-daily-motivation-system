# Manual Test Checklist

## Core Functional

1. Load `index.php` and confirm categories are visible.
2. Submit mood and verify motivational content returns.
3. Confirm streak increments for repeat daily usage.

## API

1. GET `api/get_motivation.php` with valid `ip_hash`.
2. POST `api/user_tracking.php` with `log_reaction` and verify success.
3. Test invalid payloads and verify safe error handling.

## AI

1. Configure `OPENAI_API_KEY` in `ai_service/.env`.
2. Trigger AI generation path and verify fallback behavior if API fails.
