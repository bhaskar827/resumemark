<?php
require_once __DIR__ . '/config.php';
if (empty($_SESSION['user_id'])) { header('Location: ../index.html'); exit; }
$resumes = [];
try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT file_name, overall_score, created_at FROM resume_ratings WHERE user_id = ? ORDER BY id DESC');
    $stmt->execute([$_SESSION['user_id']]);
    $resumes = $stmt->fetchAll();
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Document Vault</title>
<style>
:root{--bg:#080b12;--side:#151a2c;--panel:#171d30;--line:#2c3550;--text:#f7f8ff;--muted:#8290b0;--cyan:#25c8ed}
body{margin:0;font-family:Inter,sans-serif;background:#070a10;color:var(--text)}a{text-decoration:none;color:inherit}
.shell{display:grid;grid-template-columns:376px 1fr;min-height:100vh}
.sidebar{background:var(--side);border-right:1px solid var(--line);padding:30px}
.nav-item{padding:14px;display:block;color:var(--muted);border-radius:10px}
.nav-item.active{background:rgba(107,92,255,0.12);color:#fff}
.main{padding:60px}.panel{background:var(--panel);border:1px solid var(--line);border-radius:24px;padding:30px}
table{width:100%;border-collapse:collapse}th,td{padding:15px;text-align:left;border-bottom:1px solid var(--line)}th{color:var(--muted)}
</style>
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <h2>Workspace</h2>
    <a class="nav-item" href="../dashboard.php">Grid Dashboard</a>
    <a class="nav-item active" href="resumes.php">Doc My Resumes</a>
    <a class="nav-item" href="job_descriptions.php">Bag Job Descriptions</a>
    <a class="nav-item" href="analyses.php">Bar Analyses</a>
    <a class="nav-item" href="history.php">Clock History</a>
  </aside>
  <main class="main">
    <div class="panel">
      <h2>All Resumes Documents Registry</h2>
      <table>
        <thead><tr><th>File Asset Identifier Name</th><th>Date Scanned</th><th>ATS Rating Score</th></tr></thead>
        <tbody>
          <?php foreach ($resumes as $r): ?>
            <tr><td><?= htmlspecialchars($r['file_name'] ?: 'Pasted Text Area String Input') ?></td><td><?= $r['created_at'] ?></td><td><strong><?= (int)$r['overall_score'] ?>%</strong></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
</body>
</html>