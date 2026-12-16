# API metrics → Prometheus → Grafana

Local stack for **per-API latency**, **error rate**, and **slow/timeout** graphs.

## What is collected

Every `/api/*` request records (Redis):

| Metric | Meaning |
|--------|---------|
| `api_http_requests_total{method,route,status}` | Request count |
| `api_http_errors_total{method,route,class}` | 4xx / 5xx |
| `api_http_request_duration_seconds_*` | Latency histogram (p95/p99 in Grafana) |
| `api_http_slow_requests_total` | Slower than `METRICS_SLOW_SECONDS` (default 5s) or 408/504 |

Route IDs are normalized (`/api/users/12` → `/api/users/{id}`) so cardinality stays low.

## Endpoints

- `GET /metrics` — Prometheus text (scrape this)
- `GET /api/metrics` — same
- `GET /api/metrics/summary` — JSON table (quick check)
- `POST /api/metrics/reset` — clear counters (local / admin)

Auth: if `METRICS_TOKEN` is empty and `APP_ENV=local`, scrape is open. In production set a token.

## Local quick check (no Docker)

```bash
# generate some traffic
curl -s http://127.0.0.1:8000/api/branding -H 'Origin: http://127.0.0.1:8000' >/dev/null

# Prometheus text
curl -s http://127.0.0.1:8000/metrics | head

# JSON summary
curl -s http://127.0.0.1:8000/api/metrics/summary | jq .
```

## Grafana locally

```bash
# App must be listening on :8000
php artisan serve --host=0.0.0.0 --port=8000

docker compose -f docker-compose.metrics.yml up -d
```

- Grafana: http://localhost:3000 — user `admin` / pass `admin`
- Dashboard folder **Macxgain** → **Macxgain API — Latency / Errors / Timeouts**
- Prometheus: http://localhost:9090 → target `macxgain-api`

If scrape fails on Mac, ensure Redis is up (`CACHE_STORE=redis`) and app is on port 8000.

## .env

```env
METRICS_ENABLED=true
METRICS_TOKEN=
METRICS_SLOW_SECONDS=5
METRICS_REDIS_PREFIX=api_metrics
```
