<?php
// ============================================================
//  BEMAK Real Estate - Authentication & Session Helper
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin() {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function requireRole(array $roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], $roles)) {
        $_SESSION['flash_error'] = 'You do not have permission to access that page.';
        header('Location: ' . BASE_URL . '/pages/dashboard.php');
        exit;
    }
}

function currentUser(): array {
    return [
        'id'        => $_SESSION['user_id']   ?? 0,
        'name'      => $_SESSION['user_name'] ?? 'Guest',
        'username'  => $_SESSION['username']  ?? '',
        'role'      => $_SESSION['role']       ?? '',
    ];
}

function isRole(string $role): bool {
    return ($_SESSION['role'] ?? '') === $role;
}

function hasRole(array $roles): bool {
    return in_array($_SESSION['role'] ?? '', $roles);
}

function logActivity(PDO $pdo, string $action, string $module = '', string $details = ''): void {
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO activity_log (user_id, action, module, details, ip_address)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $_SESSION['user_id'] ?? null,
            $action,
            $module,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? ''
        ]);
    } catch (Exception $e) {
        // silently fail logging
    }
}

// Flash message helpers
function setFlash(string $type, string $msg): void {
    $_SESSION['flash_' . $type] = $msg;
}

function getFlash(string $type): string {
    $msg = $_SESSION['flash_' . $type] ?? '';
    unset($_SESSION['flash_' . $type]);
    return $msg;
}

// Generate next code (e.g. P001 -> P002)
function nextCode(PDO $pdo, string $table, string $column, string $prefix): string {
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING($column, " . (strlen($prefix)+1) . ") AS UNSIGNED)) as mx FROM $table");
    $row = $stmt->fetch();
    $num = ($row['mx'] ?? 0) + 1;
    return $prefix . str_pad($num, 4, '0', STR_PAD_LEFT);
}

// Safe HTML output
function h(string $val): string {
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}

// Format money
function money(float $amount): string {
    return 'KES ' . number_format($amount, 2);
}

// Role display label
function roleLabel(string $role): string {
    $labels = [
        'admin'      => 'Administrator',
        'clerk'      => 'Clerk',
        'finance'    => 'Finance Officer',
        'supervisor' => 'Supervisor',
        'tenant'     => 'Tenant',
    ];
    return $labels[$role] ?? ucfirst($role);
}

define('BASE_URL', '/bemak');
