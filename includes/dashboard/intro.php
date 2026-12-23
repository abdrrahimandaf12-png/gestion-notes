<?php
$prenom = $d['prenom'];
?>
<div class="page-intro">
  <h1>Tableau de bord</h1>
  <p>École Supérieure de Technologie — Dakhla · Bonjour <?= e($prenom) ?></p>
  <div class="page-intro-meta">
    <span class="badge neutre" id="last-update">Dernière MAJ : —</span>
    <span class="badge neutre" id="auto-refresh" style="cursor:pointer;" title="Cliquer pour activer/désactiver l'auto-rafraîchissement (30s)">
      <?= icone('actualiser') ?> Auto : <span id="auto-status">ON</span>
    </span>
  </div>
</div>