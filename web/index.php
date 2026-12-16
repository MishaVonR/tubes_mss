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

$message = is_string($_SESSION['flash_message'] ?? null) ? $_SESSION['flash_message'] : '';
unset($_SESSION['flash_message']);
$redirectAfterPost = false;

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
                $redirectAfterPost = true;
            } elseif ($id !== false) {
                $statement = $db->prepare('UPDATE items SET title = ?, description = ? WHERE id = ?');
                $statement->bind_param('ssi', $title, $description, $id);
                $statement->execute();
                $message = 'Item updated.';
                $redirectAfterPost = true;
            } else {
                throw new InvalidArgumentException('A valid item ID is required.');
            }
        } elseif ($action === 'delete' && $id !== false) {
            $statement = $db->prepare('DELETE FROM items WHERE id = ?');
            $statement->bind_param('i', $id);
            $statement->execute();
            $message = 'Item deleted.';
            $redirectAfterPost = true;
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

if ($redirectAfterPost) {
    $_SESSION['flash_message'] = $message;
    header('Location: /', true, 303);
    exit;
}

$result = $db->query('SELECT id, title, description, created_at FROM items ORDER BY id DESC');
$items = $result->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111a2e">
    <title>Items · Tubes</title>
    <style>
        :root {
            color-scheme: light;
            --ink: #17243b;
            --muted: #718097;
            --line: #e6ebf2;
            --surface: #fff;
            --canvas: #f3f6fb;
            --blue: #4169e1;
            --blue-dark: #3156c6;
            --red: #bd4754;
            --red-soft: #fff0f1;
            --green: #16835d;
            --green-soft: #e9f7f1;
            --shadow: 0 14px 40px rgb(24 42 74 / 7%);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; background: var(--canvas); color: var(--ink);
            font: 15px/1.55 Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        button, input, textarea { font: inherit; }
        .topbar { background: #111a2e; color: #fff; }
        .topbar-inner, main { width: min(1040px, calc(100% - 40px)); margin: 0 auto; }
        .topbar-inner { height: 68px; display: flex; align-items: center; justify-content: space-between; }
        .brand { display: flex; align-items: center; gap: 11px; font-size: 15px; font-weight: 700; letter-spacing: .01em; }
        .brand-mark { width: 32px; height: 32px; display: grid; place-items: center; border-radius: 10px; background: #4169e1; color: #fff; font-size: 17px; }
        .topbar-note { color: #aeb9ce; font-size: 13px; }
        main { padding: 42px 0 64px; }
        .page-heading { margin-bottom: 26px; }
        .eyebrow { color: var(--blue); font-size: 11px; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
        h1 { margin: 5px 0 3px; font-size: clamp(27px, 4vw, 36px); letter-spacing: -.04em; line-height: 1.15; }
        .subtitle { margin: 0; color: var(--muted); }
        .notice { margin: 0 0 20px; border: 1px solid #cfe8dc; border-radius: 11px; background: var(--green-soft); color: var(--green); padding: 12px 15px; font-weight: 600; }
        .notice.error { border-color: #f0c4c8; background: var(--red-soft); color: var(--red); }
        .content-grid { display: grid; grid-template-columns: minmax(260px, .75fr) minmax(0, 1.5fr); align-items: start; gap: 20px; }
        .panel { min-width: 0; border: 1px solid var(--line); border-radius: 16px; background: var(--surface); box-shadow: var(--shadow); }
        .panel-header { padding: 20px 22px 14px; }
        h2 { margin: 0; font-size: 17px; letter-spacing: -.02em; }
        .panel-description { margin: 4px 0 0; color: var(--muted); font-size: 13px; }
        .panel-body { padding: 0 22px 22px; }
        .field { display: block; margin-top: 15px; }
        .field-label { display: block; margin-bottom: 6px; color: #45536b; font-size: 12px; font-weight: 700; }
        input[type="text"], textarea {
            display: block; width: 100%; border: 1px solid #dce3ed; border-radius: 9px; background: #fff;
            color: var(--ink); padding: 10px 12px; outline: none; transition: border-color .15s, box-shadow .15s;
        }
        input[type="text"]:focus, textarea:focus { border-color: #7794ec; box-shadow: 0 0 0 3px rgb(65 105 225 / 13%); }
        textarea { min-height: 96px; resize: vertical; }
        button {
            display: inline-flex; justify-content: center; align-items: center; min-height: 39px; border: 1px solid transparent;
            border-radius: 9px; padding: 8px 13px; cursor: pointer; font-size: 13px; font-weight: 700; transition: background .15s, border-color .15s;
        }
        button:focus-visible { outline: 3px solid rgb(65 105 225 / 28%); outline-offset: 2px; }
        .button-primary { background: var(--blue); color: #fff; }
        .button-primary:hover { background: var(--blue-dark); }
        .button-secondary { border-color: var(--line); background: #fff; color: #42516a; }
        .button-secondary:hover { border-color: #bcc9dc; background: #f8faff; }
        .button-danger { border-color: #f1d0d3; background: #fff; color: var(--red); }
        .button-danger:hover { background: var(--red-soft); }
        .create-form > button { width: 100%; margin-top: 17px; }
        .list-panel .panel-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .count-badge { flex: 0 0 auto; border-radius: 999px; background: #edf2ff; color: var(--blue); padding: 4px 10px; font-size: 11px; font-weight: 750; }
        .items { display: grid; gap: 12px; }
        .item-card { min-width: 0; border: 1px solid var(--line); border-radius: 12px; background: #fff; padding: 16px; }
        .item-form { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: end; gap: 10px; }
        .item-form .field { margin-top: 0; }
        .item-description { grid-column: 1 / -1; }
        .item-description textarea { min-height: 68px; }
        .item-meta { grid-column: 1 / -1; color: #8a96a9; font-size: 11px; }
        .item-actions { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 12px; }
        .delete-form { margin: 0; }
        .empty-state { border: 1px dashed #cfd8e6; border-radius: 12px; padding: 30px 18px; color: var(--muted); text-align: center; }
        .empty-icon { width: 42px; height: 42px; display: grid; place-items: center; margin: 0 auto 10px; border-radius: 13px; background: #edf2ff; color: var(--blue); font-size: 20px; }
        .empty-state strong { display: block; margin-bottom: 3px; color: var(--ink); font-size: 14px; }
        footer { margin-top: 26px; color: #8a96a9; font-size: 11px; text-align: center; }
        @media (max-width: 760px) {
            .topbar-inner, main { width: min(100% - 28px, 1040px); }
            main { padding-top: 30px; }
            .topbar-note { display: none; }
            .content-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 480px) {
            .panel-header { padding: 17px 17px 12px; }
            .panel-body { padding: 0 17px 17px; }
            .item-form { grid-template-columns: 1fr; }
            .item-description, .item-meta { grid-column: auto; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand"><span class="brand-mark" aria-hidden="true">T</span><span>Tubes workspace</span></div>
            <span class="topbar-note">Simple records, all in one place</span>
        </div>
    </header>
    <main>
        <section class="page-heading" aria-labelledby="page-title">
            <div class="eyebrow">Workspace</div>
            <h1 id="page-title">Your items</h1>
            <p class="subtitle">Create and manage the records stored in your database.</p>
        </section>

        <?php if ($message !== ''): ?>
            <p class="notice<?= http_response_code() >= 400 ? ' error' : '' ?>" role="status"><?= escape($message) ?></p>
        <?php endif; ?>

        <div class="content-grid">
            <section class="panel" aria-labelledby="create-heading">
                <div class="panel-header">
                    <h2 id="create-heading">Add an item</h2>
                    <p class="panel-description">Add a title and an optional description.</p>
                </div>
                <div class="panel-body">
                    <form method="post" class="create-form">
                        <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="create">
                        <label class="field">
                            <span class="field-label">Title</span>
                            <input type="text" name="title" maxlength="150" placeholder="e.g. Project notes" required>
                        </label>
                        <label class="field">
                            <span class="field-label">Description</span>
                            <textarea name="description" placeholder="Add a few details (optional)"></textarea>
                        </label>
                        <button class="button-primary" type="submit">＋&nbsp; Create item</button>
                    </form>
                </div>
            </section>

            <section class="panel list-panel" aria-labelledby="items-heading">
                <div class="panel-header">
                    <div>
                        <h2 id="items-heading">Saved items</h2>
                        <p class="panel-description">Edit a record inline or remove it when it's no longer needed.</p>
                    </div>
                    <span class="count-badge"><?= count($items) ?> <?= count($items) === 1 ? 'item' : 'items' ?></span>
                </div>
                <div class="panel-body">
                    <?php if ($items === []): ?>
                        <div class="empty-state">
                            <span class="empty-icon" aria-hidden="true">＋</span>
                            <strong>Your list is empty</strong>
                            <span>Create your first item using the form.</span>
                        </div>
                    <?php else: ?>
                        <div class="items">
                            <?php foreach ($items as $item): ?>
                                <article class="item-card">
                                    <form method="post" class="item-form">
                                        <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                        <label class="field">
                                            <span class="field-label">Title</span>
                                            <input type="text" name="title" maxlength="150" value="<?= escape($item['title']) ?>" required>
                                        </label>
                                        <button class="button-secondary" type="submit">Save changes</button>
                                        <label class="field item-description">
                                            <span class="field-label">Description</span>
                                            <textarea name="description"><?= escape($item['description']) ?></textarea>
                                        </label>
                                        <span class="item-meta">Created <?= escape($item['created_at']) ?></span>
                                    </form>
                                    <div class="item-actions">
                                        <span class="item-meta">Item #<?= (int) $item['id'] ?></span>
                                        <form method="post" class="delete-form" onsubmit="return confirm('Delete this item?')">
                                            <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                            <button class="button-danger" type="submit">Delete</button>
                                        </form>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
        <footer>Changes are saved to your MariaDB database.</footer>
    </main>
</body>
</html>
