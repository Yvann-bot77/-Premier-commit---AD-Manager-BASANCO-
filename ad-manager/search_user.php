<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ldap_functions.php';
require_login();

$pageTitle = 'Rechercher un utilisateur';
$activeNav = 'search';

$results = [];
$keyword = trim($_GET['q'] ?? '');
$searched = false;
$error   = '';

if ($keyword !== '') {
    $searched = true;
    try {
        $results = ldap_search_user($keyword);
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

include __DIR__ . '/includes/layout_top.php';
?>

<div class="card mb-6">
    <div class="card-header">
        <h2>Rechercher dans Active Directory</h2>
    </div>
    <div class="card-body">
        <form method="GET" action="search_user.php" class="search-form">
            <div class="form-group" style="flex:1">
                <input type="text" name="q"
                       value="<?= htmlspecialchars($keyword) ?>"
                       placeholder="Login, nom complet ou adresse e-mail…"
                       autofocus>
            </div>
            <button type="submit" class="btn btn-primary">🔍 Rechercher</button>
            <?php if ($keyword): ?>
                <a href="search_user.php" class="btn btn-secondary">✕ Effacer</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($searched): ?>
<div class="card">
    <div class="card-header">
        <h2>
            Résultats pour « <?= htmlspecialchars($keyword) ?> »
            <span class="text-muted">(<?= count($results) ?> trouvé<?= count($results) > 1 ? 's' : '' ?>)</span>
        </h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Login</th>
                    <th>Email</th>
                    <th>Département</th>
                    <th>Téléphone</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $u): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($u['name']       ?? '') ?></strong></td>
                    <td><code><?= htmlspecialchars($u['username'] ?? '') ?></code></td>
                    <td><?= htmlspecialchars($u['email']      ?? '—') ?></td>
                    <td><?= htmlspecialchars($u['department'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($u['phone']      ?? '—') ?></td>
                    <td>
                        <?php if ($u['enabled']): ?>
                            <span class="badge badge-success">Actif</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Désactivé</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="change_password.php?username=<?= urlencode($u['username'] ?? '') ?>"
                           class="btn btn-sm btn-warning">🔑 Mot de passe</a>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if (empty($results)): ?>
                <tr>
                    <td colspan="7" style="text-align:center;padding:28px;color:var(--muted)">
                        Aucun utilisateur trouvé pour « <?= htmlspecialchars($keyword) ?> ».
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/layout_bottom.php'; ?>
