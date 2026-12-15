<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
require_login();

$posts = db()->query('SELECT id, slug, title, status, published_at, updated_at FROM posts ORDER BY published_at DESC, id DESC')->fetchAll();
$now = now_local();

admin_head('Blog');
?>
<p class="lead">Schrijf hier je artikelen. Je kunt tekst rechtstreeks uit Word of Google Docs plakken; koppen, vet, schuin, lijsten, links en afbeeldingen gaan mee.</p>
<p class="actions">
  <a class="btn btn-primary" href="artikel.php">+ Nieuw artikel</a>
  <a class="btn" href="../blog/" target="_blank" rel="noopener">Bekijk blog ↗</a>
</p>

<?php if (!$posts): ?>
  <p class="panel">Nog geen artikelen. Begin met de knop hierboven.</p>
<?php else: ?>
<section class="panel">
  <table class="list">
    <thead><tr><th>Titel</th><th>Status</th><th>Datum</th><th><span class="sr">Acties</span></th></tr></thead>
    <tbody>
    <?php foreach ($posts as $p):
        $scheduled = $p['status'] === 'gepubliceerd' && $p['published_at'] > $now; ?>
      <tr<?= $p['status'] === 'concept' ? ' class="is-draft"' : '' ?>>
        <td><a href="artikel.php?id=<?= (int) $p['id'] ?>"><b><?= e($p['title']) ?></b></a></td>
        <td><span class="badge<?= $p['status'] === 'gepubliceerd' && !$scheduled ? ' badge-live' : '' ?>"><?= $scheduled ? 'gepland' : e($p['status']) ?></span></td>
        <td class="mono"><?= e(nl_date($p['published_at'])) ?></td>
        <td class="cell-actions"><div class="actions">
          <a class="btn btn-small" href="artikel.php?id=<?= (int) $p['id'] ?>">Bewerken</a>
          <?php if ($p['status'] === 'gepubliceerd' && !$scheduled): ?>
            <a class="btn btn-small" href="../blog/<?= e(rawurlencode($p['slug'])) ?>" target="_blank" rel="noopener">Bekijk ↗</a>
          <?php else: ?>
            <a class="btn btn-small" href="voorbeeld.php?id=<?= (int) $p['id'] ?>" target="_blank" rel="noopener">Voorbeeld ↗</a>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif;
admin_foot();
