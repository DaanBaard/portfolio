<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
require_login();
check_csrf();

$do   = (string) ($_POST['do'] ?? '');
$type = (string) ($_POST['type'] ?? '');
$id   = (int) ($_POST['id'] ?? 0);

if (!in_array($type, ['section', 'item'], true) || $id <= 0) {
    redirect('index.php');
}
$table = $type === 'section' ? 'sections' : 'items';
$row = $type === 'section' ? section($id) : item($id);
if (!$row) {
    flash('Dat onderdeel bestaat niet (meer).', 'error');
    redirect('index.php');
}

if ($do === 'toggle') {
    db()->prepare("UPDATE {$table} SET visible = 1 - visible WHERE id = ?")->execute([$id]);
    flash('"' . $row['title'] . '" is nu ' . ($row['visible'] ? 'verborgen.' : 'zichtbaar.'));
}

if ($do === 'move') {
    $dir = ($_POST['dir'] ?? '') === 'up' ? -1 : 1;
    $siblings = $type === 'section'
        ? array_column(sections(false), 'id')
        : array_column(items_for((int) $row['section_id'], false), 'id');
    $pos = array_search($id, array_map('intval', $siblings), true);
    $swap = $pos === false ? false : $pos + $dir;
    if ($swap !== false && isset($siblings[$swap])) {
        [$siblings[$pos], $siblings[$swap]] = [$siblings[$swap], $siblings[$pos]];
        $pdo = db();
        $pdo->beginTransaction();
        $st = $pdo->prepare("UPDATE {$table} SET sort = ? WHERE id = ?");
        foreach (array_values($siblings) as $i => $sid) {
            $st->execute([($i + 1) * 10, (int) $sid]);
        }
        $pdo->commit();
    }
}

redirect('index.php');
