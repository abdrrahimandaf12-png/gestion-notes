// Données fournies par dashboard.php (une seule fois, en JSON)
const DASH = JSON.parse(document.getElementById('dashboard-data').textContent);

// ============================================================
// CONFIGURATION DES COULEURS (synchro avec CSS variables)
// ============================================================
const COLORS = {
  primary: getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#1e40af',
  accent:  getComputedStyle(document.documentElement).getPropertyValue('--accent').trim()  || '#2563eb',
  vert:    getComputedStyle(document.documentElement).getPropertyValue('--vert').trim()    || '#16a34a',
  orange:  getComputedStyle(document.documentElement).getPropertyValue('--orange').trim()  || '#d97706',
  rouge:   getComputedStyle(document.documentElement).getPropertyValue('--rouge').trim()   || '#dc2626',
  bleu:    getComputedStyle(document.documentElement).getPropertyValue('--bleu').trim()    || '#2563eb',
  gris:    getComputedStyle(document.documentElement).getPropertyValue('--gris').trim()    || '#64748b',
  surface: getComputedStyle(document.documentElement).getPropertyValue('--surface').trim() || '#fff',
  bordure: getComputedStyle(document.documentElement).getPropertyValue('--bordure').trim() || '#e2e8f0',
  texte:   getComputedStyle(document.documentElement).getPropertyValue('--texte').trim()   || '#0f172a',
};

// Palette pour graphiques multi-lignes
const PALETTE = [
  COLORS.primary, COLORS.vert, COLORS.orange, COLORS.rouge,
  '#0ea5e9', '#8b5cf6', '#ec4899', '#f97316', '#14b8a6', '#64748b'
];

// ============================================================
// ÉTAT GLOBAL
// ============================================================
let autoRefresh = true;
let refreshTimer = null;
const REFRESH_INTERVAL = 30000; // 30s
let charts = {};

// ============================================================
// UTILITAIRES
// ============================================================
function $(sel, ctx = document) { return ctx.querySelector(sel); }
function $$(sel, ctx = document) { return Array.from(ctx.querySelectorAll(sel)); }

function showLoading(canvasId, show) {
  const wrap = document.getElementById(canvasId)?.closest('.chart-wrap');
  if (wrap) wrap.querySelector('.chart-loading').style.display = show ? 'flex' : 'none';
}

