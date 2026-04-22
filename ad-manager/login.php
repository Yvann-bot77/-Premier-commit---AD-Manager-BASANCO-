<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ldap_functions.php';

// Already logged in → redirect to dashboard
if (!empty($_SESSION['ad_admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Veuillez renseigner votre identifiant et mot de passe.';
    } else {
        try {
            if (ldap_authenticate($username, $password)) {
                login_user($username);
                header('Location: index.php');
                exit;
            } else {
                $error = 'Identifiant ou mot de passe incorrect.';
            }
        } catch (RuntimeException $e) {
            $error = 'Erreur de connexion AD : ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — AD Manager BASANCO</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <div class="brand">
            <div class="icon">🏢</div>
            <h1>AD Manager</h1>
            <p>BASANCO — Administration Active Directory</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'session'): ?>
            <div class="alert alert-warning">⏱ Session expirée, veuillez vous reconnecter.</div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group mb-4">
                <label for="username">Identifiant (sAMAccountName):</label>
                <input type="text" id="username" name="username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       placeholder="" autocomplete="username" required>
            </div>
            <div class="form-group mb-4">
                <label for="password">Mot de passe:</label>
                <input type="password" id="password" name="password"
                       placeholder="" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-primary w-full" style="justify-content:center;padding:10px;">
                🔐 Se connecter
            </button>
        </form>
    </div>
</div>
</body>
</html>
