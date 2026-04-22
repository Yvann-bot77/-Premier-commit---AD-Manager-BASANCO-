<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ldap_functions.php';
require_login();

$pageTitle = 'Ajouter un utilisateur';
$activeNav = 'add';

$message = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'firstName'  => trim($_POST['firstName']  ?? ''),
        'lastName'   => trim($_POST['lastName']   ?? ''),
        'username'   => trim($_POST['username']   ?? ''),
        'email'      => trim($_POST['email']      ?? ''),
        'password'   => $_POST['password']        ?? '',
        'department' => trim($_POST['department'] ?? ''),
        'title'      => trim($_POST['title']      ?? ''),
        'phone'      => trim($_POST['phone']      ?? ''),
        'ou'         => trim($_POST['ou']         ?? ''),
    ];

    $confirm = $_POST['confirm_password'] ?? '';

    if (empty($data['firstName']) || empty($data['lastName']) || empty($data['username']) || empty($data['password'])) {
        $message = 'Les champs Prénom, Nom, Identifiant et Mot de passe sont obligatoires.';
        $msgType = 'danger';
    } elseif ($data['password'] !== $confirm) {
        $message = 'Les mots de passe ne correspondent pas.';
        $msgType = 'danger';
    } elseif (strlen($data['password']) < 8) {
        $message = 'Le mot de passe doit contenir au moins 8 caractères.';
        $msgType = 'danger';
    } else {
        try {
            ldap_add_user($data);
            $message = "L'utilisateur « {$data['firstName']} {$data['lastName']} » a été créé avec succès.";
            $msgType = 'success';
            // Reset form after success
            $data = [];
        } catch (RuntimeException $e) {
            $message = 'Erreur : ' . $e->getMessage();
            $msgType = 'danger';
        }
    }
}

$val = fn(string $key) => htmlspecialchars($data[$key] ?? '');

include __DIR__ . '/includes/layout_top.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?= $msgType ?>">
        <?= $msgType === 'success' ? '✅' : '⚠️' ?> <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2>➕ Nouvel utilisateur Active Directory</h2>
    </div>
    <div class="card-body">
        <form method="POST" action="add_user.php">
            <div class="form-grid mb-4">
                <div class="form-group">
                    <label>Prénom *</label>
                    <input type="text" name="firstName" value="<?= $val('firstName') ?>" placeholder="Jean" required>
                </div>
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="lastName"  value="<?= $val('lastName') ?>"  placeholder="Dupont" required>
                </div>
                <div class="form-group">
                    <label>Identifiant (sAMAccountName) *</label>
                    <input type="text" name="username" value="<?= $val('username') ?>" placeholder="jdupont" required>
                </div>
                <div class="form-group">
                    <label>Adresse e-mail</label>
                    <input type="email" name="email" value="<?= $val('email') ?>" placeholder="jdupont@basanco.local">
                </div>
                <div class="form-group">
                    <label>Nouveau mot de passe *</label>
                    <input type="password" name="password" placeholder="Min. 8 caractères" autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label>Confirmer le mot de passe *</label>
                    <input type="password" name="confirm_password" placeholder="Répétez le mot de passe" autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label>Département</label>
                    <input type="text" name="department" value="<?= $val('department') ?>" placeholder="Informatique">
                </div>
                <div class="form-group">
                    <label>Poste / Titre</label>
                    <input type="text" name="title" value="<?= $val('title') ?>" placeholder="Technicien réseau">
                </div>
                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="text" name="phone" value="<?= $val('phone') ?>" placeholder="+261 20 ...">
                </div>
                <div class="form-group">
                    <label>OU de destination (DN complet)</label>
                    <input type="text" name="ou" value="<?= $val('ou') ?>"
                           placeholder="OU=Informatique,DC=basanco,DC=local">
                    <span class="text-muted">Laisser vide pour utiliser l'OU par défaut du config.</span>
                </div>
            </div>

            <div class="alert alert-warning" style="font-size:13px;margin-bottom:16px">
                ⚠️ La création avec mot de passe nécessite <strong>LDAPS (port 636)</strong>. Sans LDAPS, le compte sera créé mais le mot de passe ne pourra pas être défini.
            </div>

            <div class="flex gap-3">
                <button type="submit" class="btn btn-success">➕ Créer l'utilisateur</button>
                <a href="users.php" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/layout_bottom.php'; ?>
