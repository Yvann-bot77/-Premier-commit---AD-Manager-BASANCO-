<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ldap_functions.php';
require_login();

$pageTitle = 'Utilisateurs Active Directory';
$activeNav = 'users';

$message = '';
$msgType = 'success';

// Handle quick actions (disable / enable / delete) via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['dn'])) {
    $dn     = $_POST['dn'];
    $action = $_POST['action'];

    try {
        switch ($action) {
            case 'disable':
                ldap_disable_user($dn);
                $message = 'Compte désactivé avec succès.';
                break;
            case 'enable':
                ldap_enable_user($dn);
                $message = 'Compte activé avec succès.';
                break;
            case 'delete':
                ldap_delete_user($dn);
                $message = 'Utilisateur supprimé avec succès.';
                break;
        }
    } catch (RuntimeException $e) {
        $message = 'Erreur : ' . $e->getMessage();
        $msgType = 'danger';
    }
}

$users = [];
$error = '';
try {
    $users = ldap_list_users();
} catch (RuntimeException $e) {
    $error = $e->getMessage();
}

include __DIR__ . '/includes/layout_top.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?= $msgType ?>">
        <?= $msgType === 'success' ? '✅' : '⚠️' ?> <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2>Liste des utilisateurs (<?= count($users) ?>)</h2>
        <a href="add_user.php" class="btn btn-sm btn-success">➕ Ajouter</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nom complet</th>
                    <th>Login</th>
                    <th>Email</th>
                    <th>Département</th>
                    <th>Poste</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($u['name']       ?? '') ?></strong></td>
                    <td><code><?= htmlspecialchars($u['username'] ?? '') ?></code></td>
                    <td><?= htmlspecialchars($u['email']      ?? '—') ?></td>
                    <td><?= htmlspecialchars($u['department'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($u['title']      ?? '—') ?></td>
                    <td>
                        <?php if ($u['enabled']): ?>
                            <span class="badge badge-success">Actif</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Désactivé</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="flex gap-2">
                            <!-- Change password -->
                            <a href="change_password.php?username=<?= urlencode($u['username'] ?? '') ?>"
                               class="btn btn-sm btn-warning" title="Changer le mot de passe">🔑</a>

                            <!-- Enable / Disable -->
                            <form method="POST" action="users.php" style="display:inline"
                                  onsubmit="return confirm('Confirmer cette action ?')">
                                <input type="hidden" name="dn" value="<?= htmlspecialchars($u['dn'] ?? '') ?>">
                                <?php if ($u['enabled']): ?>
                                    <input type="hidden" name="action" value="disable">
                                    <button class="btn btn-sm btn-secondary" title="Désactiver">🚫</button>
                                <?php else: ?>
                                    <input type="hidden" name="action" value="enable">
                                    <button class="btn btn-sm btn-success" title="Activer">✅</button>
                                <?php endif; ?>
                            </form>

                            <!-- Delete -->
                            <form method="POST" action="users.php" style="display:inline"
                                  onsubmit="return confirm('⚠️ Supprimer cet utilisateur ? Cette action est irréversible.')">
                                <input type="hidden" name="dn"     value="<?= htmlspecialchars($u['dn'] ?? '') ?>">
                                <input type="hidden" name="action" value="delete">
                                <button class="btn btn-sm btn-danger" title="Supprimer">🗑</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:28px;color:var(--muted)">
                            Aucun utilisateur trouvé dans l'annuaire.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/layout_bottom.php'; ?>
