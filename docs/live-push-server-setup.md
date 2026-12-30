# Local Cricket Live Push Server Setup (Laravel Reverb)

This document explains how to run **Laravel Reverb** in production for Cricwire Local Cricket live score push updates.

## 1. Environment Variables (`.env`)

Set these keys in your production `.env` (do **not** commit secret values to Git):

```env
BROADCAST_CONNECTION=reverb
CACHE_STORE=database

REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

REVERB_APP_ID=your-app-id
REVERB_APP_KEY=your-app-key
REVERB_APP_SECRET=your-app-secret
REVERB_HOST=ws.cricwire.in
REVERB_PORT=443
REVERB_SCHEME=https

# Frontend (Vite) - public values ONLY (NEVER put REVERB_APP_SECRET here)
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

After updating `.env`, rebuild frontend assets and clear config cache:

```bash
php artisan config:clear
php artisan config:cache
npm run build
```

## 2. Supervisor Config (Keep Reverb Running)

Create `/etc/supervisor/conf.d/cricwire-reverb.conf`:

```ini
[program:cricwire-reverb]
process_name=%(program_name)s
command=php /var/www/cricwire/artisan reverb:start --host=127.0.0.1 --port=8080 --no-interaction
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
minfds=10000
redirect_stderr=true
stdout_logfile=/var/log/supervisor/cricwire-reverb.log
stopwaitsecs=30
```

Reload Supervisor:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status cricwire-reverb
```

## 3. Nginx WebSocket Proxy

Add this block inside your `server { ... }` block (for `ws.cricwire.in` or `/app` on `cricwire.in`):

```nginx
location /app {
    proxy_http_version 1.1;
    proxy_set_header Host $http_host;
    proxy_set_header Scheme $scheme;
    proxy_set_header SERVER_PORT $server_port;
    proxy_set_header REMOTE_ADDR $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";

    proxy_pass http://127.0.0.1:8080;
    proxy_read_timeout 60s;
    proxy_send_timeout 60s;
}
```

Test and reload Nginx:

```bash
sudo nginx -t
sudo systemctl reload nginx
```

## 4. Cloudflare Checklist

If your domain runs behind Cloudflare:

1. **Network -> WebSockets**: Make sure WebSockets toggle is **ON**.
2. **SSL/TLS mode**: Use **Full** or **Full (strict)** (never Flexible).
3. **DNS record**: `ws.cricwire.in` (or main domain) proxied (orange cloud) works on port `443` (`wss://`).
4. **Firewall / WAF**: Ensure `/app/*` WebSocket upgrade requests are not blocked by rate-limit or bot rules.
5. **Fallback safety**: If WebSocket cannot connect, the public match page automatically falls back to polling `GET /local-cricket/match/{id}/live-snapshot` every 30 seconds.
