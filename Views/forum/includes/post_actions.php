<?php
// Barre d'une publication : résumé des réactions + nombre de commentaires, boutons de réaction,
// « Commenter » et « Partager » (comme Facebook). Partagée par forum.php et publication.php.
// Variables attendues : $p (ligne de publication), $reactions (ReactionController::summaryFor), $retour ('forum' | 'publication')
$idPub = (int) $p['id_publication'];
$r = $reactions[$idPub] ?? ['counts' => [], 'total' => 0, 'mine' => null];
$nbCom = (int) $p['nb_commentaires'];
$shareUrl = forumShareUrl($idPub);
$shareText = 'Forum AgriTech : ' . forumExcerpt($p['contenu'], 80);

arsort($r['counts']); // le type le plus fréquent d'abord
$detail = [];
foreach ($r['counts'] as $type => $n) {
    $detail[] = ReactionController::TYPES[$type][1] . ' : ' . $n;
}
?>
<div class="forum-meta">
  <span class="forum-reactions-summary" title="<?= e(implode(' · ', $detail)) ?>">
    <?php if ($r['total'] > 0): ?>
      <?php foreach (array_keys($r['counts']) as $type): ?><span><?= ReactionController::TYPES[$type][0] ?></span><?php endforeach; ?>
      <strong><?= (int) $r['total'] ?></strong>
    <?php else: ?>
      <small>Aucune réaction</small>
    <?php endif; ?>
  </span>
  <a class="forum-link" href="publication.php?id=<?= $idPub ?>#commentaires"><?= $nbCom ?> commentaire<?= $nbCom > 1 ? 's' : '' ?></a>
</div>

<div class="forum-actionbar">
  <form method="post" action="reaction.php" class="forum-react-form">
    <?= csrfField() ?>
    <input type="hidden" name="id_publication" value="<?= $idPub ?>">
    <input type="hidden" name="retour" value="<?= e($retour) ?>">
    <?php foreach (ReactionController::TYPES as $type => [$emoji, $label]): ?>
      <button type="submit" name="type" value="<?= e($type) ?>" class="forum-react<?= $r['mine'] === $type ? ' active' : '' ?>"
              title="<?= e($label) ?>" aria-label="<?= e($label) ?>" aria-pressed="<?= $r['mine'] === $type ? 'true' : 'false' ?>"><?= $emoji ?></button>
    <?php endforeach; ?>
  </form>

  <a class="forum-act" href="publication.php?id=<?= $idPub ?>#commentaires">💬 Commenter</a>

  <details class="forum-share">
    <summary class="forum-act">↗ Partager</summary>
    <div class="forum-share-menu">
      <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($shareUrl) ?>" target="_blank" rel="noopener noreferrer">Facebook</a>
      <a href="https://wa.me/?text=<?= urlencode($shareText . ' ' . $shareUrl) ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
      <a href="mailto:?subject=<?= rawurlencode('Forum AgriTech') ?>&amp;body=<?= rawurlencode($shareText . "\n" . $shareUrl) ?>">E-mail</a>
      <button type="button" data-copy="<?= e($shareUrl) ?>">Copier le lien</button>
    </div>
  </details>
</div>
