"""
Market data sink: pushes live feed snapshots to Laravel.

Laravel stores them in MySQL (`market_data` = latest, `market_data_history` = every
change with date & time) and Redis (fast latest-snapshot cache).
Replaces the old local market_data.json file.

Env vars (optional):
  MARKET_INGEST_URL   default: http://127.0.0.1:8000/api/market-data/ingest
  MARKET_INGEST_TOKEN must match MARKET_INGEST_TOKEN in Laravel .env
"""
import json
import os
import sys
import urllib.error
import urllib.request

INGEST_URL = os.getenv("MARKET_INGEST_URL", "http://127.0.0.1:8000/api/market-data/ingest")


def _load_token():
    """Token from env var, else from the Laravel .env file next to this script."""
    token = os.getenv("MARKET_INGEST_TOKEN", "")
    if token:
        return token
    env_path = os.path.join(os.path.dirname(os.path.abspath(__file__)), ".env")
    try:
        with open(env_path, "r", encoding="utf-8") as f:
            for line in f:
                if line.startswith("MARKET_INGEST_TOKEN="):
                    return line.split("=", 1)[1].strip().strip('"').strip("'")
    except OSError:
        pass
    return ""


INGEST_TOKEN = _load_token()


def publish_market_data(data, is_live=True, market_status=None):
    """Send a {symbol: {...}} snapshot to Laravel. Returns number of symbols stored (0 on failure)."""
    if not data:
        return 0

    payload = {
        "data": data,
        "is_live": bool(is_live),
        "market_status": market_status or ("OPEN" if is_live else "CLOSED"),
    }
    body = json.dumps(payload, default=str).encode("utf-8")

    request = urllib.request.Request(
        INGEST_URL,
        data=body,
        method="POST",
        headers={
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-Ingest-Token": INGEST_TOKEN,
        },
    )

    try:
        with urllib.request.urlopen(request, timeout=10) as response:
            result = json.loads(response.read().decode("utf-8"))
            stored = int(result.get("stored", 0))
            print(f"Ingested {stored} symbols into database", file=sys.stderr)
            return stored
    except urllib.error.HTTPError as e:
        print(f"Market ingest rejected ({e.code}): {e.read().decode('utf-8', 'ignore')}", file=sys.stderr)
    except Exception as e:
        print(f"Market ingest failed: {e}", file=sys.stderr)
    return 0
