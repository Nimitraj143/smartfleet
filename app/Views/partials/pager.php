<?php // needs: $page, $pages, $query (array of extra GET params)
if ($pages > 1): ?>
<nav class="pager">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <a class="<?= $i === $page ? 'on' : '' ?>" href="?<?= e(http_build_query($query + ['page' => $i])) ?>"><?= $i ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>
