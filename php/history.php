<?php
require_once __DIR__ . '/config.php';
if (empty($_SESSION['user_id'])) { header('Location: ../index.html'); exit; }
$history = [];
try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT file_name, overall_score, created_at FROM resume_ratings WHERE user_id = ? ORDER BY id DESC');
    $stmt->execute([$_SESSION['user_id']]);
    $history = $stmt->fetchAll();
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Clock Audit Log Tracker</title>
<style>
:root{--bg:#080b12;--side:#151a2c;--panel:#171d30;--line:#2c3550;--text:#f7f8ff;--muted:#8290b0;--cyan:#25c8ed}
body{margin:0;font-family:Inter,sans-serif;background:#070a10;color:var(--text)}a{text-decoration:none;color:inherit}
.shell{display:grid;grid-template-columns:376px 1fr;min-height:100vh}
.sidebar{background:var(--side);border-right:1px solid var(--line);padding:30px}
.nav-item{padding:14px;display:block;color:var(--muted);border-radius:10px}
.nav-item.active{background:rgba(107,92,255,0.12);color:#fff}
.main{padding:60px}.panel{background:var(--panel);border:1px solid var(--line);border-radius:24px;padding:30px}
.item{border-left:2px solid var(--cyan);padding-left:20px;margin-bottom:30px;position:relative}
</style>
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <h2>Workspace</h2>
    <a class="nav-item" href="../dashboard.php">Grid Dashboard</a>
    <a class="nav-item" href="resumes.php">Doc My Resumes</a>
    <a class="nav-item" href="job_descriptions.php">Bag Job Descriptions</a>
    <a class="nav-item" href="analyses.php">Bar Analyses</a>
    <a class="nav-item active" href="history.php">Clock History</a>
  </aside>
  <main class="main">
    <div class="panel">
      <h2>Chronological System Actions Audit History Log</h2>
      <div style="margin-top:20px">
        <?php foreach ($history as $h): ?>
          <div class="item">
            <div style="color:var(--muted); font-size:13px"><?= $h['created_at'] ?></div>
            <h3>Scoring Cycle Complete for: <?= htmlspecialchars($h['file_name'] ?: 'Raw user text string data stream') ?></h3>
            <p>Calculated Optimization Matrix Summary Matrix Value Result: <strong><?= (int)$h['overall_score'] ?>/100 points</strong></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </main>
</div>
</body>
</html>