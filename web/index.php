<?php
declare(strict_types=1);

session_start();

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli(
        getenv('DB_HOST') ?: 'db',
        getenv('DB_USER') ?: '',
        getenv('DB_PASSWORD') ?: '',
        getenv('DB_NAME') ?: ''
    );
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    exit('Database is unavailable. Check the web container logs.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(400);
        exit('Invalid form token. Reload the page and try again.');
    }

    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    try {
        if ($action === 'create' || $action === 'update') {
            $titleInput = $_POST['title'] ?? '';
            $descriptionInput = $_POST['description'] ?? '';
            if (!is_string($titleInput) || !is_string($descriptionInput)) {
                throw new InvalidArgumentException('Title and description must be text.');
            }
            $title = trim($titleInput);
            $description = trim($descriptionInput);
            $titleLength = preg_match_all('/./us', $title, $matches);

            if ($titleLength === false || $title === '' || $titleLength > 150) {
                throw new InvalidArgumentException('Title is required and must be 150 characters or fewer.');
            }

            if ($action === 'create') {
                $statement = $db->prepare('INSERT INTO items (title, description) VALUES (?, ?)');
                $statement->bind_param('ss', $title, $description);
                $statement->execute();
                $message = 'Item created.';
            } elseif ($id !== false) {
                $statement = $db->prepare('UPDATE items SET title = ?, description = ? WHERE id = ?');
                $statement->bind_param('ssi', $title, $description, $id);
                $statement->execute();
                $message = 'Item updated.';
            } else {
                throw new InvalidArgumentException('A valid item ID is required.');
            }
        } elseif ($action === 'delete' && $id !== false) {
            $statement = $db->prepare('DELETE FROM items WHERE id = ?');
            $statement->bind_param('i', $id);
            $statement->execute();
            $message = 'Item deleted.';
        } else {
            throw new InvalidArgumentException('Unknown action or invalid item ID.');
        }
    } catch (InvalidArgumentException $exception) {
        http_response_code(400);
        $message = $exception->getMessage();
    } catch (mysqli_sql_exception $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        $message = 'The database operation failed. Check the web container logs.';
    }
}

$result = $db->query('SELECT id, title, description, created_at FROM items ORDER BY id DESC');
$items = $result->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Items CRUD</title>
    <style>
        body { font: 16px/1.5 system-ui, sans-serif; margin: 2rem auto; max-width: 900px; padding: 0 1rem; }
        input, textarea, button { font: inherit; margin: .25rem 0; padding: .5rem; }
        input[type="text"], textarea { box-sizing: border-box; width: 100%; }
        textarea { min-height: 4rem; }
        article { border-top: 1px solid #ccc; padding: 1rem 0; }
        .message { background: #eef; padding: .75rem; }
        form { margin: .5rem 0; }
        .inline { display: inline; }
    </style>
</head>
<body>
    <h1>Items</h1>
    <?php if ($message !== ''): ?>
        <p class="message"><?= escape($message) ?></p>
    <?php endif; ?>

    <h2>Create item</h2>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="action" value="create">
        <label>Title <input type="text" name="title" maxlength="150" required></label>
        <label>Description <textarea name="description"></textarea></label>
        <button type="submit">Create</button>
    </form>

    <h2>Saved items</h2>
    <?php if ($items === []): ?>
        <p>No items yet.</p>
    <?php endif; ?>
    <?php foreach ($items as $item): ?>
        <article>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                <label>Title <input type="text" name="title" maxlength="150" value="<?= escape($item['title']) ?>" required></label>
                <label>Description <textarea name="description"><?= escape($item['description']) ?></textarea></label>
                <small>Created <?= escape($item['created_at']) ?></small><br>
                <button type="submit">Save changes</button>
            </form>
            <form method="post" class="inline" onsubmit="return confirm('Delete this item?')">
                <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                <button type="submit">Delete</button>
            </form>
        </article>
    <?php endforeach; ?>
</body>
</html>
