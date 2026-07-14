<?php
require_once __DIR__ . '/php/config.php';
if (empty($_SESSION['user_id'])) {
    header('Location: index.html');
    exit;
}
$username = htmlspecialchars($_SESSION['username']);
$initial = strtoupper(substr($username, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - ResumeAI</title>
<style>
:root{
  --bg:#070a12;--side:#151a2c;--panel:#171d30;--panel2:#111625;--line:#2b334d;
  --text:#f6f8ff;--muted:#858ca8;--violet:#6b5cff;--cyan:#25c8ed;--green:#27d09b;
  --amber:#f7a61d;--red:#ef4d58;--shadow:0 22px 60px rgba(0,0,0,.32)
}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;background:var(--bg);color:var(--text)}
button,input,textarea{font:inherit}button{cursor:pointer}p,h1,h2{margin-top:0}.app-shell{min-height:100vh;display:grid;grid-template-columns:286px minmax(0,1fr);background:radial-gradient(circle at 70% -10%,rgba(37,200,237,.12),transparent 32%),linear-gradient(180deg,#080b13,#05070d)}
.sidebar{position:sticky;top:0;height:100vh;padding:28px 16px;background:var(--side);border-right:1px solid var(--line);display:flex;flex-direction:column}.brand{height:64px;display:flex;align-items:center;gap:14px;padding:0 16px 24px;border-bottom:1px solid var(--line);font-size:18px}.brand-icon{width:34px;height:42px;border-radius:7px;display:grid;place-items:center;background:linear-gradient(145deg,var(--violet),var(--cyan));font-size:13px;font-weight:800;box-shadow:0 12px 24px rgba(37,200,237,.2)}
.side-nav{padding-top:20px}.nav-label{color:var(--muted);text-transform:uppercase;letter-spacing:.16em;font-size:13px;margin:0 14px 12px}.nav-item{width:100%;border:0;background:transparent;color:#8177ff;display:flex;align-items:center;gap:14px;padding:13px 16px;border-radius:8px;margin-bottom:3px;text-align:left;font-size:16px}.nav-item:hover,.nav-item.active{background:rgba(107,92,255,.12);color:#9187ff}.nav-item span{width:24px;color:#9187ff;font-size:12px;font-weight:800}.nav-item b{margin-left:auto;color:#9187ff;font-size:13px}
.profile-card{margin-top:auto;display:grid;grid-template-columns:40px 1fr 30px;align-items:center;gap:12px}.avatar{width:40px;height:40px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(145deg,var(--violet),var(--cyan));font-weight:800}.profile-card strong{display:block;font-size:15px}.profile-card small{color:var(--muted)}#logoutBtn{border:0;color:var(--muted);background:transparent;font-weight:800}
.main{padding:36px;max-width:1180px;width:100%}.topbar{display:flex;align-items:center;justify-content:space-between;gap:24px;margin-bottom:30px}h1{margin-bottom:8px;font-size:30px;font-weight:600}h2{margin-bottom:6px;font-size:17px}p{color:var(--muted);line-height:1.5}.topbar p{margin:0}.live-dot{display:inline-block;width:7px;height:7px;margin:0 6px 1px 12px;border-radius:50%;background:var(--green)}
.top-actions{display:flex;align-items:center;gap:14px}.search-box{display:flex;align-items:center;gap:8px;background:#1e2336;border:1px solid var(--line);border-radius:18px;padding:0 16px;height:48px;min-width:240px}.search-box span{color:var(--muted);font-size:12px;font-weight:800}.search-box input{width:100%;min-width:0;border:0;outline:0;background:transparent;color:white}.icon-btn{width:48px;height:48px;border-radius:50%;border:1px solid var(--line);background:#1e2336;color:#9187ff;font-weight:800}.btn-new{border:0;color:white;font-weight:700;border-radius:16px;padding:12px 24px;background:linear-gradient(100deg,var(--violet),var(--cyan));box-shadow:0 14px 34px rgba(37,200,237,.2)}
.metrics-grid{display:grid;grid-template-columns:2fr .95fr .95fr;gap:18px;margin-bottom:18px}.card{background:linear-gradient(180deg,rgba(26,32,52,.96),rgba(21,26,44,.96));border:1px solid var(--line);border-radius:28px;box-shadow:var(--shadow);padding:24px}.card-eyebrow{color:var(--muted);text-transform:uppercase;letter-spacing:.14em;font-size:14px;margin-bottom:6px}.ats-card{min-height:320px}.ats-layout{display:grid;grid-template-columns:170px 1fr;gap:18px 26px;align-items:center}.gauge svg{width:170px}.score-main div{font-size:56px;line-height:.95}.score-main span{color:var(--amber)}.metric-bars{grid-column:2}.metric-row{margin:12px 0}.metric-top{display:flex;justify-content:space-between;color:var(--muted);font-size:14px;margin-bottom:6px}.track{height:5px;border-radius:99px;background:#252b42;overflow:hidden}.fill{height:100%;border-radius:inherit;background:linear-gradient(90deg,var(--violet),var(--cyan))}
.donut{--value:72;width:150px;height:150px;margin:22px auto;display:grid;place-items:center;border-radius:50%;background:conic-gradient(var(--violet) calc(var(--value)*1%),#252b42 0);position:relative}.donut:after{content:"";position:absolute;inset:34px;border-radius:50%;background:var(--panel)}.donut span{position:relative;z-index:1;font-size:32px;font-weight:800}.donut-card strong{color:var(--red)}.mini-icon{width:54px;height:54px;border-radius:50%;border:1px solid var(--line);display:grid;place-items:center;color:var(--cyan);font-size:12px;font-weight:800;margin-bottom:28px}.big-stat{font-size:36px;line-height:1.1}.run-card strong{color:var(--green)}.slim-card{display:flex;align-items:center;gap:20px}.slim-card .mini-icon{margin:0}.improvement-card{grid-column:span 2}
.work-grid,.analytics-grid,.results-wrap{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px}.card-head{display:flex;justify-content:space-between;gap:18px;align-items:flex-start;margin-bottom:18px}.card-head span,.card-head p{color:var(--muted);margin:0}textarea{width:100%;min-height:146px;resize:vertical;border:1px solid var(--line);border-radius:22px;padding:18px;outline:0;background:rgba(255,255,255,.03);color:var(--text);line-height:1.55}textarea:focus{border-color:var(--violet);box-shadow:0 0 0 3px rgba(107,92,255,.15)}
.drop-zone{min-height:168px;margin-top:18px;border:2px dashed #303850;border-radius:22px;display:grid;place-items:center;text-align:center;color:var(--muted);cursor:pointer}.drop-zone input{display:none}.drop-zone strong{display:block;color:var(--text);margin-bottom:8px}.file-status{margin-top:14px;color:var(--cyan);min-height:20px}.chips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px}.chips span{border:1px solid var(--line);border-radius:999px;color:var(--muted);padding:8px 14px;background:rgba(255,255,255,.03)}.run-row{display:flex;align-items:center;justify-content:space-between;gap:18px;border-top:1px solid var(--line);padding-top:18px;margin-top:18px}#runHint{color:var(--amber)}
.chart-card,.keyword-card{margin-bottom:18px}.legend{color:var(--muted);display:flex;align-items:center;gap:9px}.legend span,.legend i{display:inline-block;width:14px;height:3px;border-radius:99px;background:var(--violet)}.legend i{background:var(--cyan)}.chart-svg{width:100%;height:auto;display:block}.axis-text{fill:var(--muted);font-size:12px}.grid-line{stroke:#293148;stroke-dasharray:4 6}.line-ats{fill:none;stroke:url(#lineGrad);stroke-width:3}.line-target{fill:none;stroke:var(--cyan);stroke-width:2;stroke-dasharray:5 7;opacity:.75}.area-ats{fill:url(#areaGrad)}.radar-wrap{max-width:360px;margin:8px auto 0}.radar-grid{fill:none;stroke:#303850}.radar-shape{fill:rgba(107,92,255,.23);stroke:var(--violet);stroke-width:3}.bar-label{fill:var(--muted);font-size:12px}.keyword-bars rect{rx:5}
.notes-list{list-style:none;padding:0;margin:16px 0 0}.notes-list li{display:flex;gap:10px;padding:12px 0;border-top:1px solid var(--line);color:#cbd1e7}.dot{width:9px;height:9px;flex:none;margin-top:7px;border-radius:50%}.dot.red{background:var(--red)}.dot.amber{background:var(--amber)}.dot.teal{background:var(--green)}.annotated{max-height:330px;overflow:auto;padding:18px;border:1px solid var(--line);border-radius:18px;background:rgba(255,255,255,.03);white-space:pre-wrap;line-height:1.8;color:#cbd1e7}.annotated mark{background:rgba(239,77,88,.25);color:#ff9ca3;border-radius:4px;padding:0 3px}.loading-dots:after{content:"";animation:dots 1.1s steps(4) infinite}@keyframes dots{to{content:"..."}}
@media(max-width:1040px){.app-shell{grid-template-columns:1fr}.sidebar{position:static;height:auto}.metrics-grid,.work-grid,.analytics-grid,.results-wrap{grid-template-columns:1fr}.improvement-card{grid-column:span 1}}@media(max-width:720px){.main{padding:22px}.topbar,.top-actions{align-items:stretch;flex-direction:column}.search-box{min-width:0;width:100%}.ats-layout{grid-template-columns:1fr}.metric-bars{grid-column:auto}}
</style>
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand"><div class="brand-icon">AI</div><strong>ResumeAI</strong></div>
    <nav class="side-nav">
      <div class="nav-label">Workspace</div>
      <button class="nav-item active" type="button"><span>Grid</span> Dashboard</button>
      <button class="nav-item" type="button"><span>Doc</span> My Resumes <b id="navResumeCount">0</b></button>
      <button class="nav-item" type="button"><span>Bag</span> Job Descriptions</button>
    </nav>
    <div class="profile-card">
      <div class="avatar"><?= $initial ?></div>
      <div><strong><?= $username ?></strong><small><?= $username ?>@devmail.io</small></div>
      <button id="logoutBtn" type="button" title="Sign out">-></button>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div>
        <h1>Resume Dashboard</h1>
        <p>Ready for a new analysis <span class="live-dot"></span> AI Engine Live</p>
      </div>
      <div class="top-actions">
        <label class="search-box"><span>Search</span><input id="analysisSearch" type="search" placeholder="Search current analysis..."></label>
        <button class="icon-btn" type="button" title="Notifications">!</button>
        <button class="btn-new" type="button" id="newAnalysisBtn">+ New Analysis</button>
      </div>
    </header>

    <section class="metrics-grid">
      <article class="card ats-card">
        <div class="card-eyebrow">Latest ATS Score</div>
        <p id="latestRole">New resume analysis</p>
        <div class="ats-layout">
          <div class="gauge">
            <svg viewBox="0 0 160 90" aria-hidden="true">
              <path d="M30 75 A50 50 0 0 1 130 75" fill="none" stroke="#2b3148" stroke-width="14" stroke-linecap="round"/>
              <path id="scoreGauge" d="M30 75 A50 50 0 0 1 130 75" fill="none" stroke="#f7a61d" stroke-width="14" stroke-linecap="round" stroke-dasharray="157" stroke-dashoffset="157"/>
            </svg>
          </div>
          <div class="score-main"><div id="scoreNum">--</div><span id="verdictText">Awaiting analysis</span></div>
          <div class="metric-bars" id="breakdownList"></div>
        </div>
      </article>

      <article class="card donut-card">
        <div class="card-eyebrow">Skill Match</div>
        <div class="donut" style="--value:72"><span id="skillMatchValue">--%</span></div>
        <p><strong id="missingSkills">No resume analyzed</strong></p>
      </article>

      <article class="card run-card">
        <div class="mini-icon">Bar</div>
        <div class="card-eyebrow">Analysis Status</div>
        <div class="big-stat" id="analysesRun">Ready</div>
        <p><strong id="weekDelta">Start below</strong><br>Upload or paste a resume</p>
      </article>

      <article class="card slim-card">
        <div class="mini-icon">Doc</div>
        <div><div class="card-eyebrow">Resume Input</div><div class="big-stat" id="resumesUploaded">0</div><p id="resumeUploadSub">No file selected</p></div>
      </article>

      <article class="card slim-card improvement-card">
        <div class="mini-icon">Up</div>
        <div><div class="card-eyebrow">Projected Improvement</div><div class="big-stat" id="avgImprovement">+0pts</div><p>After AI suggestions</p></div>
      </article>
    </section>

    <section class="work-grid" id="newAnalysis">
      <article class="card upload-card">
        <div class="card-head"><h2>Upload Resume</h2><span>PDF, DOCX, image, or TXT</span></div>
        <textarea id="resumeText" placeholder="Paste your resume text here, or upload a file below..."></textarea>
        <label class="drop-zone">
          <input type="file" id="fileInput" accept=".pdf,.docx,.png,.jpg,.jpeg,.txt">
          <span><strong>Drop your resume here</strong>or click to browse files</span>
        </label>
        <div class="file-status" id="fileName"></div>
      </article>

      <article class="card jd-card">
        <div class="card-head"><h2>Job Description</h2></div>
        <div class="chips"><span>Frontend Engineer</span><span>Full Stack Developer</span><span>Software Engineer</span></div>
        <textarea id="jobDescription" placeholder="Paste the job description here... Include requirements, responsibilities, and preferred qualifications for accurate analysis."></textarea>
        <div class="run-row"><span id="runHint">Upload resume first</span><button class="btn-new" id="gradeBtn" type="button">+ Run Analysis</button></div>
      </article>
    </section>

    <section id="resultsWrap" class="results-wrap" style="display:none;">
      <article class="card notes-card"><h2>Editor's Notes</h2><ul class="notes-list" id="notesList"></ul></article>
      <article class="card annotated-card"><h2>Annotated Copy</h2><div class="annotated" id="annotatedText"></div></article>
    </section>

    <section class="card chart-card">
      <div class="card-head"><div><h2>ATS Score Trend</h2><p>Current target line and projected score path</p></div><div class="legend"><span></span> Score <i></i> Target</div></div>
      <div id="trendMount"></div>
    </section>

    <section class="analytics-grid">
      <article class="card"><h2>Score Breakdown</h2><p>Multi-dimensional analysis</p><div class="radar-wrap"><svg viewBox="0 0 280 220"><g transform="translate(140 112)" id="radarChart"></g></svg></div></article>
      <article class="card"><h2>Improvement Delta</h2><p>Before vs after AI suggestions</p><div id="deltaChart"></div></article>
    </section>

    <section class="card keyword-card">
      <div class="card-head"><div><h2>Keyword Density Comparison</h2><p>Resume vs job description mention frequency</p></div><div class="legend"><span></span> Resume <i></i> Job Description</div></div>
      <div id="keywordChart"></div>
    </section>
  </main>
</div>

<script>
const METRIC_LABELS={contact:'Contact',metrics:'Impact',actionVerbs:'Action verbs',length:'Readability',structure:'Structure',formatting:'Formatting',tone:'Tone'};
const demoTrend=[{label:'Start',score:52},{label:'Skills',score:60},{label:'Keywords',score:66},{label:'Format',score:72},{label:'Final',score:78}];
function scoreColor(score){if(score>=75)return'#27d09b';if(score>=50)return'#f7a61d';return'#ef4d58'}
function verdictCopy(score){if(score>=85)return['Excellent match','2 skills missing'];if(score>=70)return['Needs improvement','8 skills missing'];if(score>=50)return['Needs work','12 skills missing'];return['Rewrite recommended','18 skills missing']}
function setText(id,value){const el=document.getElementById(id);if(el)el.textContent=value}
document.getElementById('fileInput').addEventListener('change',async(e)=>{const file=e.target.files[0];if(!file)return;const nameLabel=document.getElementById('fileName');const textarea=document.getElementById('resumeText');const gradeBtn=document.getElementById('gradeBtn');nameLabel.textContent=`Reading ${file.name}...`;setText('runHint','Reading resume...');setText('resumeUploadSub',file.name);setText('resumesUploaded','1');gradeBtn.disabled=true;const formData=new FormData();formData.append('resume',file);try{const res=await fetch('php/extract_text.php',{method:'POST',body:formData});const data=await res.json();if(!data.success){nameLabel.textContent='';setText('runHint','Upload resume first');alert(data.error||'Could not read that file.');return}textarea.value=data.text;nameLabel.textContent=data.fileName;setText('runHint','Ready to run analysis')}catch(err){nameLabel.textContent='';setText('runHint','Could not read file');alert('Could not reach the server while uploading the file.')}finally{gradeBtn.disabled=false}});
document.getElementById('gradeBtn').addEventListener('click',async()=>{const text=document.getElementById('resumeText').value.trim();const btn=document.getElementById('gradeBtn');const fileName=document.getElementById('fileName').textContent||null;if(text.length<50){alert('Paste at least a few lines of resume text before grading.');return}btn.disabled=true;btn.innerHTML='Analyzing<span class="loading-dots"></span>';try{const res=await fetch('php/rate_resume.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({text,fileName})});const data=await res.json();if(!data.success){alert(data.error||'Could not grade this resume.');return}renderResults(data)}catch(err){alert('Could not reach the server. Is the PHP backend running?')}finally{btn.disabled=false;btn.textContent='+ Run Analysis'}});
function renderResults(data){document.getElementById('resultsWrap').style.display='grid';const score=Number(data.overall||0);const[verdict,missing]=verdictCopy(score);setText('scoreNum',score);setText('verdictText',verdict);setText('missingSkills',missing);setText('skillMatchValue',`${Math.max(0,Math.min(99,score-6))}%`);setText('analysesRun','Done');setText('weekDelta','Analysis complete');setText('avgImprovement',`+${Math.max(8,100-score)}pts`);document.querySelector('.donut').style.setProperty('--value',Math.max(0,Math.min(99,score-6)));document.getElementById('scoreGauge').style.stroke=scoreColor(score);document.getElementById('scoreGauge').style.strokeDashoffset=157-(score/100)*157;const list=document.getElementById('breakdownList');list.innerHTML='';Object.entries(data.breakdown||{}).slice(0,4).forEach(([key,val])=>{const row=document.createElement('div');row.className='metric-row';row.innerHTML=`<div class="metric-top"><span>${METRIC_LABELS[key]||key}</span><b>${val}</b></div><div class="track"><div class="fill" style="width:${val}%;background:${scoreColor(val)}"></div></div>`;list.appendChild(row)});const notesList=document.getElementById('notesList');notesList.innerHTML='';(data.notes||[]).forEach(n=>{const li=document.createElement('li');li.innerHTML=`<span class="dot ${n.sev||'amber'}"></span><span>${n.text}</span>`;notesList.appendChild(li)});document.getElementById('annotatedText').innerHTML=data.highlighted||'';renderRadar(data.breakdown||{});renderTrend([{label:'Before',score:Math.max(35,score-18)},{label:'Now',score},{label:'Target',score:Math.min(100,score+12)}]);document.getElementById('resultsWrap').scrollIntoView({behavior:'smooth',block:'nearest'})}
function buildLineChart(points,target){const W=980,H=260,L=48,R=20,T=24,B=36,iw=W-L-R,ih=H-T-B;const xy=points.map((p,i)=>({x:L+(i/Math.max(1,points.length-1))*iw,y:T+(1-p.score/100)*ih,...p}));const path=xy.map((p,i)=>`${i?'L':'M'} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`).join(' ');const area=`${path} L ${xy.at(-1).x} ${T+ih} L ${xy[0].x} ${T+ih} Z`;const targetY=T+(1-target/100)*ih;const yTicks=[40,55,70,85,100].map(v=>{const y=T+(1-v/100)*ih;return`<line class="grid-line" x1="${L}" x2="${W-R}" y1="${y}" y2="${y}"/><text class="axis-text" x="${L-12}" y="${y+4}" text-anchor="end">${v}</text>`}).join('');const xTicks=xy.map(p=>`<text class="axis-text" x="${p.x}" y="${H-8}" text-anchor="middle">${p.label}</text>`).join('');const dots=xy.map(p=>`<circle cx="${p.x}" cy="${p.y}" r="4" fill="#6b5cff"/>`).join('');return`<svg class="chart-svg" viewBox="0 0 ${W} ${H}"><defs><linearGradient id="lineGrad" x1="0" x2="1"><stop stop-color="#6b5cff"/><stop offset="1" stop-color="#25c8ed"/></linearGradient><linearGradient id="areaGrad" x1="0" y1="0" y2="1"><stop stop-color="#25c8ed" stop-opacity=".22"/><stop offset="1" stop-color="#25c8ed" stop-opacity="0"/></linearGradient></defs>${yTicks}${xTicks}<line class="line-target" x1="${L}" x2="${W-R}" y1="${targetY}" y2="${targetY}"/><path class="area-ats" d="${area}"></path><path class="line-ats" d="${path}"></path>${dots}</svg>`}
function renderTrend(points=demoTrend){document.getElementById('trendMount').innerHTML=buildLineChart(points,75)}
function renderRadar(breakdown={}){const values=Object.values(breakdown).length?Object.values(breakdown).slice(0,6):[78,70,84,91,76,68];const labels=['Skills','Keywords','Format','Grammar','Clarity','Impact'];const g=document.getElementById('radarChart');const pointsFor=scale=>values.map((v,i)=>{const angle=-Math.PI/2+i*(Math.PI*2/values.length);const radius=(v/100)*82*scale;return`${Math.cos(angle)*radius},${Math.sin(angle)*radius}`}).join(' ');const grid=[1,.75,.5,.25].map(s=>`<polygon class="radar-grid" points="${pointsFor(s)}"/>`).join('');const axes=labels.map((label,i)=>{const a=-Math.PI/2+i*(Math.PI*2/labels.length);return`<line x1="0" y1="0" x2="${Math.cos(a)*92}" y2="${Math.sin(a)*92}" stroke="#303850"/><text class="axis-text" x="${Math.cos(a)*112}" y="${Math.sin(a)*108}" text-anchor="middle">${label}</text>`}).join('');g.innerHTML=`${grid}${axes}<polygon class="radar-shape" points="${pointsFor(1)}"/>`}
function renderDeltaChart(){document.getElementById('deltaChart').innerHTML=buildLineChart([{label:'W1',score:61},{label:'W2',score:71},{label:'W3',score:74},{label:'W4',score:81},{label:'W5',score:78}],55)}
function renderKeywordChart(){const labels=['React','TypeScript','Node.js','GraphQL','AWS','Docker','CI/CD','PostgreSQL','REST API','Agile'];const resume=[8,5,4,0,1,3,2,4,6,2],jd=[12,7,5,6,8,4,5,3,5,4];const W=980,H=260,L=46,R=20,T=22,B=42,iw=W-L-R,ih=H-T-B,step=iw/labels.length;const bars=labels.map((label,i)=>{const x=L+i*step+18,rw=22,h1=resume[i]/12*ih,h2=jd[i]/12*ih,color=resume[i]<jd[i]-3?'#d9434a':'#6b5cff';return`<rect x="${x}" y="${T+ih-h1}" width="${rw}" height="${h1}" fill="${color}"/><rect x="${x+rw+12}" y="${T+ih-h2}" width="${rw}" height="${h2}" fill="#1d99b1"/><text class="bar-label" x="${x+27}" y="${H-12}" text-anchor="middle">${label}</text>`}).join('');const grid=[0,3,6,9,12].map(v=>{const y=T+ih-(v/12)*ih;return`<line class="grid-line" x1="${L}" x2="${W-R}" y1="${y}" y2="${y}"/><text class="axis-text" x="${L-12}" y="${y+4}" text-anchor="end">${v}</text>`}).join('');document.getElementById('keywordChart').innerHTML=`<svg class="chart-svg keyword-bars" viewBox="0 0 ${W} ${H}">${grid}${bars}</svg>`}
document.getElementById('newAnalysisBtn').addEventListener('click',()=>document.getElementById('newAnalysis').scrollIntoView({behavior:'smooth'}));
document.getElementById('logoutBtn').addEventListener('click',async()=>{await fetch('php/logout.php',{method:'POST'});window.location.href='index.html'});
renderTrend();renderRadar();renderDeltaChart();renderKeywordChart();
</script>
</body>
</html>