function formatNumber(n, decimals = 0) {
  return n.toLocaleString('fr-FR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
}

// Animation compteur
function animateCounter(el, target, suffix = '', decimals = 0, duration = 1200) {
  const start = performance.now();
  const startVal = 0;
  function step(now) {
    const t = Math.min((now - start) / duration, 1);
    const eased = 1 - Math.pow(1 - t, 3); // ease-out cubic
    const val = startVal + (target - startVal) * eased;
    el.textContent = formatNumber(val, decimals) + suffix;
    if (t < 1) requestAnimationFrame(step);
    else el.textContent = formatNumber(target, decimals) + suffix;
  }
  requestAnimationFrame(step);
}

// ============================================================
// INIT COMPTEURS KPI
// ============================================================
document.querySelectorAll('.kpi-card').forEach(card => {
  const target = parseFloat(card.dataset.target) || 0;
  const suffix = card.dataset.suffix || '';
  const decimals = parseInt(card.dataset.decimals) || 0;
  const counter = card.querySelector('.counter');
  if (counter) animateCounter(counter, target, suffix, decimals);
});

// ============================================================
// GRAPHIQUE 1 : ÉVOLUTION MOYENNE PAR SEMESTRE
// ============================================================
function initChartEvolution() {
  const ctx = $('#chart-evolution')?.getContext('2d');
  if (!ctx) return;

  const filieresData = DASH.evolution;

  function getDatasets(filterFiliereId = null) {
    // Collecter tous les semestres présents
    const allSemestres = new Set();
    filieresData.forEach(fl => fl.semestres.forEach(s => allSemestres.add(s)));
    const labels = Array.from(allSemestres).sort((a,b) => {
      const an = parseInt(a.replace('S',''));
      const bn = parseInt(b.replace('S',''));
      return an - bn;
    });

    const datasets = [];
    filieresData.forEach((fl, idx) => {
      if (filterFiliereId && fl.filiere_id != filterFiliereId) return;
      const color = PALETTE[idx % PALETTE.length];
      // Aligner les données sur les labels triés
      const data = labels.map(s => {
        const i = fl.semestres.indexOf(s);
        return i >= 0 ? (fl.data[i] ?? null) : null;
      });
      const hasData = data.some(v => v !== null);
      if (!hasData) return;

      datasets.push({
        label: fl.label,
        data: data,
        borderColor: color,
        backgroundColor: color + '20',
        borderWidth: 2.5,
        pointRadius: 4,
        pointHoverRadius: 6,
        tension: 0.3,
        fill: false,
        spanGaps: true,
      });
    });
    return { labels, datasets };
  }

  const initial = getDatasets();
  charts.evolution = new Chart(ctx, {
    type: 'line',
    data: initial,
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16, font: { size: 11 } } },
        tooltip: {
          backgroundColor: COLORS.surface,
          titleColor: COLORS.texte,
          bodyColor: COLORS.texte,
          borderColor: COLORS.bordure,
          borderWidth: 1,
          padding: 12,
          callbacks: {
            label: ctx => `${ctx.dataset.label}: ${ctx.parsed.y !== null ? ctx.parsed.y.toFixed(2) : '—'} / 20`
          }
        }
      },
      scales: {
        x: { grid: { color: COLORS.bordure }, ticks: { color: COLORS.gris } },
        y: {
          min: 0, max: 20,
          grid: { color: COLORS.bordure },
          ticks: { color: COLORS.gris, callback: v => v + '/20' },
          title: { display: true, text: 'Moyenne / 20', color: COLORS.gris, font: { size: 11 } }
        }
      },
      animation: { duration: 800, easing: 'easeOutQuart' }
    }
  });

  $('#chart-filiere-filter')?.addEventListener('change', e => {
    const val = e.target.value ? parseInt(e.target.value) : null;
    const { labels, datasets } = getDatasets(val);
    charts.evolution.data.labels = labels;
    charts.evolution.data.datasets = datasets;
    charts.evolution.update('active');
  });
}

// ============================================================
// GRAPHIQUE 2 : TAUX DE RÉUSSITE PAR MODULE (BARRES HORIZONTALES)
// ============================================================
function initChartTauxReussite() {
  const ctx = $('#chart-taux-reussite')?.getContext('2d');
  if (!ctx) return;

  const modulesData = DASH.tauxModules;

  function getData(filterFiliereId = null) {
    const filtered = modulesData
      .filter(m => !filterFiliereId || m.filiere_id == filterFiliereId)
      .sort((a,b) => a.taux - b.taux)
      .slice(0, 20);

    return {
      labels: filtered.map(m => m.label + (m.filiere ? ' · ' + m.filiere : '')),
      datasets: [{
        label: 'Taux de réussite (%)',
        data: filtered.map(m => m.taux),
        backgroundColor: filtered.map(m =>
          m.taux >= 70 ? COLORS.vert + '80' : (m.taux >= 40 ? COLORS.orange + '80' : COLORS.rouge + '80')
        ),
        borderColor: filtered.map(m =>
          m.taux >= 70 ? COLORS.vert : (m.taux >= 40 ? COLORS.orange : COLORS.rouge)
        ),
        borderWidth: 1.5,
        borderRadius: 6,
        maxBarThickness: 36,
      }]
    };
  }

  const initial = getData();
  charts.tauxReussite = new Chart(ctx, {
    type: 'bar',
    data: initial,
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: COLORS.surface,
          titleColor: COLORS.texte,
          bodyColor: COLORS.texte,
          borderColor: COLORS.bordure,
          borderWidth: 1,
          callbacks: {
            label: ctx => `${ctx.parsed.x}% de réussite (${modulesData.find(m => m.label === ctx.label)?.total || 0} notes)`
          }
        }
      },
      scales: {
        x: { min: 0, max: 100, grid: { color: COLORS.bordure }, ticks: { color: COLORS.gris, callback: v => v + '%' } },
        y: { grid: { display: false }, ticks: { color: COLORS.gris, font: { size: 10 } } }
      },
      animation: { duration: 800, easing: 'easeOutQuart' }
    }
  });

  $('#chart-module-filiere')?.addEventListener('change', e => {
    const val = e.target.value ? parseInt(e.target.value) : null;
    const data = getData(val);
    charts.tauxReussite.data.labels = data.labels;
    charts.tauxReussite.data.datasets[0].data = data.datasets[0].data;
    charts.tauxReussite.data.datasets[0].backgroundColor = data.datasets[0].backgroundColor;
    charts.tauxReussite.data.datasets[0].borderColor = data.datasets[0].borderColor;
    charts.tauxReussite.update('active');
  });
}

