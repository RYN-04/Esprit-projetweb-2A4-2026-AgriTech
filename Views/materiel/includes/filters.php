<?php
// Barre de recherche / filtres / tri de la liste du matériel (agriculteur et admin).
// Variables attendues : $filters, $categories, $sort, $dir, $action (page cible) ; optionnel : $ownersFilter (admin)
$ownersFilter = $ownersFilter ?? null;
$currentOrder = $sort !== '' ? $sort . '-' . $dir : '';
$hasFilters = $currentOrder !== '';
foreach (['q', 'id_categorie', 'etat', 'id_user', 'mode_offre', 'stock', 'stock_min', 'stock_max', 'archive'] as $key) {
    $hasFilters = $hasFilters || $filters[$key] !== '';
}
?>
<form method="get" action="<?= e($action) ?>" class="mat-filters" novalidate data-materiel-form="filtre" role="search">
  <label class="mat-filter-search">
    <span class="mat-sr">Rechercher</span>
    <span class="mat-input-icon"><?= matIcon('search') ?>
      <input type="search" name="q" maxlength="150" placeholder="Rechercher un matériel…" value="<?= e($filters['q']) ?>">
    </span>
  </label>
  <label>Catégorie
    <select name="id_categorie" data-searchable="Rechercher…">
      <option value="">Toutes</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int) $c['id_categorie'] ?>" <?= $filters['id_categorie'] === (string) $c['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom_categorie']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>État
    <select name="etat">
      <option value="">Tous</option>
      <?php foreach (MaterielController::ETATS as $etat): ?>
        <option value="<?= e($etat) ?>" <?= $filters['etat'] === $etat ? 'selected' : '' ?>><?= e($etat) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Mode
    <select name="mode_offre">
      <option value="">Tous</option>
      <?php foreach (MaterielController::MODES as $mode => $label): ?>
        <option value="<?= e($mode) ?>" <?= $filters['mode_offre'] === $mode ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Stock
    <select name="stock">
      <option value="">Tous</option>
      <option value="ok" <?= $filters['stock'] === 'ok' ? 'selected' : '' ?>>Disponible (au-dessus du seuil)</option>
      <option value="bas" <?= $filters['stock'] === 'bas' ? 'selected' : '' ?>>Stock bas (≤ seuil)</option>
      <option value="rupture" <?= $filters['stock'] === 'rupture' ? 'selected' : '' ?>>Rupture (0)</option>
    </select>
  </label>
  <fieldset class="mat-range">
    <legend>Nombre en stock</legend>
    <label><span class="mat-sr">Minimum</span>
      <input type="number" name="stock_min" min="0" max="<?= MaterielController::QUANTITE_MAX ?>" step="1" placeholder="min" value="<?= e($filters['stock_min']) ?>">
    </label>
    <span aria-hidden="true">–</span>
    <label><span class="mat-sr">Maximum</span>
      <input type="number" name="stock_max" min="0" max="<?= MaterielController::QUANTITE_MAX ?>" step="1" placeholder="max" value="<?= e($filters['stock_max']) ?>">
    </label>
  </fieldset>
  <?php if ($ownersFilter !== null): ?>
    <label>Propriétaire
      <select name="id_user" data-searchable="Rechercher…">
        <option value="">Tous</option>
        <?php foreach ($ownersFilter as $o): ?>
          <option value="<?= (int) $o['id_user'] ?>" <?= $filters['id_user'] === (string) $o['id_user'] ? 'selected' : '' ?>><?= e($o['prenom'] . ' ' . $o['nom']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  <?php endif; ?>
  <label>Afficher
    <select name="archive">
      <option value="">Actives</option>
      <option value="1" <?= $filters['archive'] === '1' ? 'selected' : '' ?>>Archivées</option>
    </select>
  </label>
  <label>Trier par
    <select name="ordre">
      <option value="">Par défaut</option>
      <?php foreach (matSortChoices($ownersFilter !== null) as $value => $label): ?>
        <option value="<?= e($value) ?>" <?= $currentOrder === $value ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <div class="mat-filter-buttons">
    <button type="submit">Filtrer</button>
    <?php if ($hasFilters): ?><a class="reset" href="<?= e($action) ?>">Réinitialiser</a><?php endif; ?>
  </div>
</form>
