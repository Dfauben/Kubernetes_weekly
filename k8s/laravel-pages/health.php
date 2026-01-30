<?php
function is_json_request(): bool {
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $format = $_GET['format'] ?? '';
    return stripos($accept, 'application/json') !== false || $format === 'json';
}

$startedAt = $_SERVER['REQUEST_TIME'] ?? time();
$now = time();
$uptime = $now - $startedAt;

$host = getenv('DB_HOST') ?: 'mysql.laravel.svc.cluster.local';
$port = getenv('DB_PORT') ?: '3306';
$db   = getenv('DB_DATABASE') ?: 'laraveldb';
$user = getenv('DB_USERNAME') ?: 'laravel';
$pass = getenv('DB_PASSWORD') ?: 'laravelpass';

$health = [
    'app' => [
        'status' => 'ok',
        'timestamp' => date('c', $now),
        'uptime_seconds' => $uptime,
        'php_version' => PHP_VERSION,
        'memory_usage_bytes' => memory_get_usage(true),
        'memory_peak_bytes' => memory_get_peak_usage(true),
    ],
    'db' => [
        'status' => 'fail',
        'host' => $host,
        'port' => $port,
        'database' => $db,
        'server_version' => null,
        'tables' => 0,
        'users' => 0,
        'error' => '',
        'latency_ms' => null,
    ],
    'runtime' => [
        'container' => gethostname() ?: 'unknown',
        'sapi' => php_sapi_name(),
    ],
];

try {
    $t0 = microtime(true);
    $dsn = "mysql:host={$host};port={$port};dbname={$db}";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_TIMEOUT => 2,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $health['db']['status'] = 'ok';
    $health['db']['latency_ms'] = (int) ((microtime(true) - $t0) * 1000);
    $health['db']['server_version'] = $pdo->query('SELECT VERSION()')->fetchColumn();
    $health['db']['tables'] = (int) $pdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn();
    $health['db']['users'] = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
} catch (Throwable $e) {
    $health['db']['error'] = $e->getMessage();
}

if (is_json_request()) {
    header('Content-Type: application/json');
    echo json_encode($health, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    exit;
}

$ok = $health['db']['status'] === 'ok';
$statusText = $ok ? 'OK' : 'DEGRADED';
$statusClass = $ok ? 'ok' : 'fail';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Stemdo · Health</title>
  <style>
    :root {
      --bg:#0b1020; --card:#0f172a; --accent:#0ea5e9; --text:#e5e7eb; --muted:#9ca3af;
      --ok:#34d399; --fail:#f87171; --gold:#f59e0b; --stroke:#1f2937;
    }
    * { box-sizing: border-box; }
    body { margin:0; font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial;
      background: radial-gradient(1000px 600px at 10% 10%, #1f2937, var(--bg)); color: var(--text); }
    .wrap { max-width: 1000px; margin: 0 auto; padding: 24px; }
    header { display:flex; align-items:center; justify-content:space-between; gap:16px; }
    .brand { display:flex; align-items:center; gap:12px; }
    .brand img { height: 38px; filter: drop-shadow(0 6px 12px rgba(14,165,233,.35)); }
    .title strong { display:block; font-size:18px; }
    .title span { color: var(--muted); font-size:12px; }
    .pill { display:inline-block; padding:6px 12px; border-radius:999px; font-size:12px; }
    .pill.ok { background: rgba(52,211,153,.15); color: var(--ok); border:1px solid rgba(52,211,153,.3); }
    .pill.fail { background: rgba(248,113,113,.12); color: var(--fail); border:1px solid rgba(248,113,113,.3); }
    .grid { display:grid; gap:16px; margin-top: 16px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
    .card { background: var(--card); border:1px solid var(--stroke); border-radius:12px; padding:16px; }
    .label { color: var(--muted); font-size:12px; text-transform:uppercase; letter-spacing:.08em; }
    .value { font-size:18px; margin-top:6px; }
    .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
    .cta { background: #0b1428; border:1px solid var(--stroke); border-radius:12px; padding:14px; }
    .cta .badge { display:inline-block; padding:6px 10px; border-radius:999px; font-size:12px; background: rgba(245,158,11,.15); color: var(--gold); border:1px solid rgba(245,158,11,.3); }
    .footer { margin-top: 8px; color: var(--muted); font-size:12px; }
    a { color: var(--accent); text-decoration:none; }
  </style>
</head>
<body>
  <div class="wrap">
    <header>
      <div class="brand">
        <img src="/assets/stemdo-logo.png" alt="Stemdo" />
        <div class="title">
          <strong>Stemdo · Huelva</strong>
          <span>Health Check</span>
        </div>
      </div>
      <span class="pill <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
    </header>

    <div class="grid">
      <div class="card">
        <div class="label">DB Status</div>
        <div class="value <?php echo $ok ? 'ok' : 'fail'; ?>"><?php echo strtoupper($health['db']['status']); ?></div>
      </div>
      <div class="card">
        <div class="label">Latency</div>
        <div class="value"><?php echo $health['db']['latency_ms'] !== null ? $health['db']['latency_ms'] . ' ms' : 'N/A'; ?></div>
      </div>
      <div class="card">
        <div class="label">DB Version</div>
        <div class="value mono"><?php echo $health['db']['server_version'] ?? 'N/A'; ?></div>
      </div>
      <div class="card">
        <div class="label">Tables / Users</div>
        <div class="value"><?php echo $health['db']['tables']; ?> / <?php echo $health['db']['users']; ?></div>
      </div>
    </div>

    <div class="grid">
      <div class="card">
        <div class="label">Uptime</div>
        <div class="value"><?php echo $health['app']['uptime_seconds']; ?> s</div>
      </div>
      <div class="card">
        <div class="label">PHP</div>
        <div class="value mono"><?php echo $health['app']['php_version']; ?></div>
      </div>
      <div class="card">
        <div class="label">Memory</div>
        <div class="value"><?php echo $health['app']['memory_usage_bytes']; ?> B</div>
      </div>
      <div class="card">
        <div class="label">Container</div>
        <div class="value mono"><?php echo $health['runtime']['container']; ?></div>
      </div>
    </div>

    <div class="grid">
      <div class="card cta" style="grid-column: 1 / -1;">
        <span class="badge">Bootcamp DTO</span>
        <div class="value" style="margin-top:8px;">Diseño, Tecnología y Operaciones · Proyecto Stemdo Huelva</div>
      </div>
    </div>

    <?php if (!$ok && $health['db']['error']): ?>
    <div class="grid">
      <div class="card" style="grid-column: 1 / -1;">
        <div class="label">Error</div>
        <div class="value"><?php echo htmlspecialchars($health['db']['error']); ?></div>
      </div>
    </div>
    <?php endif; ?>

    <div class="footer">
      Host: <?php echo htmlspecialchars($host); ?> · Puerto: <?php echo htmlspecialchars($port); ?> · DB: <?php echo htmlspecialchars($db); ?> ·
      <a href="/health.php?format=json">JSON</a>
    </div>
  </div>
</body>
</html>
