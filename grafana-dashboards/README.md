# Grafana dashboards (import-ready)

Is folder se Grafana me **Import** karo — baad me bhi seedha use ho jayega.

## Import steps

1. Open https://good-trade.online/grafana/
2. Left menu → **Dashboards** → **New** → **Import**
3. **Upload dashboard JSON** → is folder se file choose karo
4. Datasource = **Prometheus**
5. Import

## Files

| File | Dashboard |
|------|-----------|
| `01-api-overview.json` | Traffic, error %, latency p50/p95/p99 |
| `02-api-errors-timeouts.json` | 4xx/5xx + slow/timeout APIs |
| `03-api-by-route.json` | Per-route table (requests, errors, avg latency) |

Prometheus scrape pehle se live hai: `https://good-trade.online/metrics`

| `04-system-overview.json` | CPU, memory, disk, network, load |
| `05-api-full-traffic.json` | **All APIs**: catalog + hits + latency + error % |
