<?php
// =============================================
// includes/header.php
// =============================================
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🍽️ Restaurant Management System</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <span class="brand-icon">🍽️</span>
        <div>
            <div class="brand-name">ភោជនីយដ្ឋាន</div>
            <div class="brand-sub">Management System</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="<?= BASE_URL ?>index.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='index.php'?'active':'' ?>">
            <i class="fas fa-tachometer-alt"></i> ទំព័រដើម
        </a>
        <a href="<?= BASE_URL ?>pages/tables.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='tables.php'?'active':'' ?>">
            <i class="fas fa-chair"></i> គ្រប់គ្រងតុ
        </a>
        <a href="<?= BASE_URL ?>pages/orders.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='orders.php'?'active':'' ?>">
            <i class="fas fa-clipboard-list"></i> ការបញ្ជាទិញ
        </a>
        <a href="<?= BASE_URL ?>pages/menu.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='menu.php'?'active':'' ?>">
            <i class="fas fa-utensils"></i> ម៉ឺនុយ
        </a>
        <a href="<?= BASE_URL ?>pages/categories.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='categories.php'?'active':'' ?>">
            <i class="fas fa-tags"></i> ប្រភេទម្ហូប
        </a>
        <a href="<?= BASE_URL ?>pages/reports.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='reports.php'?'active':'' ?>">
            <i class="fas fa-chart-bar"></i> របាយការណ៍
        </a>
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="<?= BASE_URL ?>pages/users.php" class="nav-item <?= basename($_SERVER['PHP_SELF'])=='users.php'?'active':'' ?>">
            <i class="fas fa-users"></i> គ្រប់គ្រង User
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['full_name'], 0, 1)) ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($_SESSION['full_name']) ?></div>
                <div class="user-role"><?= $_SESSION['role'] ?></div>
            </div>
        </div>
        <a href="<?= BASE_URL ?>logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</div>

<!-- Main Content -->
<div class="main-wrapper">
    <div class="topbar">
        <button class="menu-toggle" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <div class="page-title" id="pageTitle">Dashboard</div>
        <div class="topbar-right">
            <span class="date-display" id="liveClock"></span>
        </div>
    </div>
    <div class="content-area">
