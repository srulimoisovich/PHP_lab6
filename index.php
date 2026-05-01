<?php

declare(strict_types=1);

require_once __DIR__ . '/src/SecretNoteRepository.php';
require_once __DIR__ . '/src/SecretNoteValidator.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$repo = new SecretNoteRepository(__DIR__ . '/data/notes.json');
$validator = new SecretNoteValidator();
$errors = [];
$saved = false;

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = noteDataFromArray(readPutPayload());
    $errors = $validator->validate($data);

    header('Content-Type: application/json; charset=utf-8');

    if ($errors === []) {
        try {
            $note = $repo->add($data);
            http_response_code(200);
            echo json_encode(['success' => true, 'note' => $note], JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $exception) {
            http_response_code(500);
            echo json_encode(['success' => false, 'errors' => [$exception->getMessage()]], JSON_UNESCAPED_UNICODE);
        }
    } else {
        http_response_code(422);
        echo json_encode(['success' => false, 'errors' => $errors], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST, PUT');
    exit('Method not allowed.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = noteDataFromArray($_POST);
    $errors = $validator->validate($data);

    if ($errors === []) {
        try {
            $repo->add($data);
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }

    if ($errors === []) {
        $saved = true;
        $_POST = [];
    }
}

$sort = (string) ($_GET['sort'] ?? 'created_at');
$notes = $repo->all($sort);

/**
 * @param array<string, mixed> $source
 * @return array<string, string>
 */
function noteDataFromArray(array $source): array
{
    return [
        'title' => trim((string) ($source['title'] ?? '')),
        'author' => trim((string) ($source['author'] ?? '')),
        'category' => trim((string) ($source['category'] ?? '')),
        'text' => trim((string) ($source['text'] ?? '')),
        'public' => normalizePublic($source['public'] ?? ''),
    ];
}

/**
 * @return array<string, mixed>
 */
function readPutPayload(): array
{
    $rawBody = file_get_contents('php://input');
    if ($rawBody === false || trim($rawBody) === '') {
        return [];
    }

    $decoded = json_decode($rawBody, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        return $decoded;
    }

    parse_str($rawBody, $parsed);
    return $parsed;
}

function normalizePublic(mixed $public): string
{
    if ($public === true || $public === 1 || $public === '1' || $public === 'public') {
        return 'yes';
    }

    return trim((string) $public);
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Лабораторная работа 6</title>
    <style>
        body { font-family: Verdana, Arial, sans-serif; margin: 32px; color: #263238; }
        label { display: block; margin-top: 10px; }
        input, select, textarea, button { width: 100%; max-width: 660px; padding: 9px; box-sizing: border-box; border: 1px solid #8fa1ad; }
        button { background: #2f4d5a; color: #fff; cursor: pointer; }
        table { border-collapse: collapse; width: 100%; margin-top: 22px; }
        th, td { border: 1px solid #8fa1ad; padding: 9px; text-align: left; vertical-align: top; }
        th { background: #edf5f7; }
        .msg { padding: 9px; border: 1px solid #8fa1ad; max-width: 660px; background: #f8fbff; }
    </style>
</head>
<body>
    <h1>Лабораторная работа 6. Обработка форм</h1>
    <p><strong>Выполнил:</strong> Bordeniuc Ivan, группа I2402</p>

    <?php if ($saved): ?><p class="msg">Запись сохранена.</p><?php endif; ?>
    <?php if ($errors): ?>
        <div class="msg">
            <?php foreach ($errors as $error): ?>
                <div><?= e($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post">
        <label>Заголовок</label>
        <input name="title" required minlength="3" value="<?= e((string) ($_POST['title'] ?? '')) ?>">

        <label>Автор</label>
        <input name="author" required minlength="2" value="<?= e((string) ($_POST['author'] ?? '')) ?>">

        <label>Категория</label>
        <select name="category">
            <option value="study">Учеба</option>
            <option value="life">Жизнь</option>
            <option value="work">Работа</option>
        </select>

        <label>Текст</label>
        <textarea name="text" required minlength="10"><?= e((string) ($_POST['text'] ?? '')) ?></textarea>

        <label><input type="checkbox" name="public" value="yes" style="width:auto"> Публичная запись</label>
        <button type="submit">Сохранить</button>
    </form>

    <h2>Сохраненные записи</h2>
    <p>
        Сортировка:
        <a href="?sort=created_at">дата</a>
        <a href="?sort=author">автор</a>
        <a href="?sort=category">категория</a>
    </p>

    <table>
        <tr><th>Дата</th><th>Заголовок</th><th>Автор</th><th>Категория</th><th>Публично</th><th>Текст</th></tr>
        <?php foreach ($notes as $note): ?>
            <tr>
                <td><?= e((string) $note['created_at']) ?></td>
                <td><?= e((string) $note['title']) ?></td>
                <td><?= e((string) $note['author']) ?></td>
                <td><?= e((string) $note['category']) ?></td>
                <td><?= e((string) $note['public']) ?></td>
                <td><?= nl2br(e((string) $note['text'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
