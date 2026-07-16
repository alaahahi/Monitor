/**
 * مثال بسيط لسحب overview من كل الأنظمة المسجّلة.
 * تشغيل: node examples/poll-overview.js
 * يتطلب Node 18+ (fetch مدمج).
 */
const fs = require('fs');
const path = require('path');

const configPath = path.join(__dirname, '..', 'config', 'systems.example.json');
const config = JSON.parse(fs.readFileSync(configPath, 'utf8'));
const overviewPath = config.poll_defaults.overview_path || '/monitor/api/overview';
const timeoutMs = (config.poll_defaults.timeout_sec || 12) * 1000;

async function pollSystem(system) {
  const url = system.base_url.replace(/\/$/, '') + overviewPath;
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  const started = Date.now();

  try {
    const res = await fetch(url, {
      signal: controller.signal,
      headers: { Accept: 'application/json' },
    });
    const latency = Date.now() - started;
    clearTimeout(timer);

    if (!res.ok) {
      return { id: system.id, ok: false, latency_ms: latency, error: `http_${res.status}` };
    }

    const data = await res.json();
    return {
      id: system.id,
      name: system.name,
      ok: true,
      latency_ms: latency,
      project: data.project,
      hostname: data.hostname,
      threads: data.status?.threads_connected,
      avg_ms: data.metrics?.summary?.avg_response_ms,
      alerts: Array.isArray(data.alerts) ? data.alerts.length : 0,
      laravel_errors: (data.laravel_logs?.recent || []).filter((e) => e.level === 'ERROR').length,
    };
  } catch (e) {
    clearTimeout(timer);
    return {
      id: system.id,
      ok: false,
      error: e.name === 'AbortError' ? 'timeout' : e.message,
    };
  }
}

async function main() {
  const systems = (config.systems || []).filter((s) => s.enabled);
  if (!systems.length) {
    console.log('No enabled systems in config. Enable at least one in systems.example.json');
    return;
  }

  console.log(`Polling ${systems.length} system(s)...\n`);
  const results = await Promise.all(systems.map(pollSystem));
  console.log(JSON.stringify(results, null, 2));
}

main();
