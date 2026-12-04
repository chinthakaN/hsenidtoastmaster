<?php
// Output, URLs, flash messages, CSRF, rendering, uploads.

function e(mixed $s): string
{
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Folder the site is served from, e.g. "" or "/toastmasters". */
function base_path(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    return rtrim($dir, '/');
}

function url(string $page = 'home', array $params = []): string
{
    if ($page === 'home' && !$params) {
        return base_path() . '/';
    }
    return base_path() . '/index.php?' . http_build_query(['page' => $page] + $params);
}

function asset(string $path): string
{
    $file = APP_ROOT . '/' . ltrim($path, '/');
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return base_path() . '/' . ltrim($path, '/') . $v;
}

function upload_url(?string $name): string
{
    return $name ? base_path() . '/uploads/' . rawurlencode($name) : '';
}

function redirect(string $page = 'home', array $params = []): never
{
    header('Location: ' . url($page, $params));
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Your form expired. Go back, reload the page and try again.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function post_arr(string $key): array
{
    $v = $_POST[$key] ?? [];
    return is_array($v) ? $v : [];
}

function get_int(string $key): int
{
    return (int)($_GET[$key] ?? 0);
}

/** Render a view inside the shared layout. */
function render(string $view, array $vars = [], string $title = '', string $layout = 'layout'): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_ROOT . "/app/views/$view.php";
    $content = ob_get_clean();
    require APP_ROOT . "/app/views/$layout.php";
}

function not_found(): never
{
    http_response_code(404);
    render('404', [], 'Page not found');
    exit;
}

function forbidden(string $msg = 'You do not have access to this page.'): never
{
    http_response_code(403);
    render('message', ['heading' => 'Not allowed', 'text' => $msg], 'Not allowed');
    exit;
}

/** "15:30:00" → "3:30 PM". */
function clock(?string $t): string
{
    return $t ? fmt_time(parse_clock($t)) : '';
}

function nice_date(?string $d, string $fmt = 'l, j F Y'): string
{
    return $d ? date($fmt, strtotime($d)) : '';
}

/** User-facing message for a PHP upload error code. */
function upload_error_message(int $code, int $maxBytes): string
{
    $mb = (int)round($maxBytes / 1048576);
    return match ($code) {
        UPLOAD_ERR_INI_SIZE => 'This image is larger than the web server allows (' . ini_get('upload_max_filesize')
            . "). Make it smaller, or ask the site admin to raise the server upload limit to at least $mb MB.",
        UPLOAD_ERR_FORM_SIZE => "Images must be $mb MB or smaller.",
        UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
        default => 'The upload failed on the server. Please try again, or tell the site admin.',
    };
}

/**
 * Save an uploaded image. Returns the stored file name, null when no file was sent.
 * Throws InvalidArgumentException with a user-facing message on bad files.
 */
function save_upload(string $field, int $maxBytes = 2 * 1024 * 1024, array $allowed = ['png', 'jpg', 'webp', 'gif']): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $mb = (int)round($maxBytes / 1048576);
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException(upload_error_message((int)$f['error'], $maxBytes));
    }
    if ($f['size'] > $maxBytes) {
        throw new InvalidArgumentException("Images must be $mb MB or smaller.");
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime] ?? null;
    if ($ext === null || !in_array($ext, $allowed, true) || @getimagesize($f['tmp_name']) === false) {
        $names = array_map('strtoupper', $allowed);
        $last = array_pop($names);
        throw new InvalidArgumentException('Only ' . ($names ? implode(', ', $names) . ' or ' : '') . "$last images can be uploaded.");
    }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = APP_ROOT . '/uploads/' . $name;
    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        throw new InvalidArgumentException('Could not save the image. Check that the uploads folder is writable.');
    }
    return $name;
}

/** Deletes a stored upload by its file name (no paths accepted). */
function delete_upload(?string $name): void
{
    if (!$name || basename($name) !== $name || $name[0] === '.') {
        return;
    }
    $file = APP_ROOT . '/uploads/' . $name;
    if (is_file($file)) {
        @unlink($file);
    }
}

/** True only for http:// or https:// links (blocks javascript:, data: and other schemes in href). */
function is_http_url(string $s): bool
{
    return (bool)preg_match('~^https?://[^\s]+$~i', $s) && filter_var($s, FILTER_VALIDATE_URL) !== false;
}

/** Holder key used by validation: "u:<id>" for members, "g:<name>" for guests. */
function holder_key(?int $userId, ?string $guest): string
{
    return $userId ? 'u:' . $userId : 'g:' . mb_strtolower(trim((string)$guest));
}
