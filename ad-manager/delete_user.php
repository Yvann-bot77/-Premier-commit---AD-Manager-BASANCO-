<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ldap_functions.php';
require_login();

$pageTitle = 'Supprimer un utilisateur';
$activeNav = 'users';

$message = '';
$msgType = 'success';
$user    = null;

$username = trim($_GET['username'] ?? $_POST['username'] ?? '');

if ($username) {
    try {
        $user = ldap_get_user($username);
    } catch (RuntimeException $e) {
        $message = 'Erreur : ' . $e->getMessage();
        $msgType = 'danger';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    $dn = $_POST['dn'] ?? '';
    if ($dn) {
        try {
            ldap_delete_user($dn);
            $message  = "L'utilisateur « {$user['name']} » a été supprimé de l'Active Directory.";
            $msgType  = 'success';
            $user     = null;
            $username = '';
        } catch (RuntimeException $e) {
            $message = 'Erreur de suppression : ' . $e->getMessage();
            $msgType = 'danger';
        }
    }
}

include __DIR__ . '/includes/layout_top.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?= $msgType ?>">
        <?= $msgType === 'success' ? '✅' : '⚠️' ?> <?= htmlspecialchars($message) ?>
        <?php if ($msgType === 'success'): ?>
            <a href="users.php" class="btn btn-sm btn-secondary" style="margin-left:8px">← Retour</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!$user && !$message): ?>
<!-- Search form to find user to delete -->
<div class="card mb-6" style="max-width:480px">
    <div class="card-header"><h2>🗑 Supprimer un utilisateur</h2></div>
    <div class="card-body">
        <form method="GET" action="delete_user.php" class="search-form">
            <div class="form-group" style="flex:1">
                <input type="text" name="username" placeholder="sAMAccountName (ex : jdupont)" required>
            </div>
            <button type="submit" class="btn btn-danger">Rechercher</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($user): ?>
<div class="card" style="max-width:520px">
    <div class="card-header">
        <h2>⚠️ Confirmer la suppression</h2>
    </div>
    <div class="card-body">
        <div class="alert alert-danger" style="margin-bottom:20px">
            Vous êtes sur le point de supprimer définitivement cet utilisateur de l'Active Directory.
            Cette action est <strong>irréversible</strong>.
        </div>

        <table style="font-size:14px;width:100%;margin-bottom:20px">
            <tr><td style="padding:6px 0;color:var(--muted);width:140px">Nom complet</td>  <td><strong><?= htmlspecialchars($user['name']       ?? '') ?></strong></td></tr>
            <tr><td style="padding:6px 0;color:var(--muted)">Login</td>         <td><code><?= htmlspecialchars($user['username'] ?? '') ?></code></td></tr>
            <tr><td style="padding:6px 0;color:var(--muted)">Email</td>         <td><?= htmlspecialchars($user['email']      ?? '—') ?></td></tr>
            <tr><td style="padding:6px 0;color:var(--muted)">Département</td>   <td><?= htmlspecialchars($user['department'] ?? '—') ?></td></tr>
            <tr><td style="padding:6px 0;color:var(--muted)">DN</td>            <td style="font-size:12px;word-break:break-all"><?= htmlspecialchars($user['dn'] ?? '') ?></td></tr>
        </table>

        <form method="POST" action="delete_user.php">
            <input type="hidden" name="username"       value="<?= htmlspecialchars($user['username'] ?? '') ?>">
            <input type="hidden" name="dn"             value="<?= htmlspecialchars($user['dn']       ?? '') ?>">
            <input type="hidden" name="confirm_delete" value="1">
            <div class="flex gap-3">
                <button type="submit" class="btn btn-danger">🗑 Confirmer la suppression</button>
                <a href="users.php" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/layout_bottom.php'; ?>
