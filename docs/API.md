# REST API v1 Reference

All API endpoints are **100% free** within fair-use rate limits.

---

## 1. Authentication

- **Public Endpoints:** `/api/v1/tools`, `/api/v1/tools/{slug}`, `/api/v1/tools/{slug}/execute`, `/api/v1/categories`, `/api/v1/usage` work without authentication (`api_rpm_guest`, default `30 req/min`).
- **Personal API Key Endpoints:** `/api/v1/user/history`, `/api/v1/user/favorites` require a free personal API key generated in `/dashboard/api-keys` (`api_rpm_user`, default `60 req/min`).
  - Pass via `Authorization: Bearer tf_live_...` or `X-API-Key: tf_live_...`.

---

## 2. Fair-Use Rate Limit Headers

Every response includes:
- `X-RateLimit-Limit`
- `X-RateLimit-Remaining`

When exceeded, HTTP `429` is returned with `Retry-After` and JSON:
```json
{
  "success": false,
  "error": "fair_use_rate_limit",
  "message": "API fair-use rate limit exceeded. All endpoints remain free — please retry after cooldown.",
  "limit": 30,
  "remaining": 0,
  "retry_after_seconds": 42
}
```

---

## 3. Endpoints

- `GET /api/v1/tools?category={slug}&q={term}` — Paginated list of published free tools
- `GET /api/v1/tools/{slug}` — Tool metadata, input schema, and methodology
- `POST /api/v1/tools/{slug}/execute` — Execute tool with JSON body matching `input_schema`
- `GET /api/v1/categories` — Active root categories and published tool counts
- `GET /api/v1/usage` — Fair-use quotas for resource-intensive tools
- `GET /api/v1/user/history` — Authenticated user's execution history
- `GET /api/v1/user/favorites` — Authenticated user's starred tools
