# VibeCheck - AI-Powered Daily Motivation Platform

[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](./LICENSE)
[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4.svg)](#tech-stack)
[![Status](https://img.shields.io/badge/status-active-success.svg)](#)

VibeCheck is a lightweight web application that delivers personalized motivational content using user mood input, interaction history, and an AI-assisted quote generation service.

## Problem Statement

Most motivational apps provide generic quotes with little personalization, weak feedback loops, and no behavioral signal tracking. This project addresses that by combining mood-aware selection, engagement tracking, and AI-enhanced responses.

## Solution Overview

VibeCheck uses:
- a PHP frontend for daily motivation interaction
- API endpoints for content retrieval and user tracking
- MySQL persistence for users, content, categories, and logs
- an AI service module to generate additional context-aware motivational messages

## Architecture

```mermaid
graph LR
    U[User] --> UI[index.php]
    UI --> API1[/api/get_motivation.php/]
    UI --> API2[/api/user_tracking.php/]
    API1 --> DB[(MySQL)]
    API2 --> DB
    API1 --> AIS[ai_service.php]
    AIS --> LLM[OpenAI/Quote Logic]
```

### Request Flow

1. User submits mood/category.
2. `index.php` calls AI/content service endpoint.
3. Endpoint selects personalized or fallback quote from DB.
4. Interaction is logged and streak is updated.
5. Optional AI-generated motivation is returned for enrichment.

## Tech Stack

- **Backend**: PHP (PDO), REST-like endpoints
- **Frontend**: PHP-rendered HTML/CSS
- **Database**: MySQL
- **AI Integration**: OpenAI-backed quote generation service
- **Runtime**: XAMPP / Apache + PHP + MySQL

## Features

- Mood-aware motivation retrieval
- Category-based quote selection
- User streak tracking
- Reaction and engagement logging
- Basic personalization (favorite category + mood preference)
- AI-assisted motivational message generation

## Project Structure

```text
vibecheck/
  index.php
  api/
    get_motivation.php
    user_tracking.php
  ai_service/
    ai_service.php
    quotes.json
    .env.example
  config/
    database.php
  docs/
    schema.sql
    DEPLOYMENT.md
    API.md
    SECURITY.md
  diagrams/
    system-architecture.mmd
  tests/
    README.md
```

## Screenshots

Place screenshots here:
- `docs/screenshots/home.png`
- `docs/screenshots/motivation-result.png`
- `docs/screenshots/reaction-tracking.png`

## Demo

- **Live URL**: `https://<your-demo-url>`
- **Demo GIF**: `docs/screenshots/demo.gif`

## Installation

1. Clone repository.
2. Import DB schema from `docs/schema.sql`.
3. Configure DB credentials via environment variables (or local defaults).
4. Configure AI key in `ai_service/.env` from `.env.example`.
5. Serve with XAMPP and open `/vibecheck`.

## Usage Examples

### Get motivational content

`GET /api/get_motivation.php?ip_hash=<hash>&mood=stressed`

### Track user reaction

`POST /api/user_tracking.php`

Form fields:
- `ip_hash`
- `content_id`
- `action=log_reaction`
- `reaction=like|dislike`

## API Docs

Detailed endpoint documentation: [docs/API.md](./docs/API.md)

## Deployment Plan

Fastest backend deployment: **Render** or **Railway** (PHP + MySQL).

Step-by-step guide: [docs/DEPLOYMENT.md](./docs/DEPLOYMENT.md)

## Security Notes

See [docs/SECURITY.md](./docs/SECURITY.md) for:
- secret management
- input validation priorities
- production hardening checklist

## Future Improvements

- Move from IP hash identity to authenticated users.
- Add rate limiting and request throttling.
- Add automated API tests and coverage reporting.
- Add structured logs + monitoring dashboard.
- Add caching for high-traffic quote retrieval.

## Contributing

Please read [CONTRIBUTING.md](./CONTRIBUTING.md).

## License

MIT License - see [LICENSE](./LICENSE).
