<?php
// Boutons « Exporter en PDF / Excel » d'une page admin du module. Variable attendue : $exportQuoi
// ('annonces' | 'categories' | 'commandes'). Les filtres et le tri de l'adresse actuelle sont transmis,
// pour que le fichier contienne exactement la liste affichée.
$exportBase = ['quoi' => $exportQuoi];
foreach ($_GET as $key => $value) {
    if (is_string($value) && $value !== '' && !in_array($key, ['quoi', 'format', 'ok', 'erreur'], true)) {
        $exportBase[$key] = $value;
    }
}
?>
<div class="mat-export" role="group" aria-label="Exporter la liste">
  <span class="mat-export-label">Exporter</span>
  <a class="button outline" href="export.php?<?= e(http_build_query($exportBase + ['format' => 'pdf'])) ?>" title="Télécharger la liste affichée en PDF"><?= matIcon('pdf') ?>PDF</a>
  <a class="button outline" href="export.php?<?= e(http_build_query($exportBase + ['format' => 'xlsx'])) ?>" title="Télécharger la liste affichée en Excel (.xlsx)"><?= matIcon('sheet') ?>Excel</a>
</div>
