<?php
/**
 * Un rendez-vous dans une liste de l'espace pro. Variables : $r (ligne rendez_vous + patient), $csrfToken, $retour
 */
$ts = strtotime($r['dateHeure']);
$moisCourts = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$passe = $r['dateHeure'] < date('Y-m-d H:i:s');
$actions = [
    'en_attente' => [['confirme', 'Accepter', 'sn-btn-primary', 'bi-check-lg'], ['refuse', 'Refuser', 'sn-btn-light', 'bi-x-lg']],
    'confirme'   => $passe ? [['termine', 'Terminé', 'sn-btn-primary', 'bi-check2-all']] : [['annule', 'Annuler', 'sn-btn-light', 'bi-x-lg']],
][$r['statut']] ?? [];
$couleurs = ['en_attente' => 'warning', 'confirme' => 'success', 'refuse' => 'danger', 'annule' => 'secondary', 'termine' => 'info'];
?>
<div class="sn-rdv" data-rdv="<?= (int) $r['id'] ?>" data-recherche="<?= e($r['prenom'] . ' ' . $r['nom'] . ' ' . $r['motif'] . ' ' . dateFr($r['dateHeure'])) ?>">
  <div class="sn-rdv-date"><small><?= e($moisCourts[(int) date('n', $ts)]) ?></small><b><?= date('d', $ts) ?></b><small><?= date('H:i', $ts) ?></small></div>
  <div class="flex-grow-1">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <strong><?= e($r['prenom'] . ' ' . $r['nom']) ?></strong>
      <span class="badge rounded-pill text-bg-<?= e($couleurs[$r['statut']] ?? 'secondary') ?>" data-statut><?= e(RendezVous::STATUTS[$r['statut']] ?? $r['statut']) ?></span>
    </div>
    <div class="text-body-secondary small"><?= e($r['motif']) ?> · <i class="bi bi-telephone"></i> <?= e($r['telephone'] ?: 'non renseigné') ?></div>
    <?php if (!empty($r['besoins'])): ?>
      <div class="d-flex flex-wrap gap-1 mt-1">
        <?php foreach ($r['besoins'] as $b): ?><span class="badge rounded-pill sanad-chip"><i class="bi bi-universal-access"></i> <?= e($b) ?></span><?php endforeach; ?>
      </div>
    <?php elseif (!(int) $r['passeportTransmis']): ?>
      <div class="small text-body-secondary mt-1"><i class="bi bi-person-vcard"></i> Passeport non transmis</div>
    <?php endif; ?>
  </div>
  <div class="d-flex flex-wrap gap-2" data-actions>
    <?php foreach ($actions as [$statut, $libelle, $style, $icone]): ?>
      <form action="index.php?page=pro/rdv-statut" method="post" class="js-rdv"<?= $statut === 'annule' ? ' data-confirm="Annuler ce rendez-vous ?"' : '' ?>>
        <?= champCsrf($csrfToken) ?>
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <input type="hidden" name="statut" value="<?= e($statut) ?>">
        <input type="hidden" name="retour" value="<?= e($retour ?? 'rendezvous') ?>">
        <button type="submit" class="sn-btn <?= e($style) ?> sn-btn-sm"><i class="bi <?= e($icone) ?>"></i> <?= e($libelle) ?></button>
      </form>
    <?php endforeach; ?>
  </div>
</div>