// ============================================================
// GRAPHIQUE 3 : DISTRIBUTION DES NOTES (HISTOGRAMME)
// ============================================================
function initChartDistribution() {
  const ctx = $('#chart-distribution')?.getContext('2d');
  if (!ctx) return;

  const distData = DASH.distribution;
  const labels = [];
  const data = [];
  for (let i = 0; i <= 18; i += 2) {
    labels.push(`${i}–${i+1}`);
    data.push(distData[i] || 0);
  }
  labels.push('20');
  data.push(distData[20] || 0);

  charts.distribution = new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        label: 'Nombre de notes',
        data,
        backgroundColor: COLORS.primary + '60',
        borderColor: COLORS.primary,
        borderWidth: 1.5,
        borderRadius: 4,
        maxBarThickness: 40,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: COLORS.surface,
          titleColor: COLORS.texte,
          bodyColor: COLORS.texte,
          borderColor: COLORS.bordure,
          borderWidth: 1,
        }
      },
      scales: {
        x: { grid: { display: false }, ticks: { color: COLORS.gris } },
        y: { beginAtZero: true, grid: { color: COLORS.bordure }, ticks: { color: COLORS.gris } }
      },
      animation: { duration: 800, easing: 'easeOutQuart' }
    }
  });
}

// ============================================================
// GRAPHIQUE 4 : RÉPARTITION DÉCISIONS (DOUGHNUT)
// ============================================================
function initChartDecisions() {
  const ctx = $('#chart-decisions')?.getContext('2d');
  if (!ctx) return;

  const decisionsData = DASH.decisions;
  const labels = Object.keys(decisionsData).filter(k => !(k === 'En attente' && decisionsData[k] === 0));
  const data = labels.map(k => decisionsData[k]);
  const bgColors = labels.map(k => {
    switch($couleursDecision[k]) {
      case 'vert': return COLORS.vert + '80';
      case 'orange': return COLORS.orange + '80';
      case 'rouge': return COLORS.rouge + '80';
      default: return COLORS.gris + '80';
    }
  });
  const borderColors = labels.map(k => {
    switch($couleursDecision[k]) {
      case 'vert': return COLORS.vert;
      case 'orange': return COLORS.orange;
      case 'rouge': return COLORS.rouge;
      default: return COLORS.gris;
    }
  });

  charts.decisions = new Chart(ctx, {
    type: 'doughnut',
    data: { labels, datasets: [{ data, backgroundColor: bgColors, borderColor: borderColors, borderWidth: 2, cutout: '65%' }] },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 12, font: { size: 11 } } },
        tooltip: {
          backgroundColor: COLORS.surface,
          titleColor: COLORS.texte,
          bodyColor: COLORS.texte,
          borderColor: COLORS.bordure,
          borderWidth: 1,
          callbacks: {
            label: ctx => `${ctx.label}: ${ctx.parsed} (${((ctx.parsed / data.reduce((a,b)=>a+b,0)) * 100).toFixed(1)}%)`
          }
        }
      },
      animation: { animateRotate: true, animateScale: true, duration: 1000, easing: 'easeOutQuart' }
    }
  });
}

