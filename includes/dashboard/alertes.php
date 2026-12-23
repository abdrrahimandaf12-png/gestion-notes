<?php
$alertes = $d['alertes'];
$estAdmin = $d['est_admin'];
?>
<!-- ===== ALERTES + ACTIONS RAPIDES ===== -->
<div class="grille-2" style="margin-top:24px;">
  <section class="panneau">
    <div class="panneau-titre">
      <h2>Alertes — notes manquantes</h2>
      <span class="compteur"><?= count($alertes) ?></span>
    </div>
    <?php if ($alertes): ?>
      <ul class="repartition alertes-list">
      <?php foreach (array_slice($alertes, 0, 50) as $a): ?>
        <li>
          <div class="ligne">
            <span><a href="<?= url('notes/saisie.php') ?>"><?= e($a['nom']) ?> — <?= e($a['module']) ?></a></span>
            <b class="badge ko">!</b>
          </div>
        </li>
      <?php endforeach; ?>
      </ul>
      <?php if (count($alertes) > 50): ?><p class="aide">Et <?= count($alertes) - 50 ?> autre(s) alerte(s). <a href="<?= url('notes/saisie.php') ?>">Voir tout</a></p><?php endif; ?>
    <?php else: ?>
      <div class="empty-state-inline" style="padding:24px;text-align:center;">
        <?= icone('valide') ?><br><strong style="color:var(--vert);">Aucune note manquante</strong><br><span class="aide">Tous les étudiants ont au moins une note par module.</span>
      </div>
    <?php endif; ?>
  </section>

  <section class="panneau">
    <div class="panneau-titre"><h2>Actions rapides</h2></div>
    <div class="raccourcis" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;">
      <a class="btn" href="<?= url('notes/saisie.php') ?>" style="justify-content:center;"><?= icone('crayon') ?> Saisir des notes</a>
      <a class="btn gris" href="<?= url('etudiants/liste.php') ?>" style="justify-content:center;"><?= icone('users') ?> Étudiants</a>
      <a class="btn gris" href="<?= url('absences/liste.php') ?>" style="justify-content:center;"><?= icone('fichier') ?> Absences</a>
      <a class="btn gris" href="<?= url('releve.php') ?>" style="justify-content:center;"><?= icone('fichier') ?> Relevés</a>
      <?php if ($estAdmin): ?>
        <a class="btn" href="<?= url('etudiants/ajouter.php') ?>" style="justify-content:center;"><?= icone('plus') ?> Ajouter étudiant</a>
        <a class="btn gris" href="<?= url('utilisateurs/liste.php') ?>" style="justify-content:center;"><?= icone('bouclier') ?> Utilisateurs</a>
        <a class="btn gris" href="<?= url('filieres/liste.php') ?>" style="justify-content:center;"><?= icone('couches') ?> Filières</a>
        <a class="btn gris" href="<?= url('modules/liste.php') ?>" style="justify-content:center;"><?= icone('livre') ?> Modules</a>
      <?php endif; ?>
    </div>
  </section>
</div>