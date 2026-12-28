<?php // Bouton + fenêtre de description. Variable attendue : $d (un drone)
if ((string) $d['description'] !== '') { ?>
  <button type="button" class="voir-description" data-fenetre="desc-<?= (int) $d['id_drone'] ?>">Voir la description</button>
  <dialog class="fenetre-drone" id="desc-<?= (int) $d['id_drone'] ?>" aria-label="Description de <?= e($d['nom_drone']) ?>">
    <h2><?= e($d['nom_drone']) ?></h2>
    <p><?= nl2br(e($d['description'])) ?></p>
    <form method="dialog"><button type="submit">Fermer</button></form>
  </dialog>
<?php } ?>
