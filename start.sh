#!/bin/bash

# Good Trade Project Startup Script
# Starts Laravel backend, Vite frontend, and Market WebSocket server (all in IST)

export TZ="Asia/Kolkata"

echo "🚀 Starting Good Trade Project (IST)..."
echo "=================================="

# Check if we're in the correct directory
if [ ! -f "artisan" ]; then
    echo "❌ Error: Please run this script from the Good Trade project root directory"
    exit 1
fi

# Ensure Redis is running
if command -v redis-cli >/dev/null 2>&1; then
    if ! redis-cli ping >/dev/null 2>&1; then
        echo "🔴 Redis not running — starting redis-server..."
        redis-server --daemonize yes
        sleep 1
    fi
fi

# Function to cleanup background processes on exit
cleanup() {
    echo ""
    echo "🛑 Stopping all servers..."
    kill $LARAVEL_PID $VITE_PID $WS_PID $FEED_PID 2>/dev/null
    exit 0
}

# Set up signal handlers
trap cleanup SIGINT SIGTERM

# Start Laravel backend server with multiple workers so concurrent API/asset requests never block on refresh
# Hide PHP 8.5 deprecation noise from vendor (Laravel/Ratchet) — not real failures
echo "📡 Starting Laravel backend server (127.0.0.1:8000, 8 workers)..."
PHP_CLI_SERVER_WORKERS=8 php -d display_errors=1 -d error_reporting='E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED' artisan serve --host=127.0.0.1 --port=8000 &
LARAVEL_PID=$!

sleep 2

# Start Vite frontend development server
echo "🎨 Starting Vite frontend server (localhost:5173)..."
npm run dev &
VITE_PID=$!

# Start Market WebSocket server (port 6001)
echo "⚡ Starting Market WebSocket server (127.0.0.1:6001)..."
node ws-server.mjs &
WS_PID=$!

# Start Upstox feed worker (writes Redis status used by /admin/upstox-feed)
echo "📡 Starting Upstox feed worker..."
node feed-worker.mjs &
FEED_PID=$!

sleep 2

echo ""
echo "✅ All servers are now running!"
echo "=================================="
echo "🌐 Laravel Backend:  http://127.0.0.1:8000"
echo "🎨 Vite Frontend:    http://localhost:5173"
echo "⚡ Market WebSocket: ws://127.0.0.1:6001"
echo "📡 Upstox Feed:      feed-worker.mjs (Redis status)"
echo "🕒 Timezone:         Asia/Kolkata (IST)"
echo "🏠 Home Page:        http://127.0.0.1:8000/"
echo "🔐 Login:            http://127.0.0.1:8000/login"
echo "📈 Stock Market:     http://127.0.0.1:8000/admin/stock-market"
echo "🛰️  Upstox Feed UI:   http://127.0.0.1:8000/admin/upstox-feed"
echo ""
echo "⏹️  Press Ctrl+C to stop all servers"
echo "=================================="

# Keep the script running and show server logs
wait
