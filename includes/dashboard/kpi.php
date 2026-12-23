<?php
$k = $d['kpi'];
$nb_etudiants = $k['etudiants'];
$nb_filieres = $k['filieres'];
$nb_modules = $k['modules'];
$nb_notes = $k['notes'];
$moyenne_generale = $k['moyenne_generale'];
$taux_reussite = $k['taux_reussite_global'];
?>
<!-- ===== CARTES KPI AVEC ANIMATION COMPTEUR ===== -->
<!-- Les valeurs réelles sont écrites directement : les cartes restent lisibles
     même si le JavaScript est lent ou indisponible. L'animation les reprend ensuite. -->
<div class="cartes kpi-grid" role="region" aria-label="Indicateurs clés">
  <article class="stat kpi-card" data-key="etudiants" data-target="<?= $nb_etudiants ?>" data-suffix="">
    <span class="pastille"><?= icone('users') ?></span>
    <div>
      <strong class="counter"><?= number_format($nb_etudiants, 0, ',', ' ') ?></strong>
      <span class="libelle">Étudiants</span>
    </div>
  </article>
  <article class="stat kpi-card" data-key="filieres" data-target="<?= $nb_filieres ?>" data-suffix="">
    <span class="pastille"><?= icone('couches') ?></span>
    <div>
      <strong class="counter"><?= number_format($nb_filieres, 0, ',', ' ') ?></strong>
      <span class="libelle">Filières</span>
    </div>
  </article>
  <article class="stat kpi-card" data-key="modules" data-target="<?= $nb_modules ?>" data-suffix="">
    <span class="pastille"><?= icone('livre') ?></span>
    <div>
      <strong class="counter"><?= number_format($nb_modules, 0, ',', ' ') ?></strong>
      <span class="libelle">Modules</span>
    </div>
  </article>
  <article class="stat kpi-card" data-key="notes" data-target="<?= $nb_notes ?>" data-suffix="">
    <span class="pastille vert"><?= icone('valide') ?></span>
    <div>
      <strong class="counter"><?= number_format($nb_notes, 0, ',', ' ') ?></strong>
      <span class="libelle">Notes saisies</span>
    </div>
  </article>
  <article class="stat kpi-card" data-key="moyenne_generale" data-target="<?= $moyenne_generale !== null ? $moyenne_generale : 0 ?>" data-suffix="/20" data-decimals="2">
    <span class="pastille orange"><?= icone('medaille') ?></span>
    <div>
      <strong class="counter"><?= number_format((float)($moyenne_generale ?? 0), 2, ',', ' ') ?>/20</strong>
      <span class="libelle">Moyenne générale</span>
    </div>
  </article>
  <article class="stat kpi-card" data-key="taux_reussite_global" data-target="<?= $taux_reussite ?>" data-suffix="%">
    <span class="pastille" style="background:var(--bleu-clair);color:var(--primaire);"><?= icone('graphique') ?></span>
    <div>
      <strong class="counter"><?= (int)$taux_reussite ?>%</strong>
      <span class="libelle">Taux de réussite global</span>
    </div>
  </article>
</div>
