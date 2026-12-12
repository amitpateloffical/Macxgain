import { WebSocketServer } from 'ws';
import Redis from 'ioredis';

const WS_PORT = Number(process.env.WS_PORT || 6001);
const LARAVEL_URL = process.env.LARAVEL_URL || 'http://127.0.0.1:8000';
const REDIS_OPTS = {
  host: process.env.REDIS_HOST || '127.0.0.1',
  port: Number(process.env.REDIS_PORT || 6379),
  password: process.env.REDIS_PASSWORD && process.env.REDIS_PASSWORD !== 'null' ? process.env.REDIS_PASSWORD : undefined,
};

const CHANNEL_TICKS = 'upstox:ticks';
const LATEST_HASH = 'upstox:ticks:latest';
const BROADCAST_MS = 2000;
const MAX_SUBSCRIBE_SYMBOLS = 500;

const wss = new WebSocketServer({
  port: WS_PORT,
  perMessageDeflate: { threshold: 1024, zlibDeflateOptions: { level: 1 } },
});
const sub = new Redis(REDIS_OPTS);
const cmd = new Redis(REDIS_OPTS);

const ts = () => new Date().toISOString();
const logInfo = (...args) => console.log(`[${ts()}] [WS]`, ...args);
const logError = (...args) => console.error(`[${ts()}] [WS]`, ...args);

for (const client of [sub, cmd]) {
  client.on('error', (err) => logError('Redis error:', err.message));
  client.on('reconnecting', (delay) => logInfo(`Redis reconnecting in ${delay}ms...`));
  client.on('close', () => logError('Redis connection closed'));
}

// Laravel snapshot (DB-backed, refreshed by market:refresh) and live Upstox ticks.
let lastSnapshot = null;
const liveTicks = new Map(); // symbol -> latest tick from the Upstox feed worker
let broadcastPending = false;

async function fetchSnapshotFromLaravel() {
  try {
    const res = await fetch(`${LARAVEL_URL}/api/truedata/live-data`, {
      headers: { Accept: 'application/json' },
    });
    if (!res.ok) {
      logError(`Laravel snapshot HTTP ${res.status}`);
      return null;
    }
    const json = await res.json();
    if (json && json.success && json.data) {
      lastSnapshot = json;
      return json;
    }
  } catch (err) {
    logError('Failed to fetch initial snapshot:', err.message);
  }
  return null;
}

async function warmLiveTicks() {
  try {
    const all = await cmd.hgetall(LATEST_HASH);
    for (const [symbol, raw] of Object.entries(all)) {
      try {
        liveTicks.set(symbol, JSON.parse(raw));
      } catch {
        // skip malformed entry
      }
    }
    logInfo(`Warmed ${liveTicks.size} live ticks from Redis`);
  } catch (err) {
    logError('Could not warm live ticks:', err.message);
  }
}

// Laravel data as the base, live Upstox ticks overlaid per symbol.
function mergedData() {
  const base = lastSnapshot?.data && typeof lastSnapshot.data === 'object' ? lastSnapshot.data : {};
  const out = { ...base };
  for (const [symbol, tick] of liveTicks) {
    out[symbol] = { ...(base[symbol] || {}), ...tick };
  }
  return out;
}

function marketPayload(data, type = 'market_update') {
  return {
    type,
    success: true,
    data,
    data_count: Object.keys(data).length,
    last_update: new Date().toISOString(),
    market_status: lastSnapshot?.market_status,
    source: liveTicks.size ? 'live_feed' : 'database',
  };
}

function scheduleBroadcast() {
  broadcastPending = true;
}

function broadcastMarket() {
  broadcastPending = false;
  if (wss.clients.size === 0) return;

  const data = mergedData();
  let fullMsg = null;

  for (const client of wss.clients) {
    if (client.readyState !== 1) continue;

    if (client.subscribedSymbols) {
      const filtered = {};
      for (const symbol of client.subscribedSymbols) {
        if (data[symbol]) filtered[symbol] = data[symbol];
      }
      client.send(JSON.stringify(marketPayload(filtered)));
    } else {
      fullMsg ??= JSON.stringify(marketPayload(data));
      client.send(fullMsg);
    }
  }
}

// Upstox feed worker -> live ticks (batch every 1s from the worker)
sub.subscribe(CHANNEL_TICKS, (err) => {
  if (err) logError('Redis subscribe error:', err.message);
  else logInfo(`Subscribed to Redis channel ${CHANNEL_TICKS}`);
});

// Laravel refresh -> DB snapshot
sub.psubscribe('*market_data:updates', (err) => {
  if (err) logError('Redis subscribe error:', err.message);
  else logInfo('Subscribed to Redis channel *market_data:updates');
});

sub.on('message', (channel, message) => {
  if (channel !== CHANNEL_TICKS) return;
  try {
    const { ticks } = JSON.parse(message);
    for (const [symbol, tick] of Object.entries(ticks || {})) {
      liveTicks.set(symbol, tick);
    }
    scheduleBroadcast();
  } catch (err) {
    logError('Bad tick batch:', err.message);
  }
});

sub.on('pmessage', (_pattern, _channel, message) => {
  try {
    const parsed = JSON.parse(message);
    lastSnapshot = {
      ...(lastSnapshot || {}),
      ...parsed,
    };
    scheduleBroadcast();
  } catch (err) {
    logError('Bad Redis payload:', err.message);
  }
});

// Throttled fan-out: at most one update per BROADCAST_MS, and only when something changed
setInterval(() => {
  if (broadcastPending) broadcastMarket();
}, BROADCAST_MS);

wss.on('connection', async (ws) => {
  logInfo(`Client connected (total: ${wss.clients.size})`);

  if (!lastSnapshot && liveTicks.size === 0) {
    await fetchSnapshotFromLaravel();
  }
  if (ws.readyState === 1 && (lastSnapshot || liveTicks.size)) {
    ws.send(JSON.stringify(marketPayload(mergedData(), 'market_snapshot')));
  }

  ws.on('message', async (raw) => {
    try {
      const msg = JSON.parse(raw.toString());
      if (msg.type === 'ping') {
        ws.send(JSON.stringify({ type: 'pong', ts: Date.now() }));
      } else if (msg.type === 'refresh') {
        await fetchSnapshotFromLaravel();
        if (ws.readyState === 1) {
          ws.send(JSON.stringify(marketPayload(mergedData(), 'market_snapshot')));
        }
      } else if (msg.type === 'subscribe' && Array.isArray(msg.symbols)) {
        // Optional: receive only these symbols. Clients that never subscribe get the full market.
        ws.subscribedSymbols = msg.symbols
          .map((s) => String(s).trim())
          .filter(Boolean)
          .slice(0, MAX_SUBSCRIBE_SYMBOLS);
        const data = mergedData();
        const filtered = {};
        for (const symbol of ws.subscribedSymbols) {
          if (data[symbol]) filtered[symbol] = data[symbol];
        }
        ws.send(JSON.stringify(marketPayload(filtered, 'market_snapshot')));
      } else if (msg.type === 'unsubscribe') {
        ws.subscribedSymbols = null;
      }
    } catch {
      // ignore malformed frames
    }
  });

  ws.on('close', () => {
    logInfo(`Client disconnected (total: ${wss.clients.size})`);
  });
});

// Laravel snapshot refresh (DB side) while at least one client is connected
setInterval(async () => {
  if (wss.clients.size === 0) return;
  const fresh = await fetchSnapshotFromLaravel();
  if (fresh) scheduleBroadcast();
}, 15000);

await warmLiveTicks();
logInfo(`Market WebSocket server listening on ws://127.0.0.1:${WS_PORT}`);
