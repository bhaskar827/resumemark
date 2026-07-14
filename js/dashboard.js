const METRIC_LABELS = {
  contact:     'Contact info',
  metrics:     'Quantified impact',
  actionVerbs: 'Action verbs',
  length:      'Length',
  structure:   'Structure',
  formatting:  'Formatting',
  tone:        'Tone / clichés',
};

const RING_CIRCUMFERENCE = 2 * Math.PI * 52; // r=52

function scoreColor(score){
  if (score >= 75) return '#2E7D6B';
  if (score >= 50) return '#C7862F';
  return '#B8402F';
}
function scorePill(score){
  if (score >= 75) return 'good';
  if (score >= 50) return 'mid';
  return 'low';
}
function verdictCopy(score){
  if (score >= 85) return ['Ready to send', 'Strong resume — minor polish only.'];
  if (score >= 70) return ['Nearly there', 'A few fixable issues stand between this and a strong resume.'];
  if (score >= 50) return ['Needs work', 'Several issues are likely costing you interviews.'];
  return ['Rewrite recommended', 'This resume has significant gaps a recruiter will notice quickly.'];
}

// ---- file loading (server-side extraction for pdf/docx/txt) ----
document.getElementById('fileInput').addEventListener('change', async (e) => {
  const file = e.target.files[0];
  if (!file) return;

  const nameLabel = document.getElementById('fileName');
  const textarea = document.getElementById('resumeText');
  const gradeBtn = document.getElementById('gradeBtn');

  nameLabel.textContent = `Reading ${file.name}…`;
  gradeBtn.disabled = true;

  const formData = new FormData();
  formData.append('resume', file);

  try {
    const res = await fetch('php/extract_text.php', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();

    if (!data.success) {
      nameLabel.textContent = '';
      alert(data.error || 'Could not read that file.');
      return;
    }

    textarea.value = data.text;
    nameLabel.textContent = `✓ ${data.fileName}`;
  } catch (err) {
    nameLabel.textContent = '';
    alert('Could not reach the server while uploading the file.');
  } finally {
    gradeBtn.disabled = false;
  }
});

// ---- grading ----
document.getElementById('gradeBtn').addEventListener('click', async () => {
  const text = document.getElementById('resumeText').value.trim();
  const btn = document.getElementById('gradeBtn');
  const fileName = document.getElementById('fileName').textContent.replace(/^✓\s*/, '') || null;

  if (text.length < 50) {
    alert('Paste at least a few lines of resume text before grading.');
    return;
  }

  btn.disabled = true;
  btn.innerHTML = 'Grading<span class="loading-dots"></span>';

  try {
    const res = await fetch('php/rate_resume.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ text, fileName })
    });
    const data = await res.json();

    if (!data.success) {
      alert(data.error || 'Could not grade this resume.');
      return;
    }
    renderResults(data);
    loadHistory();
  } catch (err) {
    alert('Could not reach the server. Is the PHP backend running?');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Grade this resume';
  }
});

