<!-- Bibliothèques -->
<script src="Views/assets/lib/bootstrap/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($avecCarte)): ?>
<!-- Leaflet (carte) + nos fonctions de carte -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<?php if (is_file(__DIR__ . '/../assets/js/carte.js')): ?><script src="Views/assets/js/carte.js"></script><?php endif; ?>
<?php endif; ?>
<!-- Animations, menu, thème, recherche dynamique -->
<script src="Views/assets/js/main.js"></script>
<!-- Contrôle des saisies côté client (doublé par la validation PHP) -->
<script src="Views/assets/js/validation.js"></script>
<?php foreach ($scriptsPage ?? [] as $script): ?>
<script src="Views/assets/js/<?= e($script) ?>.js"></script>
<?php endforeach; ?>
