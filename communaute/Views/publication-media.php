<?php $urlMedia = (!empty($dansAdmin) ? '../frontoffice/' : '') . 'index.php?page=media-publication&id=' . (int) $idMedia; ?>
<?php if ($typeMedia === 'photo'): ?>
  <img class="sanad-media-photo" src="<?= e($urlMedia) ?>" alt="Photo jointe à la publication" loading="lazy">
<?php elseif ($typeMedia === 'vocal'): ?>
  <audio class="sanad-media-audio" src="<?= e($urlMedia) ?>" controls preload="none" aria-label="Écouter le message vocal"></audio>
<?php endif; ?>
