<?php
// Barre de pagination. Variable attendue : $data (retour de Paginator::fetch).
if ($data['pages'] > 1):
    $page = $data['page'];
    $pages = $data['pages'];
    // Fenêtre de pages autour de la page courante
    $debut = max(1, $page - 2);
    $fin = min($pages, $page + 2);
?>
<nav aria-label="Pagination">
  <ul class="pagination justify-content-center flex-wrap">
    <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
      <a class="page-link" href="<?= e(query_with(['page' => $page - 1])) ?>" <?= $page <= 1 ? 'tabindex="-1" aria-disabled="true"' : '' ?>>Précédent</a>
    </li>
    <?php if ($debut > 1): ?>
      <li class="page-item"><a class="page-link" href="<?= e(query_with(['page' => 1])) ?>">1</a></li>
      <?php if ($debut > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
    <?php endif; ?>
    <?php for ($i = $debut; $i <= $fin; $i++): ?>
      <li class="page-item<?= $i === $page ? ' active' : '' ?>">
        <a class="page-link" href="<?= e(query_with(['page' => $i])) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
      </li>
    <?php endfor; ?>
    <?php if ($fin < $pages): ?>
      <?php if ($fin < $pages - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
      <li class="page-item"><a class="page-link" href="<?= e(query_with(['page' => $pages])) ?>"><?= $pages ?></a></li>
    <?php endif; ?>
    <li class="page-item<?= $page >= $pages ? ' disabled' : '' ?>">
      <a class="page-link" href="<?= e(query_with(['page' => $page + 1])) ?>" <?= $page >= $pages ? 'tabindex="-1" aria-disabled="true"' : '' ?>>Suivant</a>
    </li>
  </ul>
</nav>
<?php endif; ?>
