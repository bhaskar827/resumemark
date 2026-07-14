<?php
require_once __DIR__ . '/config.php';
if (empty($_SESSION['user_id'])) { header('Location: ../index.html'); exit; }
try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT COUNT(*) as total, AVG(overall_score) as average FROM resume_ratings WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $metrics = $stmt->fetch();
} catch (Throwable $e) { $metrics = ['total'=>0,'average'=>0]; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Performance Metrics</title>
<style>
:root{--bg:#080b12;--side:#151a2c;--panel:#171d30;--line:#2c3550;--text:#f7f8ff;--cyan:#25c8ed}
body{margin:0;font-family:Inter,sans-serif;background:#070a10;color:var(--text)}a{text-decoration:none;color:inherit}
.shell{display:grid;grid-template-columns:376px 1fr;min-height:100vh}
.sidebar{background:var(--side);border-right:1px solid var(--line);padding:30px}
.nav-item{padding:14px;display:block;color:#8290b0;border-radius:10px}
.nav-item.active{background:rgba(107,92,255,0.12);color:#fff}
.main{padding:60px}.panel{background:var(--panel);border:1px solid var(--line);border-radius:24px;padding:40px}
.num{font-size:64px;font-weight:700;color:var(--cyan)}
</style>
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <h2>Workspace</h2>
    <a class="nav-item" href="../dashboard.php">Grid Dashboard</a>
    <a class="nav-item" href="resumes.php">Doc My Resumes</a>
    <a class="nav-item" href="job_descriptions.php">Bag Job Descriptions</a>
    <a class="nav-item active" href="analyses.php">Bar Analyses</a>
    <a class="nav-item" href="history.php">Clock History</a>
  </aside>
  <main class="main">
    <div class="panel">
      <h2>Profile Optimization Multi-metrics Averages</h2>
      <p>Total Scanned Sequences Run</p><div class="num"><?= (int)$metrics['total'] ?></div>
      <p>Mean Workspace System Score</p><div class="num"><?= number_format((float)$metrics['average'], 1) ?>%</div>
    </div>
  </main>
</div>
</body>
</html>