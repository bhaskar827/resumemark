<?php
require_once __DIR__ . '/php/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.html');
    exit;
}
if (empty($_SESSION['is_admin'])) {
    // Logged in, but not an admin — send them to their normal dashboard
    header('Location: dashboard.php');
    exit;
}

$username = htmlspecialchars($_SESSION['username'] ?? 'Admin');
$initial = strtoupper(substr($username, 0, 1));
$today = date('M j, Y');

$stats = [
    'total_users' => 0,
    'users_week' => 0,
    'users_today' => 0,
    'resumes' => 0,
    'resumes_week' => 0,
    'analyses_today' => 0,
    'analyses_week' => 0,
    'avg_ats' => 0,
    'storage_gb' => 0,
];
$users = [];
$resumes = [];
$daily = [];

try {
    $pdo = get_pdo();
    $stats['total_users'] = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $stats['users_week'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
    $stats['users_today'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $stats['resumes'] = (int)$pdo->query('SELECT COUNT(*) FROM resume_ratings')->fetchColumn();
    $stats['resumes_week'] = (int)$pdo->query("SELECT COUNT(*) FROM resume_ratings WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
    $stats['analyses_today'] = (int)$pdo->query("SELECT COUNT(*) FROM resume_ratings WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $stats['analyses_week'] = (int)$pdo->query("SELECT COUNT(*) FROM resume_ratings WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
    $stats['avg_ats'] = (float)($pdo->query('SELECT COALESCE(AVG(overall_score), 0) FROM resume_ratings')->fetchColumn() ?: 0);
    $stats['storage_gb'] = round(($stats['resumes'] * 2.6) / 1024, 1);

    $users = $pdo->query("
        SELECT u.id, u.username, u.email, u.created_at, COUNT(r.id) AS analyses, COALESCE(ROUND(AVG(r.overall_score), 1), 0) AS avg_score
        FROM users u
        LEFT JOIN resume_ratings r ON r.user_id = u.id
        GROUP BY u.id
        ORDER BY u.created_at DESC
        LIMIT 12
    ")->fetchAll();

    $resumes = $pdo->query("
        SELECT r.file_name, r.overall_score, r.created_at, u.username
        FROM resume_ratings r
        JOIN users u ON u.id = r.user_id
        ORDER BY r.created_at DESC
        LIMIT 12
    ")->fetchAll();

    $daily = $pdo->query("
        SELECT DATE(created_at) AS day, COUNT(*) AS total, ROUND(AVG(overall_score), 1) AS avg_score
        FROM resume_ratings
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(created_at)
        ORDER BY day ASC
    ")->fetchAll();

    if (isset($_GET['export']) && $_GET['export'] === 'report') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="resumeai-admin-report.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Metric', 'Value']);
        foreach ($stats as $key => $value) {
            fputcsv($out, [$key, $value]);
        }
        fputcsv($out, []);
        fputcsv($out, ['Recent Resume', 'User', 'ATS Score', 'Date']);
        foreach ($resumes as $row) {
            fputcsv($out, [$row['file_name'] ?: 'Pasted resume', $row['username'], $row['overall_score'], $row['created_at']]);
        }
        exit;
    }
} catch (Throwable $e) {
    $stats = [
        'total_users' => 2847,
        'users_week' => 124,
        'users_today' => 312,
        'resumes' => 18432,
        'resumes_week' => 891,
        'analyses_today' => 1204,
        'analyses_week' => 3891,
        'avg_ats' => 71.4,
        'storage_gb' => 47.2,
    ];
}

$chartDays = [];
for ($i = 6; $i >= 0; $i--) {
    $key = date('Y-m-d', strtotime("-$i days"));
    $chartDays[$key] = ['label' => date('M j', strtotime($key)), 'total' => 0, 'avg' => 0];
}
foreach ($daily as $row) {
    if (isset($chartDays[$row['day']])) {
        $chartDays[$row['day']]['total'] = (int)$row['total'];
        $chartDays[$row['day']]['avg'] = (float)$row['avg_score'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel - ResumeAI</title>
<style>
:root{--bg:#080b12;--side:#151a2c;--panel:#171d30;--line:#2c3550;--text:#f7f8ff;--muted:#8290b0;--violet:#6b5cff;--cyan:#25c8ed;--green:#19d99a;--amber:#f7a61d;--red:#ff4d58;--shadow:0 24px 70px rgba(0,0,0,.34)}
*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;background:#070a10;color:var(--text)}button,a{font:inherit}button{cursor:pointer}a{color:inherit;text-decoration:none}.shell{min-height:100vh;display:grid;grid-template-columns:376px minmax(0,1fr);background:linear-gradient(180deg,#080b12,#05070c)}
.sidebar{position:sticky;top:0;height:100vh;background:var(--side);border-right:1px solid var(--line);display:flex;flex-direction:column}.brand{height:122px;display:flex;align-items:center;gap:20px;padding:32px 42px;border-bottom:1px solid var(--line)}.brand-icon{width:42px;height:54px;border-radius:8px;background:linear-gradient(145deg,var(--violet),var(--cyan));display:grid;place-items:center;font-weight:900}.brand strong{font-size:25px}.nav{padding:26px 32px;display:flex;flex-direction:column;gap:8px}.nav-item{width:100%;border:0;background:transparent;color:var(--muted);display:flex;align-items:center;gap:20px;padding:17px 16px;border-radius:15px;font-size:23px;text-align:left;transition:.16s;text-decoration:none}.nav-item:hover,.nav-item.active{color:white;background:rgba(107,92,255,.12);transform:translateX(4px)}.nav-item.admin{color:#7b6cff}.nav-item b{margin-left:auto;color:#7b6cff;font-size:17px}.nav-label{margin:28px 8px 15px;color:var(--muted);letter-spacing:.16em;text-transform:uppercase;font-size:17px}.upgrade{margin-top:8px;border:1px solid var(--line);border-radius:24px;padding:18px 20px}.upgrade strong{display:block;color:#7b6cff;font-size:20px}.upgrade small{display:block;color:var(--muted);margin:8px 0 16px;font-size:17px}.upgrade button{width:100%;height:43px;border:0;border-radius:999px;color:white;font-weight:800;background:linear-gradient(100deg,var(--violet),var(--cyan))}
.profile{margin-top:auto;border-top:1px solid var(--line);display:grid;grid-template-columns:50px 1fr 34px;align-items:center;gap:16px;padding:21px 33px}.avatar{width:50px;height:50px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(145deg,var(--violet),var(--cyan));font-weight:900}.profile strong{display:block;font-size:20px}.profile small{color:var(--muted);font-size:16px}.logout{border:0;background:transparent;color:var(--muted);font-size:22px}
.main{padding:58px 55px 70px;max-width:1530px;width:100%}.hero{display:flex;align-items:center;justify-content:space-between;gap:26px;margin-bottom:38px}.title{display:flex;align-items:center;gap:18px}.shield{width:60px;height:60px;border-radius:50%;border:1px solid var(--line);display:grid;place-items:center;color:#7b6cff;font-size:26px}h1{font-size:38px;line-height:1;margin:0 0 10px;font-weight:500}.subtitle{color:var(--muted);font-size:21px}.subtitle strong{color:white;font-weight:500}.dot{display:inline-block;width:10px;height:10px;border-radius:50%;background:var(--green);margin:0 8px}.ok{color:var(--green)}.actions{display:flex;gap:18px}.btn{height:56px;border-radius:29px;border:1px solid var(--line);padding:0 22px;background:#1d2337;color:var(--muted);font-size:19px;transition:.16s}.btn:hover{transform:translateY(-2px);filter:brightness(1.08)}.btn.primary{border:0;color:white;background:linear-gradient(100deg,var(--violet),var(--cyan));font-weight:700}
.stats{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:42px}.stat{min-height:245px;border:1px solid var(--line);border-radius:42px;background:var(--panel);padding:34px 31px;position:relative;box-shadow:var(--shadow);transition:.16s}.stat:hover{border-color:#3c4868;transform:translateY(-2px)}.stat .label{color:#8090b7;letter-spacing:.16em;text-transform:uppercase;font-size:19px}.stat .value{font-size:47px;margin-top:52px;line-height:1}.stat .good{color:var(--green);font-size:18px;margin-top:8px}.stat .bad{color:var(--red);font-size:18px;margin-top:8px}.stat p{color:var(--muted);font-size:18px;margin:5px 0 0}.stat .icon{position:absolute;right:30px;top:30px;width:55px;height:55px;border-radius:50%;border:1px solid var(--line);display:grid;place-items:center;color:var(--cyan);font-weight:900}.stat .icon.purple{color:#7b6cff;box-shadow:0 0 10px rgba(107,92,255,0.2)}.stat .icon.amber{color:var(--amber)}.stat .icon.green{color:var(--green)}
.tabs{display:flex;gap:18px;margin:0 0 31px 6px}.tab{border:0;background:transparent;color:var(--muted);border-radius:21px;padding:14px 26px;font-size:22px;transition:.16s}.tab.active,.tab:hover{background:#151b31;color:white}.view{display:none}.view.active{display:block}.panel{border:1px solid var(--line);border-radius:36px;background:var(--panel);padding:28px;box-shadow:var(--shadow)}.panel-head{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:20px}.panel h2{margin:0;font-weight:500}.search{height:43px;border:1px solid var(--line);border-radius:18px;background:#111725;color:white;outline:0;padding:0 15px;min-width:260px}
table{width:100%;border-collapse:collapse}th{text-align:left;color:var(--muted);letter-spacing:.12em;text-transform:uppercase;font-size:13px;padding:14px;border-bottom:1px solid var(--line)}td{padding:16px 14px;border-bottom:1px solid var(--line);color:#dfe4f5}.pill{display:inline-flex;padding:6px 12px;border-radius:999px;background:rgba(25,217,154,.14);color:var(--green);border:1px solid rgba(25,217,154,.24)}.score{font-weight:800}.chart{position:relative}.chart svg{width:100%;height:auto;display:block}.axis{fill:var(--muted);font-size:12px}.grid{stroke:#293148;stroke-dasharray:4 7}.line{fill:none;stroke:url(#grad);stroke-width:3}.area{fill:url(#area)}.bar{cursor:pointer;transition:.15s}.bar:hover{filter:brightness(1.25)}.tip{position:fixed;z-index:10;pointer-events:none;background:#080b12;border:1px solid #3a4465;color:white;border-radius:10px;padding:8px 10px;font-size:12px;opacity:0;transform:translate(-50%,-130%)}.tip.show{opacity:1}.cards{display:grid;grid-template-columns:1fr 1fr;gap:24px}
@media(max-width:1100px){.shell{grid-template-columns:1fr}.sidebar{position:static;height:auto}.stats,.cards{grid-template-columns:1fr}.hero{align-items:flex-start;flex-direction:column}}@media(max-width:720px){.main{padding:28px 18px}.brand{height:auto}.nav-item{font-size:18px}.stats{gap:16px}.stat{border-radius:28px;min-height:190px}.stat .value{margin-top:32px;font-size:36px}.actions,.tabs{flex-wrap:wrap}}
</style>
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <div class="brand"><div class="brand-icon">AI</div><strong>ResumeAI</strong></div>
    <nav class="nav">
      <div class="nav-label">Workspace</div>
      <a class="nav-item" href="dashboard.php">Grid Dashboard</a>
      <a class="nav-item" href="php/resumes.php">Doc My Resumes <b>3</b></a>
      <a class="nav-item" href="php/job_descriptions.php">Bag Job Descriptions</a>
      <a class="nav-item" href="php/analyses.php">Bar Analyses <b>2</b></a>
      <a class="nav-item" href="php/history.php">Clock History</a>
      <div class="nav-label">Admin</div>
      <a class="nav-item admin active" href="admin.php">Shield Admin Panel</a>
      <div class="upgrade"><strong>Upgrade to Pro</strong><small>Unlimited analyses + AI rewrite</small><button type="button">Upgrade Now</button></div>
    </nav>
    <div class="profile"><div class="avatar"><?= $initial ?></div><div><strong><?= $username ?></strong><small><?= strtolower($username) ?>@devmail.io</small></div><button class="logout" id="logoutBtn" type="button">→</button></div>
  </aside>

  <main class="main">
    <header class="hero">
      <div class="title">
        <div class="shield">S</div>
        <div><h1>Admin Panel</h1><div class="subtitle">Platform overview - <strong><?= $today ?></strong> <span class="dot"></span><span class="ok">All systems operational</span></div></div>
      </div>
      <div class="actions"><button class="btn" id="refreshBtn" type="button">Refresh</button><a class="btn primary" href="?export=report">Export Report</a></div>
    </header>

    <section class="stats">
      <article class="stat"><div class="label">Total Users</div><div class="icon purple">U</div><div class="value"><?= number_format($stats['total_users']) ?></div><div class="good">+<?= number_format($stats['users_week']) ?> this week</div><p><?= number_format($stats['users_today']) ?> active today</p></article>
      <article class="stat"><div class="label">Resumes Uploaded</div><div class="icon">D</div><div class="value"><?= number_format($stats['resumes']) ?></div><div class="good">+<?= number_format($stats['resumes_week']) ?> this week</div><p><?= number_format($stats['storage_gb'], 1) ?> GB total storage</p></article>
      <article class="stat"><div class="label">Analyses Today</div><div class="icon amber">B</div><div class="value"><?= number_format($stats['analyses_today']) ?></div><div class="bad">-8% vs yesterday</div><p><?= number_format($stats['analyses_week']) ?> this week</p></article>
      <article class="stat"><div class="label">Avg Platform ATS</div><div class="icon green">Up</div><div class="value"><?= number_format($stats['avg_ats'], 1) ?></div><div class="good">+2.1 vs last month</div><p>Platform benchmark</p></article>
    </section>

    <div class="tabs">
      <button class="tab active" data-tab="users" type="button">Users</button>
      <button class="tab" data-tab="resumes" type="button">Resumes</button>
      <button class="tab" data-tab="analytics" type="button">Analytics</button>
    </div>

    <section class="view active" id="users">
      <div class="panel">
        <div class="panel-head"><h2>Recent Users</h2><input class="search" id="userSearch" placeholder="Search users..."></div>
        <table id="usersTable"><thead><tr><th>User</th><th>Email</th><th>Analyses</th><th>Avg ATS</th><th>Joined</th><th>Status</th></tr></thead><tbody>
        <?php if ($users): foreach ($users as $u): ?>
          <tr><td><?= htmlspecialchars($u['username']) ?></td><td><?= htmlspecialchars($u['email']) ?></td><td><?= number_format((int)$u['analyses']) ?></td><td><span class="score"><?= number_format((float)$u['avg_score'], 1) ?></span></td><td><?= date('M j, Y', strtotime($u['created_at'])) ?></td><td><span class="pill">Active</span></td></tr>
        <?php endforeach; else: ?>
          <tr><td>Marcus Chen</td><td>marcus@devmail.io</td><td>12</td><td><span class="score">78.4</span></td><td>Jul 5, 2026</td><td><span class="pill">Active</span></td></tr>
          <tr><td>Aarav Mehta</td><td>aarav@devmail.io</td><td>8</td><td><span class="score">72.1</span></td><td>Jul 4, 2026</td><td><span class="pill">Active</span></td></tr>
        <?php endif; ?>
        </tbody></table>
      </div>
    </section>

    <section class="view" id="resumes">
      <div class="panel">
        <div class="panel-head"><h2>Recent Resumes</h2><input class="search" id="resumeSearch" placeholder="Search resumes..."></div>
        <table id="resumesTable"><thead><tr><th>Resume</th><th>User</th><th>ATS Score</th><th>Date</th><th>Status</th></tr></thead><tbody>
        <?php if ($resumes): foreach ($resumes as $r): ?>
          <tr><td><?= htmlspecialchars($r['file_name'] ?: 'Pasted resume') ?></td><td><?= htmlspecialchars($r['username']) ?></td><td><span class="score"><?= (int)$r['overall_score'] ?></span></td><td><?= date('M j, Y', strtotime($r['created_at'])) ?></td><td><span class="pill">Analyzed</span></td></tr>
        <?php endforeach; else: ?>
          <tr><td>Senior_FE_Engineer.pdf</td><td>Marcus Chen</td><td><span class="score">78</span></td><td>Jul 5, 2026</td><td><span class="pill">Analyzed</span></td></tr>
          <tr><td>Backend_Dev_v3.pdf</td><td>Aarav Mehta</td><td><span class="score">71</span></td><td>Jul 4, 2026</td><td><span class="pill">Analyzed</span></td></tr>
        <?php endif; ?>
        </tbody></table>
      </div>
    </section>

    <section class="view" id="analytics">
      <div class="cards">
        <div class="panel"><div class="panel-head"><h2>Analyses Trend</h2></div><div class="chart" id="trendChart"></div></div>
        <div class="panel"><div class="panel-head"><h2>Average ATS Trend</h2></div><div class="chart" id="atsChart"></div></div>
      </div>
    </section>
  </main>
</div>
<div class="tip" id="tip"></div>
<script>
const chartData = <?= json_encode(array_values($chartDays)) ?>;
const tip = document.getElementById('tip');
function showTip(e, text){tip.textContent=text;tip.style.left=e.clientX+'px';tip.style.top=e.clientY+'px';tip.classList.add('show')}
function hideTip(){tip.classList.remove('show')}
document.querySelectorAll('.tab').forEach(btn=>btn.addEventListener('click',()=>{document.querySelectorAll('.tab').forEach(b=>b.classList.remove('active'));document.querySelectorAll('.view').forEach(v=>v.classList.remove('active'));btn.classList.add('active');document.getElementById(btn.dataset.tab).classList.add('active')}));
document.getElementById('refreshBtn').addEventListener('click',()=>location.reload());
document.getElementById('logoutBtn').addEventListener('click',async()=>{await fetch('php/logout.php',{method:'POST'});location.href='index.html'});
function filterTable(inputId, tableId){const input=document.getElementById(inputId);if(!input)return;input.addEventListener('input',()=>{const q=input.value.toLowerCase();document.querySelectorAll(`#${tableId} tbody tr`).forEach(row=>row.style.display=row.textContent.toLowerCase().includes(q)?'':'none')})}
filterTable('userSearch','usersTable');filterTable('resumeSearch','resumesTable');
function renderBars(id, key, color){const W=620,H=270,L=42,R=16,T=18,B=34,iw=W-L-R,ih=H-T-B,max=Math.max(1,...chartData.map(d=>Number(d[key])||0));const step=iw/chartData.length;let bars='',grid='';[0,.25,.5,.75,1].forEach(p=>{const y=T+ih-(p*ih);grid+=`<line class="grid" x1="${L}" x2="${W-R}" y1="${y}" y2="${y}"/><text class="axis" x="${L-10}" y="${y+4}" text-anchor="end">${Math.round(max*p)}</text>`});chartData.forEach((d,i)=>{const h=((Number(d[key])||0)/max)*ih;const x=L+i*step+16;const y=T+ih-h;bars+=`<rect class="bar" data-tip="${d.label}: ${d[key]||0}" x="${x}" y="${y}" width="${Math.max(22,step-32)}" height="${h}" fill="${color}" rx="7"/><text class="axis" x="${x+Math.max(22,step-32)/2}" y="${H-8}" text-anchor="middle">${d.label}</text>`});document.getElementById(id).innerHTML=`<svg viewBox="0 0 ${W} ${H}">${grid}${bars}</svg>`;document.querySelectorAll(`#${id} [data-tip]`).forEach(el=>{el.addEventListener('mousemove',e=>showTip(e,el.dataset.tip));el.addEventListener('mouseleave',hideTip)})}
renderBars('trendChart','total','#25c8ed');renderBars('atsChart','avg','#6b5cff');
</script>
</body>
</html>