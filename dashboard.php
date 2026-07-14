<?php
require_once __DIR__ . '/php/config.php';
if (empty($_SESSION['user_id'])) { header('Location: index.html'); exit; }
$username = htmlspecialchars($_SESSION['username']);
$initial = strtoupper(substr($username, 0, 1));

$customJDs = [];
try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT id, title, description FROM custom_job_descriptions WHERE user_id = ? ORDER BY id DESC');
    $stmt->execute([$_SESSION['user_id']]);
    $customJDs = $stmt->fetchAll();
} catch (Throwable $e) {
    $customJDs = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - ResumeAI</title>
<style>
:root{--bg:#070a12;--side:#151a2c;--panel:#171d30;--line:#2b334d;--text:#f6f8ff;--muted:#858ca8;--violet:#6b5cff;--cyan:#25c8ed;--green:#27d09b;--amber:#f7a61d;--red:#ef4d58;--shadow:0 22px 60px rgba(0,0,0,.32)}
*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,-apple-system,sans-serif;background:var(--bg);color:var(--text)}button,input,textarea{font:inherit}button{cursor:pointer}p,h1,h2{margin-top:0}html{scroll-behavior:smooth}.app-shell{min-height:100vh;display:grid;grid-template-columns:286px minmax(0,1fr);background:radial-gradient(circle at 70% -10%,rgba(37,200,237,.13),transparent 32%),linear-gradient(180deg,#080b13,#05070d)}
.sidebar{position:sticky;top:0;height:100vh;padding:28px 16px;background:var(--side);border-right:1px solid var(--line);display:flex;flex-direction:column}.brand{height:64px;display:flex;align-items:center;gap:14px;padding:0 16px 24px;border-bottom:1px solid var(--line);font-size:18px}.brand-icon{width:34px;height:42px;border-radius:7px;display:grid;place-items:center;background:linear-gradient(145deg,var(--violet),var(--cyan));font-size:13px;font-weight:800;box-shadow:0 12px 24px rgba(37,200,237,.2)}
.side-nav{padding-top:20px}.nav-label{color:var(--muted);text-transform:uppercase;letter-spacing:.16em;font-size:13px;margin:0 14px 12px}.nav-item{width:100%;border:0;background:transparent;color:#8177ff;display:flex;align-items:center;gap:14px;padding:13px 16px;border-radius:8px;margin-bottom:3px;text-align:left;font-size:16px;transition:.18s;text-decoration:none}.nav-item:hover,.nav-item.active{background:rgba(107,92,255,.12);color:#9187ff}.nav-item span{width:24px;color:#9187ff;font-size:12px;font-weight:800}.nav-item b{margin-left:auto;color:#9187ff;font-size:13px}
.profile-card{margin-top:auto;display:grid;grid-template-columns:40px 1fr 30px;align-items:center;gap:12px}.avatar{width:40px;height:40px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(145deg,var(--violet),var(--cyan));font-weight:800}.profile-card strong{display:block;font-size:15px}.profile-card small{color:var(--muted)}#logoutBtn{border:0;color:var(--muted);background:transparent;font-weight:800}
.main{padding:36px;max-width:1180px;width:100%}.topbar{display:flex;align-items:center;justify-content:space-between;gap:24px;margin-bottom:30px}h1{margin-bottom:8px;font-size:30px;font-weight:600}h2{margin-bottom:6px;font-size:17px}p{color:var(--muted);line-height:1.5}.topbar p{margin:0}.live-dot{display:inline-block;width:7px;height:7px;margin:0 6px 1px 12px;border-radius:50%;background:var(--green)}.top-actions{display:flex;align-items:center;gap:14px}.search-box{display:flex;align-items:center;gap:8px;background:#1e2336;border:1px solid var(--line);border-radius:18px;padding:0 16px;height:48px;min-width:240px}.search-box span{color:var(--muted);font-size:12px;font-weight:800}.search-box input{width:100%;min-width:0;border:0;outline:0;background:transparent;color:white}.icon-btn{width:48px;height:48px;border-radius:50%;border:1px solid var(--line);background:#1e2336;color:#9187ff;font-weight:800}.btn-new{border:0;color:white;font-weight:700;border-radius:16px;padding:12px 24px;background:linear-gradient(100deg,var(--violet),var(--cyan));box-shadow:0 14px 34px rgba(37,200,237,.2);transition:.18s}.btn-new:hover,.icon-btn:hover{transform:translateY(-2px);filter:brightness(1.08)}.btn-new:disabled{opacity:.55;cursor:default;transform:none}
.metrics-grid{display:grid;grid-template-columns:2fr .95fr .95fr;gap:18px;margin-bottom:18px}.card{background:linear-gradient(180deg,rgba(26,32,52,.96),rgba(21,26,44,.96));border:1px solid var(--line);border-radius:28px;box-shadow:var(--shadow);padding:24px;transition:.18s}.card:hover{border-color:#3b4566;box-shadow:0 26px 70px rgba(0,0,0,.42)}.card-eyebrow{color:var(--muted);text-transform:uppercase;letter-spacing:.14em;font-size:14px;margin-bottom:6px}.ats-card{min-height:320px}.ats-layout{display:grid;grid-template-columns:170px 1fr;gap:18px 26px;align-items:center}.gauge svg{width:170px}.score-main div{font-size:56px;line-height:.95}.score-main span{color:var(--amber)}.metric-bars{grid-column:2}.metric-row{margin:12px 0}.metric-top{display:flex;justify-content:space-between;color:var(--muted);font-size:14px;margin-bottom:6px}.track{height:5px;border-radius:99px;background:#252b42;overflow:hidden}.fill{height:100%;border-radius:inherit;background:linear-gradient(90deg,var(--violet),var(--cyan));transition:width .7s ease}
.donut{--value:0;width:150px;height:150px;margin:22px auto;display:grid;place-items:center;border-radius:50%;background:conic-gradient(var(--violet) calc(var(--value)*1%),#252b42 0);position:relative;transition:.3s}.donut:after{content:"";position:absolute;inset:34px;border-radius:50%;background:var(--panel)}.donut span{position:relative;z-index:1;font-size:32px;font-weight:800}.donut-card strong{color:var(--red)}.mini-icon{width:54px;height:54px;border-radius:50%;border:1px solid var(--line);display:grid;place-items:center;color:var(--cyan);font-size:12px;font-weight:800;margin-bottom:28px}.big-stat{font-size:36px;line-height:1.1}.run-card strong{color:var(--green)}.slim-card{display:flex;align-items:center;gap:20px}.slim-card .mini-icon{margin:0}.improvement-card{grid-column:span 2}
.work-grid,.analytics-grid,.results-wrap{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px}.card-head{display:flex;justify-content:space-between;gap:18px;align-items:flex-start;margin-bottom:18px}.card-head span,.card-head p{color:var(--muted);margin:0}textarea{width:100%;min-height:146px;resize:vertical;border:1px solid var(--line);border-radius:22px;padding:18px;outline:0;background:rgba(255,255,255,.03);color:var(--text);line-height:1.55}textarea:focus{border-color:var(--violet);box-shadow:0 0 0 3px rgba(107,92,255,.15)}
.drop-zone{min-height:168px;margin-top:18px;border:2px dashed #303850;border-radius:22px;display:grid;place-items:center;text-align:center;color:var(--muted);cursor:pointer;transition:.18s}.drop-zone:hover,.drop-zone.dragover{border-color:var(--cyan);background:rgba(37,200,237,.06)}.drop-zone input{display:none}.drop-zone strong{display:block;color:var(--text);margin-bottom:8px}.file-status{margin-top:14px;color:var(--cyan);min-height:20px}.hidden-after-upload{display:none}.manual-resume-label{display:block;color:var(--muted);font-size:13px;margin-bottom:8px}
.chips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px}.chips button{border:1px solid var(--line);border-radius:999px;color:var(--muted);padding:8px 14px;background:rgba(255,255,255,.03);transition:.18s}.chips button:hover,.chips button.active{color:white;border-color:var(--cyan);background:rgba(37,200,237,.12)}.chips button.custom-chip{border-color:rgba(37,200,237,0.4);color:var(--cyan)}.run-row{display:flex;align-items:center;justify-content:space-between;gap:18px;border-top:1px solid var(--line);padding-top:18px;margin-top:18px}#runHint{color:var(--amber)}
.chart-card,.keyword-card{margin-bottom:18px}.legend{color:var(--muted);display:flex;align-items:center;gap:9px}.legend span,.legend i{display:inline-block;width:14px;height:3px;border-radius:999px;background:var(--violet)}.legend i{background:var(--cyan)}.chart-wrap{position:relative}.chart-svg{width:100%;height:auto;display:block}.axis-text{fill:var(--muted);font-size:12px}.grid-line{stroke:#293148;stroke-dasharray:4 6}.line-ats{fill:none;stroke:url(#lineGrad);stroke-width:3}.line-target{fill:none;stroke:var(--cyan);stroke-width:2;stroke-dasharray:5 7;opacity:.75}.area-ats{fill:url(#areaGrad)}.hover-point,.bar-hover{cursor:pointer;transition:.15s}.hover-point:hover{r:7}.bar-hover:hover{filter:brightness(1.25)}.tooltip{position:fixed;z-index:20;pointer-events:none;background:#080b13;color:white;border:1px solid #38415f;border-radius:10px;padding:8px 10px;font-size:12px;box-shadow:0 12px 30px rgba(0,0,0,.36);opacity:0;transform:translate(-50%,-130%);transition:opacity .12s}.tooltip.show{opacity:1}
</style>
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand"><div class="brand-icon">AI</div><strong>ResumeAI</strong></div>
    <nav class="side-nav">
      <div class="nav-label">Workspace</div>
      <a class="nav-item active" href="dashboard.php">Grid Dashboard</a>
      <a class="nav-item" href="php/resumes.php">Doc My Resumes</a>
      <a class="nav-item" href="php/job_descriptions.php">Bag Job Descriptions</a>
      <a class="nav-item" href="php/analyses.php">Bar Analyses</a>
      <a class="nav-item" href="php/history.php">Clock History</a>
      <?php if (!empty($_SESSION['is_admin'])): ?><div class="nav-label">Admin</div><a class="nav-item" href="admin.php">Shield Admin Panel</a><?php endif; ?>
    </nav>
    <div class="profile-card"><div class="avatar"><?= $initial ?></div><div><strong><?= $username ?></strong><small><?= $username ?>@devmail.io</small></div><button id="logoutBtn" type="button">→</button></div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div><h1>Resume Dashboard</h1><p>Ready for analysis <span class="live-dot"></span> AI Live</p></div>
    </header>

    <section class="work-grid" id="newAnalysis">
      <article class="card upload-card">
        <div class="card-head"><h2>Upload Resume</h2></div>
        <textarea id="resumeText" placeholder="Paste your resume text here..."></textarea>
        <label class="drop-zone"><input type="file" id="fileInput"><span><strong>Drop resume here</strong></span></label>
        <div class="file-status" id="fileName"></div>
      </article>

      <article class="card jd-card">
        <div class="card-head"><h2>Job Description</h2></div>
        <div class="chips" id="jdChips">
          <button type="button" data-type="default" data-role="frontend">Frontend Engineer</button>
          <button type="button" data-type="default" data-role="fullstack">Full Stack Developer</button>
          <button type="button" data-type="default" data-role="software">Software Engineer</button>
          <?php foreach ($customJDs as $jd): ?>
            <button type="button" class="custom-chip" data-type="custom" data-id="<?= (int)$jd['id'] ?>"><?= htmlspecialchars($jd['title']) ?></button>
          <?php endforeach; ?>
        </div>
        <textarea id="jobDescription" placeholder="Requirements details..."></textarea>
        <div class="run-row"><span id="runHint">Upload resume first</span><button class="btn-new" id="gradeBtn" type="button">+ Run Analysis</button></div>
      </article>
    </section>
  </main>
</div>

<script>
const templates={
  frontend:'Senior Frontend Engineer role requiring React, TypeScript, performance metrics.',
  fullstack:'Full Stack Developer role requiring React, Node.js, Databases and systems.',
  software:'Software Engineer role requiring data structures, algorithm optimization.'
};
const CUSTOM_TEMPLATES = {
  <?php foreach ($customJDs as $jd): ?> "<?= (int)$jd['id'] ?>": `<?= str_replace('`','\`', $jd['description']) ?>`, <?php endforeach; ?>
};

document.querySelectorAll('#jdChips button').forEach(btn=>{
  btn.addEventListener('click',()=>{
    document.querySelectorAll('#jdChips button').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('jobDescription').value = (btn.dataset.type === 'custom') ? CUSTOM_TEMPLATES[btn.dataset.id] : templates[btn.dataset.role];
  });
});
</script>
</body>
</html>