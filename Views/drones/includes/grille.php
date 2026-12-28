<?php
// Calendrier mensuel. Variables : $moi (0 = admin, voit tout), $pageCalendrier, $lienMission (préfixe de modification)
$mois = is_string($_GET['mois'] ?? null) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $_GET['mois']) ? $_GET['mois'] : date('Y-m');
$premier = new DateTime($mois . '-01');
$parJour = [];
foreach ((new MissionDroneController())->missionsDuMois($mois) as $m) {
    $parJour[$m['date_mission']][] = $m;
}
$nomsMois = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
$precedent = (clone $premier)->modify('-1 month')->format('Y-m');
$suivant = (clone $premier)->modify('+1 month')->format('Y-m');
?>
<div class="cal-tete">
  <a href="<?= $pageCalendrier ?>?mois=<?= $precedent ?>">← Précédent</a>
  <h2><?= $nomsMois[(int) $premier->format('n') - 1] . ' ' . $premier->format('Y') ?></h2>
  <a href="<?= $pageCalendrier ?>?mois=<?= $suivant ?>">Suivant →</a>
</div>
<div class="cal-defile">
  <div class="cal">
    <?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $j) { ?><div class="cal-nom"><?= $j ?></div><?php } ?>
    <?php for ($i = 1; $i < (int) $premier->format('N'); $i++) { ?><div></div><?php } ?>
    <?php for ($jour = 1; $jour <= (int) $premier->format('t'); $jour++) {
        $date = sprintf('%s-%02d', $mois, $jour); ?>
      <div class="cal-jour <?= $date === date('Y-m-d') ? 'aujourdhui' : '' ?>">
        <span><?= $jour ?></span>
        <?php foreach ($parJour[$date] ?? [] as $m) {
            if ($moi === 0 || (int) $m['id_user'] === $moi) { ?>
              <a class="cal-item" href="<?= $lienMission . (int) $m['id_mission'] ?>"><?= e($m['nom_drone'] . ' · ' . $m['zone'] . ($moi === 0 ? ' · ' . $m['prenom'] : '')) ?></a>
            <?php } else { ?>
              <span class="cal-item autre"><?= e($m['nom_drone']) ?> réservé</span>
            <?php }
        } ?>
      </div>
    <?php } ?>
  </div>
</div>
