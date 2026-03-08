# Deployment Guide (VibeCheck)

VibeCheck is a PHP + MySQL project with optional AI integration.

## Recommended Quick Deploy: Railway

1. Push repository to GitHub.
2. Create a Railway project.
3. Provision a MySQL database.
4. Add app service from GitHub repo.
5. Set environment variables:
   - `DB_HOST`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`
   - `OPENAI_API_KEY`
6. Import `docs/schema.sql` into the Railway MySQL instance.
7. Deploy and test API endpoints.

## Alternative: Render

1. Create Web Service from repo.
2. Runtime: PHP.
3. Add managed MySQL (Render or external).
4. Configure same environment variables.
5. Import schema and validate endpoints.

## Post-Deployment Checklist

- Verify DB connection and category loading.
- Test `/api/get_motivation.php` and `/api/user_tracking.php`.
- Confirm no secrets are committed in repo.
- Add demo URL and screenshots in README.
