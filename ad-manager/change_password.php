<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ldap_functions.php';
require_login();

$pageTitle = 'Changer le mot de passe';
$activeNav = 'passwd';

$message = '';
$msgType = 'success';

// Pre-fill username from query string (e.g. coming from user list)
$prefillUsername = htmlspecialchars($_GET['username'] ?? '');
$userInfo = null;

// Look up user details for display
if ($prefillUsername) {
    try {
        $userInfo = ldap_get_user($prefillUsername);
    } catch (RuntimeException) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username    = trim($_POST['username'] ?? '');
    $newPassword = $_POST['new_password']  ?? '';
    $confirm     = $_POST['confirm_password'] ?? '';

    if (empty($username)) {
        $message = 'Veuillez saisir un identifiant.';
        $msgType = 'danger';
    } elseif (empty($newPassword)) {
        $message = 'Le nouveau mot de passe est requis.';
        $msgType = 'danger';
    } elseif ($newPassword !== $confirm) {
        $message = 'Les mots de passe ne correspondent pas.';
        $msgType = 'danger';
    } elseif (strlen($newPassword) < 8) {
        $message = 'Le mot de passe doit contenir au moins 8 caractères.';
        $msgType = 'danger';
    } else {
        try {
            $user = ldap_get_user($username);
            if (!$user) {
                $message = "Utilisateur « $username » introuvable dans l'AD.";
                $msgType = 'danger';
            } else {
                ldap_change_password($user['dn'], $newPassword);
                $message = "Mot de passe de « {$user['name']} » modifié avec succès.";
                $msgType = 'success';
                $prefillUsername = $username;
                $userInfo = $user;
            }
        } catch (RuntimeException $e) {
            $message = 'Erreur : ' . $e->getMessage();
            $msgType = 'danger';
        }
    }
}

include __DIR__ . '/includes/layout_top.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?= $msgType ?>">
        <?= $msgType === 'success' ? '✅' : '⚠️' ?> <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div class="card" style="max-width:560px">
    <div class="card-header">
        <h2>🔑 Réinitialiser un mot de passe</h2>
    </div>
    <div class="card-body">

        <?php if ($userInfo): ?>
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:14px;">
            <strong><?= htmlspecialchars($userInfo['name'] ?? '') ?></strong>
            <?php if (!empty($userInfo['email'])): ?>
                — <?= htmlspecialchars($userInfo['email']) ?>
            <?php endif; ?>
            <br>
            <span class="text-muted"><?= htmlspecialchars($userInfo['department'] ?? '') ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" action="change_password.php">
            <div class="form-grid full">
                <div class="form-group mb-4">
                    <label for="username">Identifiant (sAMAccountName) *</label>
                    <input type="text" id="username" name="username"
                           value="<?= htmlspecialchars($_POST['username'] ?? $prefillUsername) ?>"
                           placeholder="ex : jdupont" required>
                </div>
                <div class="form-group mb-4">
                    <label for="new_password">Nouveau mot de passe *</label>
                    <input type="password" id="new_password" name="new_password"
                           placeholder="Min. 8 caractères" autocomplete="new-password" required>
                    <span class="text-muted">Respecter la politique de mot de passe AD (majuscule, chiffre, symbole…)</span>
                </div>
                <div class="form-group mb-4">
                    <label for="confirm_password">Confirmer le mot de passe *</label>
                    <input type="password" id="confirm_password" name="confirm_password"
                           placeholder="Répétez le mot de passe" autocomplete="new-password" required>
                </div>
                <div class="alert alert-warning" style="font-size:13px">
                    ⚠️ Cette opération nécessite une connexion <strong>LDAPS (port 636)</strong>. Assurez-vous que votre serveur PHP communique avec le DC en LDAPS.
                </div>
                <button type="submit" class="btn btn-warning" style="width:fit-content">
                    🔑 Changer le mot de passe
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/layout_bottom.php'; ?>