// ============================================================
// TRI GÉNÉRIQUE DE TOUS LES TABLEAUX .sortable
// ============================================================
function initSortableTables() {
  document.querySelectorAll('table.sortable').forEach(table => {
    const tbody = table.querySelector('tbody');
    if (!tbody) return;
    const rows = Array.from(tbody.querySelectorAll('tr:not(.empty-state-inline)'));

    table.querySelectorAll('th[data-sort]').forEach(th => {
      th.style.cursor = 'pointer';
      th.addEventListener('click', () => {
        const col = th.cellIndex;
        const type = th.dataset.sort;
        const asc = !th.classList.contains('sort-asc');
        table.querySelectorAll('th').forEach(h => h.classList.remove('sort-asc', 'sort-desc'));
        th.classList.add(asc ? 'sort-asc' : 'sort-desc');

        rows.sort((a, b) => {
          const aVal = a.cells[col]?.textContent.trim() || '';
          const bVal = b.cells[col]?.textContent.trim() || '';
          if (type === 'number') {
            const an = parseFloat(aVal.replace(',', '.')) || 0;
            const bn = parseFloat(bVal.replace(',', '.')) || 0;
            return asc ? an - bn : bn - an;
          }
          return asc ? aVal.localeCompare(bVal, 'fr') : bVal.localeCompare(aVal, 'fr');
        });
        rows.forEach(r => tbody.appendChild(r));
      });
    });
  });
}

// ============================================================
// TABLEAU MODULES : TRI + RECHERCHE + FILTRE FILIÈRE
// ============================================================
function initTableModules() {
  const table = $('#table-modules');
  if (!table) return;

  const tbody = table.querySelector('tbody');
  const rows = Array.from(tbody.querySelectorAll('tr:not(.empty-state-inline)'));
  const search = $('#search-module');
  const filiereFilter = $('#chart-module-filiere'); // réutilise le select existant

  // Filtre combiné : recherche texte + filière
  function applyFilters() {
    const q = search?.value.toLowerCase() || '';
    const fid = filiereFilter?.value ? parseInt(filiereFilter.value) : null;
    rows.forEach(r => {
      const filiere = r.dataset.filiere?.toLowerCase() || '';
      const module = r.dataset.module?.toLowerCase() || '';
      const rfid = r.dataset.filiereId ? parseInt(r.dataset.filiereId) : null;
      const matchText = filiere.includes(q) || module.includes(q);
      const matchFiliere = fid === null || rfid === fid;
      r.style.display = (matchText && matchFiliere) ? '' : 'none';
    });
  }

  search?.addEventListener('input', applyFilters);
  filiereFilter?.addEventListener('change', applyFilters);
}

// ============================================================
// AUTO-RAFRAÎCHISSEMENT
// ============================================================
function startAutoRefresh() {
  if (refreshTimer) clearInterval(refreshTimer);
  refreshTimer = setInterval(() => {
    if (!autoRefresh) return;
    refreshAllData();
  }, REFRESH_INTERVAL);
  updateAutoRefreshUI(true);
}

function stopAutoRefresh() {
  if (refreshTimer) clearInterval(refreshTimer);
  refreshTimer = null;
  updateAutoRefreshUI(false);
}

function toggleAutoRefresh() {
  autoRefresh = !autoRefresh;
  if (autoRefresh) startAutoRefresh(); else stopAutoRefresh();
}

function updateAutoRefreshUI(on) {
  const badge = $('#auto-status');
  const btn = $('#auto-refresh');
  if (badge) {
    badge.textContent = on ? 'ON' : 'OFF';
    badge.style.color = on ? 'var(--vert)' : 'var(--rouge)';
  }
  if (btn) btn.title = on ? 'Désactiver l\'auto-rafraîchissement' : 'Activer l\'auto-rafraîchissement';
}

