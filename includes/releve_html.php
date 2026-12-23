<?php
/**
 * releve_html.php — rendu HTML du relevé, partagé entre l'écran et l'export PDF.
 * Variables attendues : $etudiant, $semestres, $releves, $moyenne, $mention,
 *                       $decision, $rang, $total_etudiants, $pdf
 */
?>
<div class="releve">
  <?php if (empty($pdf)): ?>
    <img class="releve-bandeau" src="<?= url('assets/img/est-entete.webp') ?>" alt="École Supérieure de Technologie — Dakhla">
  <?php endif; ?>
  <div class="releve-entete">
    <div>
      <h1><?=   e($etudiant['nom'] . ' ' . $etudiant['prenom']) ?></h1>
      <p>CNE <?= e($etudiant['cne']) ?> · Filière <?= e($etudiant['filiere']) ?> (<?= $etudiant['type'] === 'BACHELOR' ? 'Bachelor' : 'DUT' ?>)
        <?php if (!empty($etudiant['date_naissance']) && $etudiant['date_naissance'] !== '0000-00-00'): ?>
          <?php $tsNaissance = strtotime($etudiant['date_naissance']); ?>
          <?php if ($tsNaissance !== false): ?> · Né(e) le <?= e(date('d/m/Y', $tsNaissance)) ?><?php endif; ?>
        <?php endif; ?></p>
    </div>
    <div class="releve-ecole">Relevé de notes<small>École Supérieure de Technologie — Dakhla</small></div>
  </div>

  <div class="cartes">
    <div class="stat"><div><strong><?= $moyenne !== null ? number_format((float)$moyenne, 2, ',', ' ') : '—' ?></strong><span class="libelle">Moyenne générale / 20</span></div></div>
    <div class="stat"><div><strong><?= $mention !== '' ? e($mention) : '—' ?></strong><span class="libelle">Mention</span></div></div>
    <div class="stat"><div><strong><?= $rang ? $rang . ' / ' . $total_etudiants : '—' ?></strong><span class="libelle">Rang dans la filière</span></div></div>
    <div class="stat"><div><span class="badge <?= classe_decision($decision) ?>"><?= e($decision) ?></span><br><span class="libelle">Décision</span></div></div>
  </div>

  <?php foreach ($semestres as $s): ?>
    <?php $r = $releves[$s] ?? ['moyenne' => null, 'lignes' => []]; ?>
    <?php $moy = $r['moyenne']; ?>
    <?php $mentionSemestre = mention($moy) ?: '—'; ?>
    <h2 class="semestre-titre">Semestre <?= e($s) ?>
      <small>— moyenne <?= $moy !== null ? number_format((float)$moy, 2, ',', ' ') . ' / 20' : '—' ?> · <?= e($mentionSemestre) ?></small>
    </h2>
    <div class="tableau-scroll">
    <table>
      <thead><tr><th>Module</th><th class="num">Coef.</th><th class="num">Normale</th><th class="num">Rattrapage</th><th class="num">Retenue</th><th>Résultat</th></tr></thead>
      <tbody>
      <?php foreach ($r['lignes'] as $l): ?>
        <tr>
          <td><?= e($l['nom']) ?></td>
          <td class="num"><?= e(str_replace('.', ',', (string)($l['coefficient'] + 0))) ?></td>
          <td class="num"><?= $l['normale'] !== null ? number_format((float)$l['normale'], 2, ',', ' ') : '—' ?></td>
          <td class="num"><?= $l['rattrapage'] !== null ? number_format((float)$l['rattrapage'], 2, ',', ' ') : '—' ?></td>
          <td class="num"><strong><?= $l['retenue'] !== null ? number_format((float)$l['retenue'], 2, ',', ' ') : '—' ?></strong></td>
          <td><?php if ($l['retenue'] === null): ?>—<?php else: ?><span class="badge <?= $l['valide'] ? 'ok' : 'ko' ?>"><?= $l['valide'] ? 'Validé' : 'Non validé' ?></span><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$r['lignes']): ?><tr><td colspan="6">Aucun module pour cette filière.</td></tr><?php endif; ?>
      </tbody>
      <tfoot>
        <tr><th colspan="4">Moyenne du semestre <?= e($s) ?></th>
            <th class="num"><?= $moy !== null ? number_format((float)$moy, 2, ',', ' ') : '—' ?> / 20</th>
            <th><?= e($mentionSemestre) ?></th></tr>
      </tfoot>
    </table>
    </div>
  <?php endforeach; ?>

  <p class="aide">Note retenue = meilleure note entre la session normale et le rattrapage. Moyenne générale pondérée par les coefficients.</p>
</div>
