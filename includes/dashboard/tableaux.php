<?php
$parModule = $d['modules'];
$meilleurs = $d['top5'];
$estAdmin = $d['est_admin'];
?>
<!-- ===== TABLEAUX INTERACTIFS ===== -->
<div class="grille-2" style="margin-top:24px;">
  <!-- MOYENNE PAR MODULE (TABLEAU TRIABLE/FILTRABLE) -->
  <section class="panneau">
    <div class="panneau-titre">
      <h2>Moyenne par module</h2>
      <input type="search" id="search-module" class="chart-controls-select" placeholder="Rechercher un module…" aria-label="Rechercher">
    </div>
    <div class="tableau-scroll">
    <table id="table-modules" class="sortable">
      <thead>
        <tr>
          <th data-sort="string">Filière</th>
          <th data-sort="string">Module</th>
          <th data-sort="number" class="num">Notes</th>
          <th data-sort="number" class="num">Moyenne</th>
          <th data-sort="number" class="num">Taux réussite</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($parModule as $m): $nbNotes = (int)$m['nb_evalues']; $taux = $nbNotes > 0 ? round((int)$m['nb_valides'] * 100 / $nbNotes) : 0; ?>
        <tr data-filiere="<?= e($m['filiere']) ?>" data-filiere-id="<?= (int)$m['filiere_id'] ?>" data-module="<?= e($m['module']) ?>">
          <td><?= e($m['filiere']) ?></td>
          <td><a href="<?= url('notes/saisie.php?module=' . (int)$m['id']) ?>" style="color:inherit;text-decoration:none;"><?= e($m['module']) ?></a></td>
          <td class="num"><?= $nbNotes ?></td>
          <td class="num"><strong><?= $m['moyenne'] !== null ? number_format($m['moyenne'], 2) : '—' ?></strong></td>
          <td class="num"><span class="badge <?= $taux >= 70 ? 'ok' : ($taux >= 40 ? 'orange' : 'ko') ?>"><?= $taux ?>%</span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$parModule): ?><tr><td colspan="5" class="empty-state-inline">Aucun module<?= !$estAdmin ? ' ne vous est affecté' : '' ?>.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </section>

  <!-- MEILLEURES MOYENNES -->
  <section class="panneau">
    <div class="panneau-titre"><h2>Top 5 des moyennes</h2></div>
    <div class="tableau-scroll">
    <table>
      <thead><tr><th>Rang</th><th>Étudiant</th><th>Filière</th><th class="num">Moyenne</th><th>Décision</th></tr></thead>
      <tbody>
      <?php foreach ($meilleurs as $i => $m): ?>
        <tr>
          <td class="num"><strong><?= $i + 1 ?></strong></td>
          <td><a href="<?= url('releve.php?id=' . (int)$m['id']) ?>"><?= e($m['nom']) ?></a></td>
          <td><?= e($m['filiere']) ?></td>
          <td class="num"><strong><?= number_format($m['moyenne'], 2) ?></strong></td>
          <td><span class="badge <?= classe_decision($m['decision']) ?>"><?= e($m['decision']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$meilleurs): ?><tr><td colspan="5" class="empty-state-inline">Aucune note saisie pour le moment.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </section>
</div>