$('#auto-refresh')?.addEventListener('click', toggleAutoRefresh);

async function refreshAllData() {
  // Mise à jour silencieuse des KPI et graphiques via fetch
  try {
    const res = await fetch(DASH.apiUrl, { credentials: 'same-origin' });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    updateDashboard(data);
    updateLastUpdate();
  } catch (e) {
    console.warn('Auto-refresh failed:', e);
  }
}

function updateLastUpdate() {
  const el = $('#last-update');
  if (el) el.textContent = 'Dernière MAJ : ' + new Date().toLocaleTimeString('fr-FR');
}

function updateDashboard(data) {
  // KPI
  if (data.kpi) {
    Object.entries(data.kpi).forEach(([key, val]) => {
      const card = document.querySelector(`.kpi-card[data-key="${key}"]`);
      if (card) {
        const counter = card.querySelector('.counter');
        const decimals = parseInt(card.dataset.decimals) || 0;
        const suffix = card.dataset.suffix || '';
        if (counter) animateCounter(counter, val, suffix, decimals, 600);
        card.dataset.target = val;
      }
    });
  }
  // Graphiques - mise à jour datasets
  if (data.charts) {
    if (data.charts.evolution && charts.evolution) {
      charts.evolution.data.datasets = data.charts.evolution.datasets;
      charts.evolution.update('none');
    }
    if (data.charts.tauxReussite && charts.tauxReussite) {
      // L'API renvoie la liste brute des modules : on reconstruit les mêmes
      // libellés, couleurs et tri que lors du rendu initial.
      const lignes = (Array.isArray(data.charts.tauxReussite) ? data.charts.tauxReussite : [])
        .slice().sort((a, b) => a.taux - b.taux).slice(0, 20);
      const libelles = lignes.map(m => m.label + (m.filiere ? ' · ' + m.filiere : ''));
      const valeurs = lignes.map(m => m.taux);
      charts.tauxReussite.data.labels = libelles;
      charts.tauxReussite.data.datasets[0].data = valeurs;
      charts.tauxReussite.data.datasets[0].backgroundColor = valeurs.map(v =>
        v >= 70 ? COLORS.vert + '80' : (v >= 40 ? COLORS.orange + '80' : COLORS.rouge + '80'));
      charts.tauxReussite.data.datasets[0].borderColor = valeurs.map(v =>
        v >= 70 ? COLORS.vert : (v >= 40 ? COLORS.orange : COLORS.rouge));
      charts.tauxReussite.update('none');
    }
    // ... autres graphiques si nécessaire
  }
  // Alertes count
  if (data.alertesCount !== undefined) {
    const badge = $('.panneau-titre .compteur');
    if (badge) badge.textContent = data.alertesCount;
  }
}

