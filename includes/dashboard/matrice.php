<?php
$etudiantsNotes = $d['matrice']['etudiants'];
$modulesList = $d['matrice']['modules'];
$filieresList = $d['filieres'];
?>
<!-- ===== MATRICE NOTES TOUS ÉTUDIANTS ===== -->
<section class="panneau" style="margin-top:24px;" id="notes-matrice">
  <div class="panneau-titre">
    <h2>Notes de tous les étudiants</h2>
    <div class="chart-controls" style="gap:8px;flex-wrap:wrap;">
      <select id="matrice-filiere" class="chart-controls-select" aria-label="Filtrer par filière">
        <option value="">Toutes les filières</option>
        <?php foreach ($filieresList as $fl): ?>
          <option value="<?= (int)$fl['id'] ?>"><?= e($fl['nom']) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="matrice-semestre" class="chart-controls-select" aria-label="Filtrer par semestre">
        <option value="">Tous les semestres</option>
        <option value="S1">S1</option><option value="S2">S2</option><option value="S3">S3</option>
        <option value="S4">S4</option><option value="S5">S5</option><option value="S6">S6</option>
      </select>
      <select id="matrice-session" class="chart-controls-select" aria-label="Filtrer par session">
        <option value="">Toutes les sessions</option>
        <option value="normale">Normale</option>
        <option value="rattrapage">Rattrapage</option>
      </select>
      <input type="search" id="matrice-search" class="chart-controls-select" placeholder="Rechercher (CNE, nom, module)…" style="min-width:220px;">
      <button class="btn petit gris" id="matrice-export-csv"><?= icone('telecharger') ?> Export CSV</button>
      <button class="btn petit" id="matrice-toggle-view" data-view="etudiant"><?= icone('utilisateur') ?> Vue par module</button>
    </div>
  </div>

  <?php
  // Regrouper les étudiants par filière : chaque tableau n'affiche QUE les modules
  // de sa filière (fini les 87 colonnes avec des milliers de cellules vides).
  $parFiliere = [];
  foreach ($etudiantsNotes as $etu) {
      $parFiliere[$etu['filiere_id']]['infos'] = ['nom' => $etu['filiere'], 'type' => $etu['filiere_type'] ?? 'DUT'];
      $parFiliere[$etu['filiere_id']]['etudiants'][] = $etu;
  }
  $modulesParFiliere = [];
  foreach ($modulesList as $mod) {
      $modulesParFiliere[$mod['filiere_id']][] = $mod;
  }
  ?>
  <?php if (!$parFiliere): ?>
    <div class="empty-state-inline" style="padding:32px;">Aucune note saisie pour le moment.</div>
  <?php else: ?>
    <?php foreach ($parFiliere as $fid => $groupe): ?>
      <?php
      $mods = $modulesParFiliere[$fid] ?? [];
      $type = $groupe['infos']['type'] === 'BACHELOR' ? 'Bachelor' : 'DUT';
      $nbSem = count(semestres_pour_type($groupe['infos']['type']));
      ?>
      <div class="matrice-filiere" data-filiere-id="<?= (int)$fid ?>">
        <div class="matrice-filiere-titre">
          <h3><?= e($groupe['infos']['nom']) ?> <small><?= $type ?> · S1–S<?= $nbSem ?></small></h3>
          <span class="compteur"><?= count($groupe['etudiants']) ?> étudiant(s) · <?= count($mods) ?> module(s)</span>
        </div>
        <div class="tableau-scroll" style="max-height:60vh;overflow:auto;">
        <table class="sortable matrice-table">
          <thead>
            <tr>
              <th data-sort="string" style="min-width:150px;">CNE</th>
              <th data-sort="string" style="min-width:170px;">Étudiant</th>
              <?php foreach ($mods as $mod): ?>
                <th data-sort="number" class="num" style="min-width:70px;white-space:nowrap;" data-module-id="<?= (int)$mod['id'] ?>" data-filiere-id="<?= (int)$fid ?>">
                  <?= e($mod['nom']) ?><br><small style="color:var(--gris);font-weight:400;">Coef <?= $mod['coefficient'] ?></small>
                </th>
              <?php endforeach; ?>
              <th data-sort="number" class="num" style="min-width:90px;">Moyenne</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($groupe['etudiants'] as $etu): ?>
            <tr data-etudiant-id="<?= (int)$etu['id'] ?>" data-filiere="<?= (int)$fid ?>" data-cne="<?= e($etu['cne']) ?>" data-nom="<?= e(strtolower($etu['nom'] . ' ' . $etu['prenom'])) ?>">
              <td style="font-weight:600;font-size:.8rem;"><?= e($etu['cne']) ?></td>
              <td><a href="<?= url('releve.php?id=' . (int)$etu['id']) ?>" style="color:inherit;text-decoration:none;font-weight:500;"><?= e($etu['nom'] . ' ' . $etu['prenom']) ?></a></td>
              <?php foreach ($mods as $mod):
                  $mid = $mod['id'];
                  $hasNotes = isset($etu['notes'][$mid]);
              ?>
                <td class="num" data-module-id="<?= (int)$mid ?>" data-filiere-id="<?= (int)$fid ?>">
                  <?php if ($hasNotes): ?>
                    <?php foreach ($etu['notes'][$mid] as $sem => $sessions): ?>
                      <?php foreach ($sessions as $ses => $val): ?>
                        <?php if ($val > 0): ?>
                          <span class="note-cell" data-val="<?= $val ?>" data-sem="<?= e($sem) ?>" data-ses="<?= e($ses) ?>">
                            <strong><?= number_format($val, 2) ?></strong>
                            <br><small class="note-meta"><?= e($sem) ?> · <?= e($ses) ?></small>
                          </span>
                        <?php endif; ?>
                      <?php endforeach; ?>
                    <?php endforeach; ?>
                    <span class="note-vide" style="display:none;">—</span>
                  <?php else: ?>
                    <span class="note-vide">—</span>
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
              <td class="num" style="font-weight:700;color:var(--primaire);" data-moyenne="<?= $etu['moyenne'] ?? '' ?>">—</td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>