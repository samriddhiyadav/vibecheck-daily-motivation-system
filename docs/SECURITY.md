# Security Checklist

## Current Risks

- IP-hash based identity is weak for production authentication.
- Potential leakage if `.env` files are committed.
- Limited request throttling/rate limiting.

## Required Actions

1. Keep secrets only in environment variables.
2. Add request validation for all user input fields.
3. Add rate limiting on API endpoints.
4. Use generic public-facing error messages.
5. Add CSRF protection for form POST actions if session auth is introduced.

## Production Hardening

- Enable HTTPS only.
- Restrict DB user permissions.
- Centralize logging and set alerting on API errors.
- Add dependency updates and secret scanning in CI.
