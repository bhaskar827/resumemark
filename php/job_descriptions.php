<?php
require_once __DIR__ . '/config.php';
if (empty($_SESSION['user_id'])) { header('Location: ../index.html'); exit; }

$customJDs = [];
try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT id, title, description FROM custom_job_descriptions WHERE user_id = ? ORDER BY id DESC');
    $stmt->execute([$_SESSION['user_id']]);
    $customJDs = $stmt->fetchAll();
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Job Target Bags Matrix</title>
<style>
:root{--bg:#080b12;--side:#151a2c;--panel:#171d30;--line:#2c3550;--text:#f7f8ff;--muted:#8290b0;--violet:#6b5cff;--cyan:#25c8ed}
body{margin:0;font-family:Inter,sans-serif;background:#070a10;color:var(--text)}a{text-decoration:none;color:inherit}
.shell{display:grid;grid-template-columns:376px 1fr;min-height:100vh}
.sidebar{background:var(--side);border-right:1px solid var(--line);padding:30px}
.nav-item{padding:14px;display:block;color:var(--muted);border-radius:10px}
.nav-item.active{background:rgba(107,92,255,0.12);color:#fff}
.main{padding:60px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:24px}
.panel{background:var(--panel);border:1px solid var(--line);border-radius:24px;padding:30px}
textarea, input{width:100%;background:rgba(0,0,0,0.3);border:1px solid var(--line);color:#fff;padding:14px;border-radius:12px;outline:none;margin-bottom:15px}
.card{padding:20px;border:1px solid var(--line);border-radius:16px;margin-bottom:12px;cursor:pointer}
.btn{background:linear-gradient(100deg,var(--violet),var(--cyan));color:#fff;border:0;padding:14px 28px;border-radius:30px;font-weight:700;cursor:pointer}
</style>
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <h2>Workspace</h2>
    <a class="nav-item" href="../dashboard.php">Grid Dashboard</a>
    <a class="nav-item" href="resumes.php">Doc My Resumes</a>
    <a class="nav-item active" href="job_descriptions.php">Bag Job Descriptions</a>
    <a class="nav-item" href="analyses.php">Bar Analyses</a>
    <a class="nav-item" href="history.php">Clock History</a>
  </aside>
  <main class="main">
    <h1>Job Target Repository</h1>
    <div class="grid">
      <div class="panel">
        <h2>Active Target Cards</h2>
        <div id="targetStack">
          <?php foreach ($customJDs as $jd): ?>
            <div class="card" onclick="document.getElementById('inspectText').value=`<?= htmlspecialchars($jd['description']) ?>` shadow">
              <h3><?= htmlspecialchars($jd['title']) ?></h3>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="panel">
        <h2>Add Custom Target Bag</h2>
        <form id="addJdForm">
          <input type="text" id="addTitle" placeholder="Target Job Title" required>
          <textarea id="addDesc" placeholder="Paste structural role details and stack targets metrics here..." required></textarea>
          <button class="btn" type="submit">Commit Target to System Registry</button>
        </form>
      </div>
    </div>
  </main>
</div>
<script>
document.getElementById('addJdForm').addEventListener('submit', async e => {
  e.preventDefault();
  const title = document.getElementById('addTitle').value.trim();
  const description = document.getElementById('addDesc').value.trim();
  const res = await fetch('save_jd.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ title, description }) });
  const data = await res.json();
  if (data.success) { alert('Custom matrix entry saved.'); location.reload(); } else { alert(data.error); }
});
</script>
</body>
</html>