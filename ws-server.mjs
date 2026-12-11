import { WebSocketServer } from 'ws';
import Redis from 'ioredis';

const WS_PORT = Number(process.env.WS_PORT || 6001);
const LARAVEL_URL = process.env.LARAVEL_URL || 'http://127.0.0.1:8000';
const REDIS_HOST = process.env.REDIS_HOST || '127.0.0.1';
const REDIS_PORT = Number(process.env.REDIS_PORT || 6379);

const wss = new WebSocketServer({ port: WS_PORT });
const sub = new Redis({ host: REDIS_HOST, port: REDIS_PORT });

const ts = () => new Date().toISOString();
const logInfo = (...args) => console.log(`[${ts()}] [WS]`, ...args);
const logError = (...args) => console.error(`[${ts()}] [WS]`, ...args);

sub.on('error', (err) => logError('Redis error:', err.message));
sub.on('reconnecting', (delay) => logInfo(`Redis reconnecting in ${delay}ms...`));
sub.on('close', () => logError('Redis connection closed'));

let lastSnapshot = null;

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

function broadcast(payload) {
  const msg = typeof payload === 'string' ? payload : JSON.stringify(payload);
  for (const client of wss.clients) {
    if (client.readyState === 1) {
      client.send(msg);
    }
  }
}

// Subscribe to Redis pub/sub (pattern matches Laravel prefix + channel name)
sub.psubscribe('*market_data:updates', (err) => {
  if (err) {
    console.error('[WS] Redis subscribe error:', err.message);
  } else {
    console.log('[WS] Subscribed to Redis channel *market_data:updates');
  }
});

sub.on('pmessage', (_pattern, _channel, message) => {
  try {
    const parsed = JSON.parse(message);
    lastSnapshot = {
      ...(lastSnapshot || {}),
      ...parsed,
    };
    broadcast({ type: 'market_update', ...lastSnapshot });
  } catch (err) {
    console.error('[WS] Bad Redis payload:', err.message);
  }
});

wss.on('connection', async (ws) => {
  console.log(`[WS] Client connected (total: ${wss.clients.size})`);

  // Send cached snapshot immediately, or fetch from Laravel
  const snap = lastSnapshot || (await fetchSnapshotFromLaravel());
  if (snap && ws.readyState === 1) {
    ws.send(JSON.stringify({ type: 'market_snapshot', ...snap }));
  }

  ws.on('message', async (raw) => {
    try {
      const msg = JSON.parse(raw.toString());
      if (msg.type === 'ping') {
        ws.send(JSON.stringify({ type: 'pong', ts: Date.now() }));
      } else if (msg.type === 'refresh') {
        const fresh = await fetchSnapshotFromLaravel();
        if (fresh && ws.readyState === 1) {
          ws.send(JSON.stringify({ type: 'market_snapshot', ...fresh }));
        }
      }
    } catch {
      // ignore malformed frames
    }
  });

  ws.on('close', () => {
    console.log(`[WS] Client disconnected (total: ${wss.clients.size})`);
  });
});

// While at least 1 client is connected, check Laravel every 15s (which triggers background market:refresh if stale)
setInterval(async () => {
  if (wss.clients.size === 0) return;
  const fresh = await fetchSnapshotFromLaravel();
  if (fresh) {
    broadcast({ type: 'market_update', ...fresh });
  }
}, 15000);

console.log(`[WS] Market WebSocket server listening on ws://127.0.0.1:${WS_PORT}`);
