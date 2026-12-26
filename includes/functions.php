<?php
require_once __DIR__ . '/auth.php';

function e(?string $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function flash(string $type, string $message): void { $_SESSION['flash'][] = ['type' => $type, 'message' => $message]; }
function flashes(): array { $messages = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $messages; }
function csrfToken(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrfField(): string { return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">'; }
function verifyCsrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Invalid request token. Refresh and try again.'); } }
function old(string $key, string $fallback = ''): string { return e($_POST[$key] ?? $fallback); }
function clean(string $value): string { return trim(strip_tags($value)); }
function pageTitle(string $title = ''): string { return $title ? $title . ' | SkillSwap' : 'SkillSwap'; }
function userById(int $id): ?array { $s = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1'); $s->execute([$id]); return $s->fetch() ?: null; }
function getUserSkills(int $userId, string $type): array {
    $table = $type === 'teach' ? 'user_teach_skills' : 'user_learn_skills';
    $s = db()->prepare("SELECT s.*, c.name AS category_name FROM {$table} us JOIN skills s ON s.id = us.skill_id LEFT JOIN categories c ON c.id = s.category_id WHERE us.user_id = ? AND s.is_active = 1 ORDER BY s.name");
    $s->execute([$userId]); return $s->fetchAll();
}
function skillIds(int $userId, string $type): array { return array_map('intval', array_column(getUserSkills($userId, $type), 'id')); }
function skillNames(array $skills): string { return implode(', ', array_map(fn($s) => $s['name'], $skills)); }
function getAverageRating(int $userId): float { $s = db()->prepare('SELECT COALESCE(AVG(rating),0) FROM reviews WHERE reviewee_id = ?'); $s->execute([$userId]); return round((float)$s->fetchColumn(), 1); }
function completedExchanges(int $userId): int { $s = db()->prepare("SELECT COUNT(*) FROM exchanges WHERE status = 'completed' AND (user_one_id = ? OR user_two_id = ?)"); $s->execute([$userId, $userId]); return (int)$s->fetchColumn(); }
function unreadNotifications(int $userId): int { $s = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0'); $s->execute([$userId]); return (int)$s->fetchColumn(); }
function unreadMessages(int $userId): int { $s = db()->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0'); $s->execute([$userId]); return (int)$s->fetchColumn(); }
function notify(int $userId, string $title, string $body, ?string $url = null): void { $s = db()->prepare('INSERT INTO notifications (user_id, title, body, url) VALUES (?,?,?,?)'); $s->execute([$userId, $title, $body, $url]); }
function uploadProfileImage(array $file): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) return null;
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) return null;
    $dir = __DIR__ . '/../uploads/profiles'; if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    return move_uploaded_file($file['tmp_name'], $dir . '/' . $name) ? 'uploads/profiles/' . $name : null;
}
function avatar(?string $path, string $name = 'User'): string { return $path ? e($path) : 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=26221b&color=f2bd5a&bold=true'; }
function getMatchedSkills(int $a, int $b): array {
    $aTeach = skillIds($a, 'teach'); $aLearn = skillIds($a, 'learn'); $bTeach = skillIds($b, 'teach'); $bLearn = skillIds($b, 'learn');
    $first = array_values(array_intersect($aTeach, $bLearn)); $second = array_values(array_intersect($aLearn, $bTeach));
    $ids = array_values(array_unique(array_merge($first, $second))); if (!$ids) return [];
    $in = implode(',', array_fill(0, count($ids), '?')); $s = db()->prepare("SELECT id,name FROM skills WHERE id IN ($in) ORDER BY name"); $s->execute($ids); return $s->fetchAll();
}
function calculateMatchPercentage(int $a, int $b): int {
    if ($a === $b) return 0;
    $aTeach = skillIds($a, 'teach'); $aLearn = skillIds($a, 'learn'); $bTeach = skillIds($b, 'teach'); $bLearn = skillIds($b, 'learn');
    $forward = count(array_intersect($aTeach, $bLearn)); $reverse = count(array_intersect($aLearn, $bTeach));
    $denominator = max(1, count($aTeach) + count($aLearn));
    return min(100, (int) round((($forward + $reverse) / $denominator) * 100));
}
function findSkillMatches(int $userId, array $filters = []): array {
    $where = ['u.id <> ?', 'u.role = "student"', 'u.is_active = 1']; $params = [$userId];
    if (!empty($filters['q'])) { $where[] = '(u.full_name LIKE ? OR u.username LIKE ? OR u.bio LIKE ?)'; $q = '%' . $filters['q'] . '%'; array_push($params, $q, $q, $q); }
    if (!empty($filters['city'])) { $where[] = 'u.city LIKE ?'; $params[] = '%' . $filters['city'] . '%'; }
    if (!empty($filters['rating'])) { $where[] = '(SELECT COALESCE(AVG(r.rating),0) FROM reviews r WHERE r.reviewee_id = u.id) >= ?'; $params[] = (float)$filters['rating']; }
    if (!empty($filters['skill'])) { $where[] = 'EXISTS (SELECT 1 FROM user_teach_skills uts JOIN skills sx ON sx.id=uts.skill_id WHERE uts.user_id=u.id AND sx.name LIKE ?) OR EXISTS (SELECT 1 FROM user_learn_skills uls JOIN skills sy ON sy.id=uls.skill_id WHERE uls.user_id=u.id AND sy.name LIKE ?)'; $term = '%' . $filters['skill'] . '%'; $params[] = $term; $params[] = $term; }
    $order = ($filters['sort'] ?? '') === 'rating' ? 'rating DESC, u.created_at DESC' : 'u.created_at DESC';
    $s = db()->prepare('SELECT u.*, COALESCE(AVG(r.rating),0) AS rating FROM users u LEFT JOIN reviews r ON r.reviewee_id=u.id WHERE ' . implode(' AND ', $where) . ' GROUP BY u.id ORDER BY ' . $order);
    $s->execute($params); $rows = $s->fetchAll();
    foreach ($rows as &$row) { $row['teach'] = getUserSkills((int)$row['id'], 'teach'); $row['learn'] = getUserSkills((int)$row['id'], 'learn'); $row['match'] = calculateMatchPercentage($userId, (int)$row['id']); $row['matched'] = getMatchedSkills($userId, (int)$row['id']); }
    usort($rows, fn($a,$b) => $b['match'] <=> $a['match']); return $rows;
}
function requestExists(int $sender, int $receiver): bool { $s = db()->prepare("SELECT id FROM exchange_requests WHERE sender_id=? AND receiver_id=? AND status='pending' LIMIT 1"); $s->execute([$sender,$receiver]); return (bool)$s->fetchColumn(); }
function canMessage(int $a, int $b): bool { $s = db()->prepare("SELECT id FROM exchange_requests WHERE status='accepted' AND ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)) LIMIT 1"); $s->execute([$a,$b,$b,$a]); return (bool)$s->fetchColumn(); }
function statusBadge(string $status): string { $map=['pending'=>'warning','accepted'=>'success','rejected'=>'danger','cancelled'=>'secondary','completed'=>'info','active'=>'success']; $color=$map[strtolower($status)]??'secondary'; return '<span class="badge text-bg-' . $color . '">' . e(ucfirst($status)) . '</span>'; }
