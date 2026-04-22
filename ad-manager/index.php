<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ldap_functions.php';
require_login();

$pageTitle = 'Tableau de bord';
$activeNav = 'index';

// Fetch users to build stats
$users    = [];
$error    = '';
$total    = 0;
$enabled  = 0;
$disabled = 0;

try {
    $users    = ldap_list_users();
    $total    = count($users);
    $enabled  = count(array_filter($users, fn($u) => $u['enabled']));
    $disabled = $total - $enabled;
} catch (RuntimeException $e) {
    $error = $e->getMessage();
}

include __DIR__ . '/includes/layout_top.php';
?>

<?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Stat tiles -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-label">Total utilisateurs</div>
        <div class="stat-value"><?= $total ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">✅</div>
        <div class="stat-label">Comptes actifs</div>
        <div class="stat-value" style="color:var(--success)"><?= $enabled ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🚫</div>
        <div class="stat-label">Comptes désactivés</div>
        <div class="stat-value" style="color:var(--danger)"><?= $disabled ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🌐</div>
        <div class="stat-label">Domaine</div>
        <div class="stat-value" style="font-size:16px"><?= htmlspecialchars(dn_to_domain(LDAP_BASE_DN)) ?></div>
    </div>
</div>

<!-- Quick actions -->
<div class="card mb-6">
    <div class="card-header">
        <h2>Actions rapides</h2>
    </div>
    <div class="card-body flex gap-3" style="flex-wrap:wrap;">
        <a href="users.php"           class="btn btn-primary">👥 Liste des utilisateurs</a>
        <a href="add_user.php"        class="btn btn-success">➕ Nouvel utilisateur</a>
        <a href="search_user.php"     class="btn btn-secondary">🔍 Rechercher</a>
        <a href="change_password.php" class="btn btn-warning">🔑 Changer un mot de passe</a>
    </div>
</div>

<!-- Recent users preview -->
<div class="card">
    <div class="card-header">
        <h2>Aperçu des utilisateurs (10 derniers)</h2>
        <a href="users.php" class="btn btn-sm btn-secondary">Voir tout →</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Login</th>
                    <th>Email</th>
                    <th>Département</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($users, 0, 10) as $u): ?>
                <tr>
                    <td><?= htmlspecialchars($u['name']       ?? '') ?></td>
                    <td><code><?= htmlspecialchars($u['username'] ?? '') ?></code></td>
                    <td><?= htmlspecialchars($u['email']      ?? '—') ?></td>
                    <td><?= htmlspecialchars($u['department'] ?? '—') ?></td>
                    <td>
                        <?php if ($u['enabled']): ?>
                            <span class="badge badge-success">Actif</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Désactivé</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($users)): ?>
                    <tr><td colspan="5" class="text-muted" style="text-align:center;padding:20px">Aucun utilisateur trouvé.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/layout_bottom.php'; ?>