// ============================================================
// MATRICE NOTES : FILTRES, RECHERCHE, EXPORT, TOGGLE VUE
// ============================================================
function initMatriceNotes() {
  const groupes = Array.from(document.querySelectorAll('.matrice-filiere'));
  if (!groupes.length) return;

  // Toutes les lignes de tous les tableaux
  const rows = groupes.flatMap(g => Array.from(g.querySelectorAll('tbody tr')));
  const filiereFilter = $('#matrice-filiere');
  const semestreFilter = $('#matrice-semestre');
  const sessionFilter = $('#matrice-session');
  const search = $('#matrice-search');
  const btnExport = $('#matrice-export-csv');
  const btnToggle = $('#matrice-toggle-view');

  let viewMode = 'etudiant'; // 'etudiant' ou 'module'

  // Filtre combiné
  function applyFilters() {
    const fid = filiereFilter?.value ? parseInt(filiereFilter.value) : null;
    const sem = semestreFilter?.value || null;
    const ses = sessionFilter?.value || null;
    const q = search?.value.toLowerCase() || '';

    groupes.forEach(g => {
      const gid = parseInt(g.dataset.filiereId);
      const gRows = Array.from(g.querySelectorAll('tbody tr'));
      const visible = gRows.some(r => {
        const cne = r.dataset.cne?.toLowerCase() || '';
        const nom = r.dataset.nom?.toLowerCase() || '';
        return (fid === null || fid === gid) && (cne.includes(q) || nom.includes(q));
      });
      g.style.display = visible ? '' : 'none';
    });

    rows.forEach(r => {
      const rfid = r.dataset.filiere ? parseInt(r.dataset.filiere) : null;
      const cne = r.dataset.cne?.toLowerCase() || '';
      const nom = r.dataset.nom?.toLowerCase() || '';
      const matchFiliere = fid === null || rfid === fid;
      const matchSearch = cne.includes(q) || nom.includes(q);

      // Pour chaque note : n'afficher que celle qui correspond au filtre semestre/session
      // Par défaut (aucun filtre), on n'affiche que la première note (S1 normale)
      r.querySelectorAll('td[data-module-id] .note-cell').forEach(note => {
        const nsem = note.dataset.sem || '';
        const nses = note.dataset.ses || '';
        let visible;
        if (sem === null && ses === null) {
          visible = nsem === 'S1' && nses === 'normale'; // défaut : S1
        } else {
          visible = (sem === null || nsem === sem) && (ses === null || nses === ses);
        }
        note.style.display = visible ? '' : 'none';
      });
      // Les cellules sans note restent visibles (tiret)

      r.style.display = (matchFiliere && matchSearch) ? '' : 'none';
    });

    // Mettre à jour les moyennes visibles
    updateMoyennes();
  }

  // Recalculer la moyenne par étudiant sur les cellules visibles
  function updateMoyennes() {
    rows.forEach(r => {
      if (r.style.display === 'none' || r.closest('.matrice-filiere')?.style.display === 'none') return;
      const cells = r.querySelectorAll('td[data-module-id] .note-cell');
      let sum = 0, coeffSum = 0, count = 0;
      cells.forEach(cell => {
        if (cell.style.display === 'none' || cell.offsetParent === null) return; // caché par filtre
        const val = parseFloat(cell.dataset.val);
        if (!isNaN(val)) {
          const mid = cell.closest('td').dataset.moduleId;
          const mod = modulesData.find(m => m.id == mid);
          const coef = mod ? mod.coefficient : 1;
          sum += val * coef;
          coeffSum += coef;
          count++;
        }
      });
      const moyTd = r.querySelector('td[data-moyenne]');
      if (moyTd) {
        moyTd.textContent = coeffSum > 0 ? (sum / coeffSum).toFixed(2) : '—';
        moyTd.dataset.moyenne = coeffSum > 0 ? (sum / coeffSum).toFixed(2) : '';
      }
    });
  }

  // Données modules pour les coefficients (injectées depuis PHP)
  const modulesData = DASH.modulesCoefficients;

  // Event listeners
  [filiereFilter, semestreFilter, sessionFilter, search].forEach(el => el?.addEventListener('input', applyFilters));
  [filiereFilter, semestreFilter, sessionFilter].forEach(el => el?.addEventListener('change', applyFilters));

  // Export CSV
  btnExport?.addEventListener('click', () => {
    const fid = filiereFilter?.value ? parseInt(filiereFilter.value) : null;
    const sem = semestreFilter?.value || null;
    const ses = sessionFilter?.value || null;
    const q = search?.value.toLowerCase() || '';

    const filteredRows = rows.filter(r => {
      const rfid = r.dataset.filiere ? parseInt(r.dataset.filiere) : null;
      const cne = r.dataset.cne?.toLowerCase() || '';
      const nom = r.dataset.nom?.toLowerCase() || '';
      return (fid === null || rfid === fid) && (cne.includes(q) || nom.includes(q));
    });

    // Un bloc CSV par filière (chacune avec ses propres colonnes modules)
    const lines = [];
    groupes.forEach(g => {
      const gid = parseInt(g.dataset.filiereId);
      if (fid !== null && fid !== gid) return;
      const gr = Array.from(g.querySelectorAll('tbody tr'));
      const visibles = gr.filter(r => {
        const cne = r.dataset.cne?.toLowerCase() || '';
        const nom = r.dataset.nom?.toLowerCase() || '';
        return cne.includes(q) || nom.includes(q);
      });
      if (!visibles.length) return;

      const titre = g.querySelector('h3')?.textContent.trim() || `Filière ${gid}`;
      lines.push(['### ' + titre.replace(/\s+/g, ' ')].join(';'));
      const headers = ['CNE', 'Étudiant'];
      const mods = Array.from(g.querySelectorAll('th[data-module-id]'))
        .map(th => ({ id: parseInt(th.dataset.moduleId), nom: th.textContent.replace(/Coef.*/, '').trim() }));
      mods.forEach(m => headers.push(m.nom));
      headers.push('Moyenne');
      lines.push(headers.map(h => h.replace(/;/g, ',')).join(';'));

      visibles.forEach(r => {
        const line = [r.dataset.cne, r.dataset.nom];
        mods.forEach(m => {
          const cell = r.querySelector(`td[data-module-id="${m.id}"] .note-cell`);
          let val = '';
          if (cell && cell.offsetParent !== null) {
            const smMatch = sem === null || cell.dataset.sem === sem;
            const sesMatch = ses === null || cell.dataset.ses === ses;
            if (smMatch && sesMatch) val = cell.dataset.val;
          }
          line.push(val);
        });
        line.push(r.querySelector('td[data-moyenne]')?.dataset.moyenne || '');
        lines.push(line.join(';'));
      });
      lines.push('');
    });

    const csv = '\uFEFF' + lines.join('\n'); // BOM UTF-8
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `notes-matrice-${new Date().toISOString().slice(0,10)}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  });

  // Toggle vue (étudiant ↔ module) - placeholder pour future extension
  btnToggle?.addEventListener('click', () => {
    if (viewMode === 'etudiant') {
      viewMode = 'module';
      btnToggle.innerHTML = DASH.icons.fichier + ' Vue par étudiant';
      // TODO: recharger le tableau transposé (module × étudiant)
      alert('Vue par module : à implémenter (transposition du tableau)');
      viewMode = 'etudiant';
      btnToggle.innerHTML = DASH.icons.utilisateur + ' Vue par module';
    }
  });

  // Calcul initial des moyennes
  updateMoyennes();
}

// ============================================================
// INITIALISATION
// ============================================================
document.addEventListener('DOMContentLoaded', () => {
  let tentatives = 0;
  const waitChart = setInterval(() => {
    tentatives++;
    if (typeof Chart !== 'undefined') {
      clearInterval(waitChart);
      initChartEvolution();
      initChartTauxReussite();
      initChartDistribution();
      initChartDecisions();
      initTableModules();
      initMatriceNotes();
      initSortableTables();
      startAutoRefresh();
      updateLastUpdate();
      // Masquer tout overlay de chargement restant
      document.querySelectorAll('.chart-loading').forEach(el => el.style.display = 'none');
    } else if (tentatives > 100) {
      // Chart.js indisponible (CDN bloqué / hash invalide) : on ne laisse pas un "Chargement…" infini
      clearInterval(waitChart);
      document.querySelectorAll('.chart-wrap').forEach(wrap => {
        const ov = wrap.querySelector('.chart-loading');
        if (ov) {
          ov.style.display = 'flex';
          ov.style.color = 'var(--rouge)';
          ov.textContent = 'Graphique indisponible (bibliothèque non chargée).';
        }
      });
      initTableModules();
      initMatriceNotes();
      initSortableTables();
      startAutoRefresh();
      updateLastUpdate();
    }
  }, 50);
});

// Nettoyage à la fermeture
window.addEventListener('beforeunload', () => {
  if (refreshTimer) clearInterval(refreshTimer);
  Object.values(charts).forEach(c => c?.destroy());
});