<?php
// This file is included at the top of every protected page.
// Usage:  include __DIR__ . '/includes/layout_top.php';
// Then at the bottom:  include __DIR__ . '/includes/layout_bottom.php';

// $pageTitle  must be set before including this file.
// $activeNav  must be set before including this file (e.g. 'users').
$pageTitle  = $pageTitle  ?? 'Tableau de bord';
$activeNav  = $activeNav  ?? 'index';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — AD Manager BASANCO</title>
    <link rel="stylesheet" href="/ad-manager/assets/style.css">
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="logo-icon">🏢</div>
        <span>AD Manager</span>
    </div>
    <nav class="sidebar-nav">
        <a href="/ad-manager/index.php"           class="<?= $activeNav === 'index'   ? 'active' : '' ?>">
            <span class="nav-icon">🏠</span><span>Tableau de bord</span>
        </a>
        <a href="/ad-manager/users.php"           class="<?= $activeNav === 'users'   ? 'active' : '' ?>">
            <span class="nav-icon">👥</span><span>Utilisateurs</span>
        </a>
        <a href="/ad-manager/search_user.php"     class="<?= $activeNav === 'search'  ? 'active' : '' ?>">
            <span class="nav-icon">🔍</span><span>Rechercher</span>
        </a>
        <a href="/ad-manager/add_user.php"        class="<?= $activeNav === 'add'     ? 'active' : '' ?>">
            <span class="nav-icon">➕</span><span>Ajouter un utilisateur</span>
        </a>
        <a href="/ad-manager/change_password.php" class="<?= $activeNav === 'passwd'  ? 'active' : '' ?>">
            <span class="nav-icon">🔑</span><span>Changer mot de passe</span>
        </a>
    </nav>
    <div class="sidebar-footer">
        Connecté : <strong><?= htmlspecialchars(current_user()) ?></strong><br>
        <a href="/ad-manager/logout.php">⬅ Déconnexion</a>
    </div>
</aside>

<div class="main">
    <header class="topbar">
        <h1><?= htmlspecialchars($pageTitle) ?></h1>
        <span class="badge">BASANCO — Active Directory</span>
    </header>
    <div class="content">
