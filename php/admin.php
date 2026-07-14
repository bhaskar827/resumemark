<?php
require_once __DIR__ . '/php/config.php';
if (empty($_SESSION['user_id'])) { header('Location: index.html'); exit; }
if (empty($_SESSION['is_admin'])) { header('Location: dashboard.php'); exit; }

$username = htmlspecialchars($_SESSION['username'] ?? 'Admin');
$initial = strtoupper(substr($username, 0, 1));
$today = date('M j, Y');
$stats = ['total_users'=>0,'resumes'=>0,'analyses_today'=>0,'avg_ats'=>0];

try {
    $pdo = get_pdo();
    $stats['total_users'] = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $stats['resumes'] = (int)$pdo->query('SELECT COUNT(*) FROM resume_ratings')->fetchColumn();
    $stats['avg_ats'] = (float)$pdo->query('SELECT COALESCE(AVG(overall_score),0) FROM resume_ratings')->fetchColumn();
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Panel - ResumeAI</title>
<style>
:root{--bg:#080b12;--side:#151a2c;--panel:#171d30;--line:#2c3550;--text:#f7f8ff;--muted:#8290b0;--violet:#6b5cff;--cyan:#25c8ed;--green:#19d99a}
body{margin:0;font-family:Inter,sans-serif;background:#070a10;color:var(--text)}a{text-decoration:none;color:inherit}
.shell{display:grid;grid-template-columns:376px 1fr;min-height:100vh}
.sidebar{background:var(--side);border-right:1px solid var(--line);padding:30px;display:flex;flex-direction:column}
.nav{display:flex;flex-direction:column;gap:8px;margin-top:20px}
.nav-item{padding:14px 18px;border-radius:12px;color:var(--muted);display:block}
.nav-item:hover,.nav-item.active{background:rgba(107,92,255,0.12);color:#fff}
.main{padding:60px}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-top:30px}
.card{background:var(--panel);border:1px solid var(--line);border-radius:24px;padding:30px}
.num{font-size:48px;font-weight:700;margin-top:10px;color:var(--cyan)}
</style>
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <h2>ResumeAI Admin</h2>
    <nav class="nav">
      <a class="nav-item" href="dashboard.php">Grid Dashboard</a>
      <a class="nav-item" href="php/resumes.php">Doc My Resumes</a>
      <a class="nav-item" href="php/job_descriptions.php">Bag Job Descriptions</a>
      <a class="nav-item" href="php/analyses.php">Bar Analyses</a>
      <a class="nav-item" href="php/history.php">Clock History</a>
      <a class="nav-item active" href="admin.php">Shield Admin Panel</a>
    </nav>
  </aside>
  <main class="main">
    <h1>Platform Administrator Summary Deck</h1>
    <div class="grid">
      <div class="card"><div>Total User Registry Profiles</div><div class="num"><?= $stats['total_users'] ?></div></div>
      <div class="card"><div>Total Scanned Resumes</div><div class="num"><?= $stats['resumes'] ?></div></div>
      <div class="card"><div>Platform Match Mean Score</div><div class="num"><?= number_format($stats['avg_ats'], 1) ?>%</div></div>
    </div>
  </main>
</div>
</body>
</html>