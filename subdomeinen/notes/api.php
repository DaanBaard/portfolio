<?php
require __DIR__ . '/includes/db.php';
header('Content-Type: application/json; charset=utf-8');
require_login();
ensure_pages_schema();

$userId = current_user_id();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method !== 'GET') {
    csrf_check();
}

function clean_items($items): array
{
    if (!is_array($items)) return [];
    $out = [];
    foreach (array_slice($items, 0, 200) as $item) {
        $out[] = [
            'text'    => mb_substr((string)($item['text'] ?? ''), 0, 500),
            'checked' => !empty($item['checked']),
        ];
    }
    return $out;
}

/** Controleert dat een page_id echt van de ingelogde gebruiker is. */
function valid_page_id(int $userId, int $pageId): bool
{
    $stmt = db()->prepare('SELECT id FROM pages WHERE id = ? AND user_id = ?');
    $stmt->execute([$pageId, $userId]);
    return (bool) $stmt->fetch();
}

switch ($action) {

    case 'list_pages': {
        $stmt = db()->prepare('SELECT id, name FROM pages WHERE user_id = ? ORDER BY sort_order ASC, id ASC');
        $stmt->execute([$userId]);
        echo json_encode(['pages' => $stmt->fetchAll()]);
        break;
    }

    case 'create_page': {
        $name = mb_substr(trim((string)(json_input()['name'] ?? '')), 0, 100);
        if ($name === '') $name = 'Nieuwe pagina';
        $stmt = db()->prepare('SELECT COALESCE(MAX(sort_order), -1) AS m FROM pages WHERE user_id = ?');
        $stmt->execute([$userId]);
        $nextOrder = (int) $stmt->fetch()['m'] + 1;

        db()->prepare('INSERT INTO pages (user_id, name, sort_order) VALUES (?, ?, ?)')
            ->execute([$userId, $name, $nextOrder]);
        echo json_encode(['id' => (int) db()->lastInsertId(), 'name' => $name]);
        break;
    }

    case 'rename_page': {
        $data = json_input();
        $id = (int) ($data['id'] ?? 0);
        $name = mb_substr(trim((string) ($data['name'] ?? '')), 0, 100);
        if ($name === '') {
            echo json_encode(['error' => 'Naam mag niet leeg zijn.']);
            break;
        }
        db()->prepare('UPDATE pages SET name = ? WHERE id = ? AND user_id = ?')
            ->execute([$name, $id, $userId]);
        echo json_encode(['ok' => true]);
        break;
    }

    case 'delete_page': {
        $id = (int) (json_input()['id'] ?? 0);
        $stmt = db()->prepare('SELECT COUNT(*) AS c FROM pages WHERE user_id = ?');
        $stmt->execute([$userId]);
        $total = (int) $stmt->fetch()['c'];

        if ($total <= 1) {
            echo json_encode(['error' => 'Je kunt de laatste pagina niet verwijderen.']);
            break;
        }

        // Notities van deze pagina verhuizen naar een andere pagina van
        // dezelfde gebruiker, zodat er nooit notities kwijtraken.
        $fallback = db()->prepare(
            'SELECT id FROM pages WHERE user_id = ? AND id != ? ORDER BY sort_order ASC, id ASC LIMIT 1'
        );
        $fallback->execute([$userId, $id]);
        $fallbackId = $fallback->fetch();

        if ($fallbackId) {
            db()->prepare('UPDATE notes SET page_id = ? WHERE page_id = ? AND user_id = ?')
                ->execute([$fallbackId['id'], $id, $userId]);
        }
        db()->prepare('DELETE FROM pages WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
        echo json_encode(['ok' => true, 'fallbackPageId' => $fallbackId ? (int) $fallbackId['id'] : null]);
        break;
    }

    case 'list': {
        $archived = isset($_GET['archived']) ? 1 : 0;
        $pageId = isset($_GET['page_id']) ? (int) $_GET['page_id'] : ensure_user_has_default_page($userId);
        if (!valid_page_id($userId, $pageId)) {
            $pageId = ensure_user_has_default_page($userId);
        }

        $stmt = db()->prepare(
            'SELECT id, title, content, type, items, color, pinned, archived, created_at, updated_at
             FROM notes WHERE user_id = ? AND page_id = ? AND archived = ?
             ORDER BY pinned DESC, updated_at DESC'
        );
        $stmt->execute([$userId, $pageId, $archived]);
        $notes = $stmt->fetchAll();

        $attachmentsByNote = [];
        if ($notes) {
            $ids = array_column($notes, 'id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $attStmt = db()->prepare(
                "SELECT id, note_id, original_name, mime_type, size FROM attachments
                 WHERE user_id = ? AND note_id IN ($placeholders) ORDER BY id ASC"
            );
            $attStmt->execute([$userId, ...$ids]);
            foreach ($attStmt->fetchAll() as $att) {
                $attachmentsByNote[$att['note_id']][] = $att;
            }
        }

        foreach ($notes as &$n) {
            $n['items'] = $n['items'] ? json_decode($n['items'], true) : [];
            $n['pinned'] = (bool)$n['pinned'];
            $n['archived'] = (bool)$n['archived'];
            $n['attachments'] = $attachmentsByNote[$n['id']] ?? [];
        }
        echo json_encode(['notes' => $notes, 'pageId' => $pageId]);
        break;
    }

    case 'create': {
        $data  = json_input();
        $type  = in_array($data['type'] ?? '', ['text', 'list'], true) ? $data['type'] : 'text';
        $color = in_array($data['color'] ?? '', NOTE_COLORS, true) ? $data['color'] : 'default';
        $title = mb_substr(trim((string)($data['title'] ?? '')), 0, 200);
        $content = $type === 'text' ? mb_substr((string)($data['content'] ?? ''), 0, 20000) : null;
        $items = $type === 'list' ? json_encode(clean_items($data['items'] ?? [])) : null;

        $pageId = isset($data['page_id']) ? (int) $data['page_id'] : 0;
        if (!valid_page_id($userId, $pageId)) {
            $pageId = ensure_user_has_default_page($userId);
        }

        if ($title === '' && empty($content) && empty($data['items'])) {
            echo json_encode(['error' => 'Lege notitie wordt niet opgeslagen.']);
            break;
        }

        $stmt = db()->prepare(
            'INSERT INTO notes (user_id, page_id, title, content, type, items, color) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $pageId, $title, $content, $type, $items, $color]);
        echo json_encode(['id' => (int)db()->lastInsertId()]);
        break;
    }

    case 'update': {
        $data = json_input();
        $id = (int)($data['id'] ?? 0);
        $type  = in_array($data['type'] ?? '', ['text', 'list'], true) ? $data['type'] : 'text';
        $color = in_array($data['color'] ?? '', NOTE_COLORS, true) ? $data['color'] : 'default';
        $title = mb_substr(trim((string)($data['title'] ?? '')), 0, 200);
        $content = $type === 'text' ? mb_substr((string)($data['content'] ?? ''), 0, 20000) : null;
        $items = $type === 'list' ? json_encode(clean_items($data['items'] ?? [])) : null;

        $stmt = db()->prepare(
            'UPDATE notes SET title = ?, content = ?, type = ?, items = ?, color = ?
             WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([$title, $content, $type, $items, $color, $id, $userId]);
        echo json_encode(['ok' => true]);
        break;
    }

    case 'toggle_item': {
        $data = json_input();
        $id = (int)($data['id'] ?? 0);
        $index = (int)($data['index'] ?? -1);

        $stmt = db()->prepare('SELECT items FROM notes WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch();
        if (!$row) { echo json_encode(['error' => 'Niet gevonden.']); break; }

        $items = $row['items'] ? json_decode($row['items'], true) : [];
        if (isset($items[$index])) {
            $items[$index]['checked'] = !$items[$index]['checked'];
        }
        db()->prepare('UPDATE notes SET items = ? WHERE id = ? AND user_id = ?')
            ->execute([json_encode($items), $id, $userId]);
        echo json_encode(['ok' => true]);
        break;
    }

    case 'toggle_pin': {
        $id = (int)(json_input()['id'] ?? 0);
        db()->prepare('UPDATE notes SET pinned = NOT pinned WHERE id = ? AND user_id = ?')
            ->execute([$id, $userId]);
        echo json_encode(['ok' => true]);
        break;
    }

    case 'toggle_archive': {
        $id = (int)(json_input()['id'] ?? 0);
        db()->prepare('UPDATE notes SET archived = NOT archived, pinned = 0 WHERE id = ? AND user_id = ?')
            ->execute([$id, $userId]);
        echo json_encode(['ok' => true]);
        break;
    }

    case 'delete': {
        $id = (int)(json_input()['id'] ?? 0);

        // Bijbehorende bestanden van schijf verwijderen (DB-rijen vallen
        // vanzelf weg via ON DELETE CASCADE op de foreign key).
        $stmt = db()->prepare('SELECT stored_name FROM attachments WHERE note_id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        $dir = uploads_dir($userId);
        foreach ($stmt->fetchAll() as $att) {
            $path = $dir . '/' . $att['stored_name'];
            if (is_file($path)) unlink($path);
        }

        db()->prepare('DELETE FROM notes WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
        echo json_encode(['ok' => true]);
        break;
    }

    case 'delete_attachment': {
        $id = (int)(json_input()['id'] ?? 0);
        $stmt = db()->prepare('SELECT * FROM attachments WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        $att = $stmt->fetch();
        if ($att) {
            $path = uploads_dir($userId) . '/' . $att['stored_name'];
            if (is_file($path)) unlink($path);
            db()->prepare('DELETE FROM attachments WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
        }
        echo json_encode(['ok' => true]);
        break;
    }

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Onbekende actie.']);
}
