<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/csrf.php';

if (is_authenticated()) {
    header('Location: dashboard.php');
    exit;
}

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$errors = [];
$tokenIsValid = false;
$reset = null;

if ($token !== '') {
    $reset = supabase_select_one(
        'password_resets',
        ['token_hash' => hash('sha256', $token)],
        'id,user_id,expires_at'
    );

    $tokenIsValid = $reset && strtotime($reset['expires_at']) >= time();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'La sesión expiró. Actualiza la página e intenta nuevamente.';
    }

    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';

    if (!$tokenIsValid) {
        $errors[] = 'El enlace de recuperación no es válido o ya caducó.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'La nueva contraseña debe tener al menos 8 caracteres.';
    }

    if ($password !== $passwordConfirmation) {
        $errors[] = 'Las contraseñas no coinciden.';
    }

    if (!$errors && $reset) {
        try {
            supabase_update('users', ['id' => (string) $reset['user_id']], [
                'password' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            supabase_delete('password_resets', ['user_id' => (string) $reset['user_id']]);
            supabase_delete('remember_tokens', ['user_id' => (string) $reset['user_id']]);

            set_flash('success', 'Contraseña actualizada correctamente. Ya puedes iniciar sesión.');
            header('Location: login.php');
            exit;
        } catch (Throwable $exception) {
            $errors[] = 'No se pudo actualizar la contraseña. Intenta nuevamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Nueva contraseña — NEXCORE</title>
  <link rel="stylesheet" href="css/styles.css" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet" />
</head>
<body>
  <header class="navbar" id="navbar">
    <div class="nav-inner">
      <a href="index.php#hero" class="nav-logo">NEX<span>CORE</span></a>
      <nav class="nav-links auth-nav">
        <a href="index.php" class="nav-link">Inicio</a>
        <a href="login.php" class="nav-cta">Iniciar sesión</a>
      </nav>
    </div>
  </header>

  <main class="auth-page">
    <section class="section auth-section">
      <div class="section-inner auth-shell">
        <div class="auth-copy">
          <span class="section-label">— Seguridad</span>
          <h1 class="section-title">Nueva <em>contraseña</em></h1>
          <p class="section-sub">Crea una contraseña nueva para recuperar el acceso a tu cuenta.</p>
        </div>

        <form class="contact-form auth-form" action="reset_password.php" method="post" novalidate>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>" />
          <?php if (!$tokenIsValid && $_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
            <div class="form-alert show error">El enlace de recuperación no es válido o ya caducó.</div>
          <?php endif; ?>

          <?php if ($errors): ?>
            <div class="form-alert show error">
              <?php foreach ($errors as $error): ?>
                <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>" />

          <div class="form-group">
            <label for="password" class="form-label">Nueva contraseña</label>
            <input type="password" id="password" name="password" class="form-input" autocomplete="new-password" minlength="8" required <?= $tokenIsValid ? '' : 'disabled' ?> />
          </div>

          <div class="form-group">
            <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-input" autocomplete="new-password" minlength="8" required <?= $tokenIsValid ? '' : 'disabled' ?> />
          </div>

          <button type="submit" class="btn-primary btn-submit" <?= $tokenIsValid ? '' : 'disabled' ?>>Actualizar contraseña →</button>
        </form>
      </div>
    </section>
  </main>
</body>
</html>
