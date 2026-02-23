<?php
// includes/header.php
if (!defined('PAGE_TITLE')) define('PAGE_TITLE', 'Dashboard');
if (!defined('PAGE_ICON'))  define('PAGE_ICON', '📊');
$u = currentUser();
$role = $u['role'];

// ---- MENU DEFINITION (role-based) ----
$all_menus = [
    'admin' => [
        ['section' => 'Overview', 'items' => [
            ['href' => '/bemak/pages/dashboard.php',  'icon' => '📊', 'label' => 'Dashboard',        'key' => 'dashboard'],
        ]],
        ['section' => 'Property Management', 'items' => [
            ['href' => '/bemak/pages/properties.php', 'icon' => '🏠', 'label' => 'Properties',       'key' => 'properties'],
            ['href' => '/bemak/pages/owners.php',     'icon' => '👤', 'label' => 'Property Owners',  'key' => 'owners'],
            ['href' => '/bemak/pages/tenants.php',    'icon' => '🏘️', 'label' => 'Tenants',          'key' => 'tenants'],
            ['href' => '/bemak/pages/maintenance.php','icon' => '🔧', 'label' => 'Maintenance',      'key' => 'maintenance'],
        ]],
        ['section' => 'Finance', 'items' => [
            ['href' => '/bemak/pages/payments.php',   'icon' => '💰', 'label' => 'Rent Payments',    'key' => 'payments'],
            ['href' => '/bemak/pages/reports.php',    'icon' => '📈', 'label' => 'Reports',          'key' => 'reports'],
        ]],
        ['section' => 'Customer', 'items' => [
            ['href' => '/bemak/pages/inquiries.php',  'icon' => '❓', 'label' => 'Inquiries',        'key' => 'inquiries', 'badge_key' => 'inquiries'],
        ]],
        ['section' => 'System', 'items' => [
            ['href' => '/bemak/pages/users.php',      'icon' => '⚙️', 'label' => 'User Management', 'key' => 'users'],
        ]],
    ],
    'clerk' => [
        ['section' => 'Overview', 'items' => [
            ['href' => '/bemak/pages/dashboard.php',  'icon' => '📊', 'label' => 'Dashboard',       'key' => 'dashboard'],
        ]],
        ['section' => 'Management', 'items' => [
            ['href' => '/bemak/pages/properties.php', 'icon' => '🏠', 'label' => 'Properties',      'key' => 'properties'],
            ['href' => '/bemak/pages/owners.php',     'icon' => '👤', 'label' => 'Property Owners', 'key' => 'owners'],
            ['href' => '/bemak/pages/tenants.php',    'icon' => '🏘️', 'label' => 'Tenants',         'key' => 'tenants'],
        ]],
        ['section' => 'Customer', 'items' => [
            ['href' => '/bemak/pages/inquiries.php',  'icon' => '❓', 'label' => 'Inquiries',       'key' => 'inquiries'],
        ]],
    ],
    'finance' => [
        ['section' => 'Overview', 'items' => [
            ['href' => '/bemak/pages/dashboard.php',  'icon' => '📊', 'label' => 'Dashboard',       'key' => 'dashboard'],
        ]],
        ['section' => 'Finance', 'items' => [
            ['href' => '/bemak/pages/payments.php',   'icon' => '💰', 'label' => 'Rent Payments',   'key' => 'payments'],
            ['href' => '/bemak/pages/reports.php',    'icon' => '📈', 'label' => 'Reports',         'key' => 'reports'],
        ]],
        ['section' => 'Records', 'items' => [
            ['href' => '/bemak/pages/tenants.php',    'icon' => '🏘️', 'label' => 'Tenants',         'key' => 'tenants'],
            ['href' => '/bemak/pages/properties.php', 'icon' => '🏠', 'label' => 'Properties',      'key' => 'properties'],
        ]],
    ],
    'supervisor' => [
        ['section' => 'Overview', 'items' => [
            ['href' => '/bemak/pages/dashboard.php',  'icon' => '📊', 'label' => 'Dashboard',       'key' => 'dashboard'],
        ]],
        ['section' => 'Oversight', 'items' => [
            ['href' => '/bemak/pages/properties.php', 'icon' => '🏠', 'label' => 'Properties',      'key' => 'properties'],
            ['href' => '/bemak/pages/tenants.php',    'icon' => '🏘️', 'label' => 'Tenants',         'key' => 'tenants'],
            ['href' => '/bemak/pages/maintenance.php','icon' => '🔧', 'label' => 'Maintenance',     'key' => 'maintenance'],
            ['href' => '/bemak/pages/payments.php',   'icon' => '💰', 'label' => 'Payments',        'key' => 'payments'],
            ['href' => '/bemak/pages/reports.php',    'icon' => '📈', 'label' => 'Reports',         'key' => 'reports'],
            ['href' => '/bemak/pages/inquiries.php',  'icon' => '❓', 'label' => 'Inquiries',       'key' => 'inquiries'],
        ]],
    ],
    'tenant' => [
        ['section' => 'My Account', 'items' => [
            ['href' => '/bemak/pages/dashboard.php',  'icon' => '📊', 'label' => 'My Dashboard',    'key' => 'dashboard'],
            ['href' => '/bemak/pages/payments.php',   'icon' => '💰', 'label' => 'My Payments',     'key' => 'payments'],
            ['href' => '/bemak/pages/maintenance.php','icon' => '🔧', 'label' => 'Report Issue',    'key' => 'maintenance'],
        ]],
    ],
];
$menus = $all_menus[$role] ?? $all_menus['clerk'];
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= PAGE_TITLE ?> — Bemak Real Estate</title>
    <link rel="stylesheet" href="/bemak/assets/css/style.css">
</head>
<body>
<div class="app-wrapper">

<!-- ===== SIDEBAR ===== -->
<nav class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">🏢</div>
        <div class="brand-text">
            <strong>Bemak</strong>
            <span>Real Estate Agency</span>
        </div>
    </div>

    <div class="sidebar-user">
        <div class="user-av"><?= strtoupper(substr($u['name'], 0, 1)) ?></div>
        <div class="user-meta">
            <strong><?= h($u['name']) ?></strong>
            <span><?= roleLabel($role) ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($menus as $section): ?>
            <div class="nav-section-label"><?= h($section['section']) ?></div>
            <?php foreach ($section['items'] as $item):
                $active = ($current_page === $item['key']) ? 'active' : '';
            ?>
            <a href="<?= $item['href'] ?>" class="nav-link <?= $active ?>">
                <span class="ico"><?= $item['icon'] ?></span>
                <?= h($item['label']) ?>
            </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="/bemak/logout.php">
            <span class="ico">🚪</span> Logout
        </a>
    </div>
</nav>

<!-- ===== MAIN ===== -->
<div class="main-content">
    <div class="topbar">
        <div class="topbar-title">
            <h1><?= PAGE_ICON ?> <?= PAGE_TITLE ?></h1>
            <div class="breadcrumb">Home › <?= PAGE_TITLE ?></div>
        </div>
        <div class="topbar-right">
            <?php
            // Flash messages in topbar area
            $success = getFlash('success');
            $error   = getFlash('error');
            if ($success) echo '<div class="alert alert-success mb-0 alert-dismissible">✅ ' . h($success) . '</div>';
            if ($error)   echo '<div class="alert alert-danger mb-0 alert-dismissible">❌ ' . h($error)   . '</div>';
            ?>
            <span style="font-size:11px;color:var(--text-muted)"><?= date('D, d M Y') ?></span>
        </div>
    </div>
    <div class="page-body">