function renderResults(data){
  const wrap = document.getElementById('resultsWrap');
  wrap.style.display = 'block';
  wrap.classList.remove('show');
  void wrap.offsetWidth; // restart animation on repeated grading
  wrap.classList.add('show');

  // score ring
  const ring = document.getElementById('scoreRing');
  const offset = RING_CIRCUMFERENCE - (data.overall / 100) * RING_CIRCUMFERENCE;
  const color = scoreColor(data.overall);
  ring.style.stroke = color;
  ring.style.transition = 'stroke-dashoffset 0.8s ease';
  requestAnimationFrame(() => { ring.style.strokeDashoffset = offset; });

  document.getElementById('scoreNum').textContent = data.overall;
  document.getElementById('scoreNum').style.color = color;

  const [verdict, sub] = verdictCopy(data.overall);
  document.getElementById('verdictText').textContent = verdict;
  document.getElementById('verdictSub').textContent = sub;

  // breakdown bars
  const list = document.getElementById('breakdownList');
  list.innerHTML = '';
  Object.entries(data.breakdown).forEach(([key, val]) => {
    const row = document.createElement('div');
    row.className = 'metric-row';
    row.innerHTML = `
      <div class="metric-top"><span>${METRIC_LABELS[key] || key}</span><b>${val}</b></div>
      <div class="track"><div class="fill" style="width:${val}%; background:${scoreColor(val)}"></div></div>
    `;
    list.appendChild(row);
  });

  // notes
  const notesList = document.getElementById('notesList');
  notesList.innerHTML = '';
  data.notes.forEach(n => {
    const li = document.createElement('li');
    li.innerHTML = `<span class="dot ${n.sev}"></span><span>${n.text}</span>`;
    notesList.appendChild(li);
  });

  // annotated text
  document.getElementById('annotatedText').innerHTML = data.highlighted;

  document.getElementById('resultsWrap').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

// ---- history (trend chart + table) ----
async function loadHistory(){
  const body = document.getElementById('historyBody');
  try {
    const res = await fetch('php/get_history.php');
    const data = await res.json();
    if (!data.success || data.history.length === 0) {
      body.innerHTML = '<div class="empty-state">No reviews yet — grade a resume above to start your history.</div>';
      renderStats([]);
      return;
    }

    renderStats(data.history);

    const chronological = [...data.history].reverse(); // oldest -> newest, left to right
    const chartHtml = chronological.length >= 2 ? buildTrendChart(chronological) : '';

    const rows = data.history.map(h => `
      <tr>
        <td>${h.file_name || 'Pasted text'}</td>
        <td><span class="pill ${scorePill(h.overall_score)}">${h.overall_score} / 100</span></td>
        <td>${new Date(h.created_at.replace(' ', 'T')).toLocaleString()}</td>
      </tr>
    `).join('');

    body.innerHTML = `
      ${chartHtml}
      <div class="history-scroll">
        <table class="history">
          <thead><tr><th>Submission</th><th>Score</th><th>Date</th></tr></thead>
          <tbody>${rows}</tbody>
        </table>
      </div>
    `;

    if (chronological.length >= 2) wireTrendTooltip(chronological);
  } catch (err) {
    body.innerHTML = '<div class="empty-state">Could not load history.</div>';
  }
}

function renderStats(history){
  const totalEl = document.getElementById('statTotal');
  const avgEl = document.getElementById('statAvg');
  const bestEl = document.getElementById('statBest');
  const latestEl = document.getElementById('statLatest');
  const deltaEl = document.getElementById('statDelta');

  if (history.length === 0) {
    totalEl.textContent = '0';
    avgEl.textContent = '—';
    bestEl.textContent = '—';
    latestEl.textContent = '—';
    deltaEl.textContent = '';
    return;
  }

  const scores = history.map(h => h.overall_score); // newest first
  const avg = Math.round(scores.reduce((a, b) => a + b, 0) / scores.length);
  const best = Math.max(...scores);

  totalEl.textContent = history.length;
  avgEl.textContent = avg;
  avgEl.style.color = scoreColor(avg);
  bestEl.textContent = best;
  bestEl.style.color = scoreColor(best);
  latestEl.textContent = scores[0];
  latestEl.style.color = scoreColor(scores[0]);

  if (scores.length >= 2) {
    const diff = scores[0] - scores[1];
    if (diff > 0) {
      deltaEl.textContent = `↑ ${diff} vs previous`;
      deltaEl.className = 'stat-delta up';
    } else if (diff < 0) {
      deltaEl.textContent = `↓ ${Math.abs(diff)} vs previous`;
      deltaEl.className = 'stat-delta down';
    } else {
      deltaEl.textContent = 'No change';
      deltaEl.className = 'stat-delta';
    }
  } else {
    deltaEl.textContent = 'First review';
    deltaEl.className = 'stat-delta';
  }
}

function buildTrendChart(points){
  const W = 640, H = 190, padL = 34, padR = 14, padT = 16, padB = 24;
  const innerW = W - padL - padR, innerH = H - padT - padB;
  const n = points.length;

  const xy = points.map((p, i) => ({
    x: padL + (n === 1 ? innerW / 2 : (i / (n - 1)) * innerW),
    y: padT + (1 - p.overall_score / 100) * innerH,
    score: p.overall_score,
    date: p.created_at,
  }));

  // Smooth catmull-rom-ish curve via cubic beziers between points.
  let linePath = `M ${xy[0].x.toFixed(1)} ${xy[0].y.toFixed(1)}`;
  for (let i = 0; i < xy.length - 1; i++) {
    const p0 = xy[i], p1 = xy[i + 1];
    const midX = (p0.x + p1.x) / 2;
    linePath += ` C ${midX.toFixed(1)} ${p0.y.toFixed(1)}, ${midX.toFixed(1)} ${p1.y.toFixed(1)}, ${p1.x.toFixed(1)} ${p1.y.toFixed(1)}`;
  }
  const areaPath = `${linePath} L ${xy[xy.length - 1].x.toFixed(1)} ${padT + innerH} L ${xy[0].x.toFixed(1)} ${padT + innerH} Z`;

  const gridLines = [0, 25, 50, 75, 100].map(v => {
    const y = padT + (1 - v / 100) * innerH;
    return `<line class="trend-grid" x1="${padL}" x2="${W - padR}" y1="${y.toFixed(1)}" y2="${y.toFixed(1)}"/>
            <text x="${padL - 8}" y="${(y + 3).toFixed(1)}" text-anchor="end"
                  style="font-family:'IBM Plex Mono',monospace; font-size:9px; fill:#9C9585;">${v}</text>`;
  }).join('');

  const dots = xy.map((p, i) =>
    `<circle class="trend-dot" data-idx="${i}" cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="4.5"
             fill="${scoreColor(p.score)}" filter="url(#dotGlow)"/>`
  ).join('');

  const avg = Math.round(points.reduce((s, p) => s + p.overall_score, 0) / n);

  return `
    <div class="trend-wrap">
      <svg class="trend-chart" viewBox="0 0 ${W} ${H}" id="trendSvg">
        <defs>
          <linearGradient id="trendGrad" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#B8402F" stop-opacity="0.28"/>
            <stop offset="100%" stop-color="#B8402F" stop-opacity="0"/>
          </linearGradient>
          <linearGradient id="lineGrad" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0%" stop-color="#C7862F"/>
            <stop offset="100%" stop-color="#B8402F"/>
          </linearGradient>
          <filter id="dotGlow" x="-100%" y="-100%" width="300%" height="300%">
            <feGaussianBlur stdDeviation="2.2" result="blur"/>
            <feMerge>
              <feMergeNode in="blur"/>
              <feMergeNode in="SourceGraphic"/>
            </feMerge>
          </filter>
        </defs>
        ${gridLines}
        <line x1="${padL}" x2="${W - padR}" y1="${(padT + (1 - avg / 100) * innerH).toFixed(1)}" y2="${(padT + (1 - avg / 100) * innerH).toFixed(1)}"
              stroke="#C7BEA8" stroke-width="1" stroke-dasharray="3,4"/>
        <path class="trend-area" d="${areaPath}" fill="url(#trendGrad)"/>
        <path class="trend-line" d="${linePath}" stroke="url(#lineGrad)"/>
        ${dots}
      </svg>
      <div class="trend-tooltip" id="trendTooltip"></div>
    </div>
  `;
}

function wireTrendTooltip(points){
  const svg = document.getElementById('trendSvg');
  const tooltip = document.getElementById('trendTooltip');
  if (!svg || !tooltip) return;

  svg.querySelectorAll('.trend-dot').forEach(dot => {
    dot.addEventListener('mouseenter', () => {
      const idx = Number(dot.dataset.idx);
      const p = points[idx];
      const dateStr = new Date(p.created_at.replace(' ', 'T')).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
      tooltip.textContent = `${p.overall_score} / 100 — ${dateStr}`;

      const svgRect = svg.getBoundingClientRect();
      const cx = Number(dot.getAttribute('cx'));
      const cy = Number(dot.getAttribute('cy'));
      const scaleX = svgRect.width / 640;
      const scaleY = svgRect.height / 190;
      tooltip.style.left = (cx * scaleX) + 'px';
      tooltip.style.top = (cy * scaleY) + 'px';
      tooltip.classList.add('visible');
    });
    dot.addEventListener('mouseleave', () => tooltip.classList.remove('visible'));
  });
}
loadHistory();

document.getElementById('navHistory').addEventListener('click', () => {
  document.getElementById('historyPanel').scrollIntoView({ behavior: 'smooth' });
});

// ---- logout ----
document.getElementById('logoutBtn').addEventListener('click', async () => {
  await fetch('php/logout.php', { method: 'POST' });
  window.location.href = 'index.html';
});
