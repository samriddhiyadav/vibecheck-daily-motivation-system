# Architecture Notes

## Components

- `index.php`: web UI and orchestration
- `api/get_motivation.php`: content retrieval + personalization
- `api/user_tracking.php`: event tracking and preferences
- `ai_service/ai_service.php`: AI message generation + quote service
- `config/database.php`: PDO connection factory

## Data Model

Core entities: `users`, `content`, `categories`, `user_logs`.

## Scaling Notes

- Add caching for popular quote queries.
- Move AI calls to async job queue for latency control.
- Add auth and tokenized user identity for production.
