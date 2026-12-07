<?php
declare(strict_types=1);
function csrf_token(): string { if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void { $v = (string)($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''); if (!hash_equals(csrf_token(), $v)) { http_response_code(419); exit('Your session expired. Refresh and try again.'); } }
function require_admin(): array
{
    if (empty($_SESSION['admin']['id'])) redirect('admin/login');
    $a = Database::one('SELECT a.id, a.name, a.email, a.role_id, a.status, r.slug AS role_slug, r.permissions FROM admins a JOIN admin_roles r ON r.id=a.role_id WHERE a.id = ? AND a.status = 1', [$_SESSION['admin']['id']]);
    if (!$a) { unset($_SESSION['admin']); redirect('admin/login'); } return $a;
}
function require_admin_permission(array $admin, string $permission): void
{
    $permissions = json_decode((string)($admin['permissions'] ?? '[]'), true) ?: [];
    if ($admin['role_slug'] === 'super-admin' || in_array('*', $permissions, true) || in_array($permission, $permissions, true)) return;
    http_response_code(403); exit('You do not have permission to access this area.');
}
function can_upload_image(array $file, int $maxBytes): bool
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > $maxBytes) return false;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) return false;
    $dimensions = @getimagesize($file['tmp_name']); return $dimensions !== false && $dimensions[0] <= 10000 && $dimensions[1] <= 10000;
}
function store_public_image(array $file,string $directory,int $maxBytes): ?string
{
    if(!can_upload_image($file,$maxBytes))return null;
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);$extension=match($mime){'image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp',default=>null};if($extension===null)return null;
    $allowed=['products','categories','sliders','banners','payment-assets','social','site-assets'];if(!in_array($directory,$allowed,true))throw new InvalidArgumentException('Invalid upload directory.');
    $relative='uploads/'.$directory.'/'.bin2hex(random_bytes(20)).'.'.$extension;$target=dirname(__DIR__).'/'.$relative;
    if(!move_uploaded_file($file['tmp_name'],$target))return null;return $relative;
}
