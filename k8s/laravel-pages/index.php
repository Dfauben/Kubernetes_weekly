<?php
$host = getenv('DB_HOST') ?: 'mysql.laravel.svc.cluster.local';
$port = getenv('DB_PORT') ?: '3306';
$db   = getenv('DB_DATABASE') ?: 'laraveldb';
$user = getenv('DB_USERNAME') ?: 'laravel';
$pass = getenv('DB_PASSWORD') ?: 'laravelpass';

$stats = [
    'connected' => false,
    'error' => '',
    'tables' => [],
    'total_rows' => 0,
    'users' => [],
    'users_total' => 0,
];

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$db}";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_TIMEOUT => 2,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $stats['connected'] = true;

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
        $stats['tables'][] = ['name' => $t, 'rows' => $count];
        $stats['total_rows'] += $count;
    }

    $stats['users_total'] = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stmt = $pdo->query("SELECT id, name, email, created_at FROM users ORDER BY id DESC LIMIT 6");
    $stats['users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $stats['error'] = $e->getMessage();
}

$now = date('Y-m-d H:i:s');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Stemdo · Laravel Dashboard</title>
  <style>
    :root {
      --bg:#0b1020;
      --ink:#e5e7eb;
      --muted:#9ca3af;
      --brand:#0ea5e9;
      --accent:#f59e0b;
      --card:#0f172a;
      --stroke:#1f2937;
      --ok:#34d399;
      --fail:#f87171;
    }
    * { box-sizing: border-box; }
    body {
      margin:0; font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial;
      color: var(--ink);
      background: radial-gradient(1200px 800px at 10% 10%, #1f2937, var(--bg));
    }
    .wrap { max-width: 1100px; margin: 0 auto; padding: 24px; }
    header {
      display:flex; align-items:center; justify-content:space-between; gap:16px;
      padding: 18px 0 10px;
    }
    .brand { display:flex; align-items:center; gap:14px; }
    .brand img { height: 42px; filter: drop-shadow(0 6px 12px rgba(14,165,233,.35)); }
    .brand-title { line-height: 1.1; }
    .brand-title strong { font-size: 20px; display:block; }
    .brand-title span { color: var(--muted); font-size: 12px; }

    .hero {
      margin-top: 10px; padding: 24px; border-radius: 16px; border:1px solid var(--stroke);
      background: linear-gradient(120deg, rgba(14,165,233,.08), rgba(245,158,11,.08));
      display:grid; grid-template-columns: 1.2fr .8fr; gap:16px;
    }
    .hero h1 { margin:0 0 8px; font-size: 28px; }
    .hero p { margin:0; color: var(--muted); }
    .cta {
      background: #0b1428; border:1px solid #1f2937; border-radius: 14px; padding: 16px;
      display:flex; flex-direction:column; justify-content:center; gap:8px;
    }
    .cta .badge {
      align-self:flex-start; padding:6px 10px; border-radius:999px; font-size:12px;
      background: rgba(245,158,11,.15); color: var(--accent); border:1px solid rgba(245,158,11,.3);
    }
    .cta b { font-size: 16px; }
    .cta small { color: var(--muted); }

    .grid { display:grid; gap:16px; margin-top: 18px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
    .card { background: var(--card); border:1px solid var(--stroke); border-radius:12px; padding:16px; }
    .label { color: var(--muted); font-size:12px; text-transform:uppercase; letter-spacing:.08em; }
    .value { font-size:20px; margin-top:6px; }
    .ok { color: var(--ok); }
    .fail { color: var(--fail); }

    table { width:100%; border-collapse: collapse; margin-top: 10px; }
    th, td { text-align:left; padding:8px 10px; border-bottom:1px solid var(--stroke); }
    th { color: var(--muted); font-weight:600; font-size:12px; text-transform:uppercase; letter-spacing:.06em; }

    .footer { color: var(--muted); font-size:12px; padding: 16px 0 8px; }
    a { color: var(--brand); text-decoration: none; }

    @media (max-width: 900px) { .hero { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="wrap">
    <header>
      <div class="brand">
        <img src="/assets/stemdo-logo.png" alt="Stemdo" />
        <div class="brand-title">
          <strong>Stemdo · Huelva</strong>
          <span>Laboratorio de innovación & desarrollo</span>
        </div>
      </div>
      <div class="label">Laravel DB Dashboard</div>
    </header>

    <section class="hero">
      <div>
        <h1>Estado operativo del stack Laravel</h1>
        <p>Panel de monitoreo de datos y salud del sistema. Conexión directa a <b><?php echo htmlspecialchars($db); ?></b>.</p>
      </div>
      <div class="cta">
        <span class="badge">Bootcamp DTO</span>
        <b>Diseño, Tecnología & Operaciones</b>
        <small>Proyecto aplicado · Stemdo Huelva · Cohorte 2026</small>
      </div>
    </section>

    <section class="grid">
      <div class="card">
        <div class="label">DB Status</div>
        <div class="value <?php echo $stats['connected'] ? 'ok' : 'fail'; ?>">
          <?php echo $stats['connected'] ? 'Connected' : 'Error'; ?>
        </div>
      </div>
      <div class="card">
        <div class="label">Tablas</div>
        <div class="value"><?php echo count($stats['tables']); ?></div>
      </div>
      <div class="card">
        <div class="label">Total filas</div>
        <div class="value"><?php echo $stats['total_rows']; ?></div>
      </div>
      <div class="card">
        <div class="label">Usuarios</div>
        <div class="value"><?php echo $stats['users_total']; ?></div>
      </div>
    </section>

    <section class="grid">
      <div class="card" style="grid-column: 1 / -1;">
        <div class="label">Ultimos usuarios</div>
        <?php if ($stats['connected']): ?>
          <table>
            <thead>
              <tr><th>ID</th><th>Nombre</th><th>Email</th><th>Creado</th></tr>
            </thead>
            <tbody>
              <?php foreach ($stats['users'] as $u): ?>
                <tr>
                  <td><?php echo (int) $u['id']; ?></td>
                  <td><?php echo htmlspecialchars($u['name']); ?></td>
                  <td><?php echo htmlspecialchars($u['email']); ?></td>
                  <td><?php echo htmlspecialchars($u['created_at']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="value fail">Error: <?php echo htmlspecialchars($stats['error']); ?></div>
        <?php endif; ?>
      </div>
    </section>

    <section class="grid">
      <div class="card" style="grid-column: 1 / -1;">
        <div class="label">Detalle de tablas</div>
        <?php if ($stats['connected']): ?>
          <table>
            <thead>
              <tr><th>Tabla</th><th>Filas</th></tr>
            </thead>
            <tbody>
              <?php foreach ($stats['tables'] as $t): ?>
                <tr>
                  <td><?php echo htmlspecialchars($t['name']); ?></td>
                  <td><?php echo (int) $t['rows']; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="value fail">Error: <?php echo htmlspecialchars($stats['error']); ?></div>
        <?php endif; ?>
      </div>
    </section>

    <div class="footer">
      Host: <?php echo htmlspecialchars($host); ?> · Puerto: <?php echo htmlspecialchars($port); ?> · Hora: <?php echo $now; ?> ·
      <a href="/health.php">health</a>
    </div>
  </div>
</body>
</html>
