# API Documentation

## GET /api/get_motivation.php

Retrieves personalized motivational content.

### Query Parameters
- `ip_hash` (required): user identifier hash
- `mood` (optional): mood input

### Success Response
```json
{
  "success": true,
  "message": "Motivational content retrieved successfully",
  "content": {
    "content_id": 1,
    "text": "...",
    "author": "..."
  },
  "streak": 4
}
```

## POST /api/user_tracking.php

Tracks views/reactions/preferences.

### Form Fields
- `ip_hash` (required)
- `content_id` (required)
- `action` (optional): `log_view`, `log_reaction`, `update_preferences`, `get_user_stats`
- `reaction` (required for `log_reaction`)
- `mood` (optional / required for preference update)

### Success Response
```json
{
  "success": true,
  "message": "Reaction logged successfully"
}
```
