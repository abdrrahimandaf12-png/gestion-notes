<?php
$filieresList = $d['filieres'];
$nb_etudiants = $d['kpi']['etudiants'];
$couleursDecision = $d['couleurs_decision'];
$decisions = $d['decisions'];
?>
<!-- ===== GRAPHIQUES PRINCIPAUX ===== -->
<div class="grille-2" style="margin-top:24px;">
  <!-- ÉVOLUTION MOYENNE PAR FILIÈRE / SEMESTRE -->
  <section class="chart-panel panneau">
    <div class="panneau-titre">
      <h2>Évolution des moyennes par semestre</h2>
      <div class="chart-controls">
        <select id="chart-filiere-filter" aria-label="Filtrer par filière">
          <option value="">Toutes les filières</option>
          <?php foreach ($filieresList as $fl): ?>
            <option value="<?= (int)$fl['id'] ?>"><?= e($fl['nom']) ?> (<?= $fl['type'] === 'BACHELOR' ? 'Bachelor' : 'DUT' ?>)</option>
          <?php endforeach; ?>
        </select>
        <button class="btn petit gris" id="chart-refresh" title="Rafraîchir"><?= icone('actualiser') ?></button>
      </div>
    </div>
    <div class="chart-wrap" style="height:300px;position:relative;">
      <canvas id="chart-evolution" aria-label="Évolution des moyennes par semestre"></canvas>
      <div class="chart-loading" style="display:none;position:absolute;inset:0;background:var(--surface);align-items:center;justify-content:center;z-index:10;">Chargement…</div>
    </div>
  </section>

  <!-- TAUX DE RÉUSSITE PAR MODULE -->
  <section class="chart-panel panneau">
    <div class="panneau-titre">
      <h2>Taux de réussite par module</h2>
      <select id="chart-module-filiere" class="chart-controls-select" aria-label="Filtrer par filière">
        <option value="">Toutes les filières</option>
        <?php foreach ($filieresList as $fl): ?>
          <option value="<?= (int)$fl['id'] ?>"><?= e($fl['nom']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="chart-wrap" style="height:300px;position:relative;">
      <canvas id="chart-taux-reussite" aria-label="Taux de réussite par module"></canvas>
      <div class="chart-loading" style="display:none;position:absolute;inset:0;background:var(--surface);align-items:center;justify-content:center;z-index:10;">Chargement…</div>
    </div>
  </section>
</div>

<div class="grille-2" style="margin-top:20px;">
  <!-- DISTRIBUTION DES NOTES (HISTOGRAMME) -->
  <section class="chart-panel panneau">
    <div class="panneau-titre"><h2>Distribution des notes (0–20)</h2></div>
    <div class="chart-wrap" style="height:280px;position:relative;">
      <canvas id="chart-distribution" aria-label="Distribution des notes par tranche de 2 points"></canvas>
    </div>
  </section>

  <!-- RÉPARTITION DES DÉCISIONS (DOUGHNUT) -->
  <section class="chart-panel panneau">
    <div class="panneau-titre"><h2>Répartition des décisions</h2></div>
    <div class="chart-wrap" style="height:280px;position:relative;">
      <canvas id="chart-decisions" aria-label="Répartition des décisions du jury"></canvas>
    </div>
    <ul class="repartition legend" style="margin-top:12px;display:flex;flex-wrap:wrap;gap:12px;justify-content:center;">
      <?php foreach ($decisions as $nom => $n): if ($nom === 'En attente' && !$n) continue; $pct = $nb_etudiants ? round($n * 100 / $nb_etudiants) : 0; ?>
        <li style="display:flex;align-items:center;gap:6px;font-size:.85rem;">
          <span class="badge <?= $couleursDecision[$nom] ?>" style="font-size:.7rem;padding:2px 8px;"><?= e($nom) ?></span>
          <span><?= $n ?> (<?= $pct ?>%)</span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>