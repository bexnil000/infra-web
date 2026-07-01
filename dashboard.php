<?php
declare(strict_types=1);

require_once __DIR__ . '/middleware/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$errors = [];
$success = null;

$user = supabase_select_one(
    'users',
    ['id' => (string) $_SESSION['user_id']],
    'id,first_name,last_name,email,password,created_at'
);

if (!$user) {
    logout_user();
    header('Location: login.php');
    exit;
}

$firstName = $user['first_name'];
$lastName = $user['last_name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'La sesión expiró. Actualiza la página e intenta nuevamente.';
    }

    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';

    if (strlen($firstName) < 2 || strlen($firstName) > 80) {
        $errors[] = 'El nombre debe tener entre 2 y 80 caracteres.';
    }

    if (strlen($lastName) < 2 || strlen($lastName) > 80) {
        $errors[] = 'El apellido debe tener entre 2 y 80 caracteres.';
    }

    $wantsPasswordChange = $currentPassword !== '' || $newPassword !== '' || $passwordConfirmation !== '';

    if ($wantsPasswordChange) {
        if (!password_verify($currentPassword, $user['password'])) {
            $errors[] = 'La contraseña actual no es correcta.';
        }

        if (strlen($newPassword) < 8) {
            $errors[] = 'La nueva contraseña debe tener al menos 8 caracteres.';
        }

        if ($newPassword !== $passwordConfirmation) {
            $errors[] = 'La confirmación de contraseña no coincide.';
        }
    }

    if (!$errors) {
        if ($wantsPasswordChange) {
            supabase_update('users', ['id' => (string) $user['id']], [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'password' => password_hash($newPassword, PASSWORD_DEFAULT),
            ]);

            supabase_delete('remember_tokens', ['user_id' => (string) $user['id']]);
        } else {
            supabase_update('users', ['id' => (string) $user['id']], [
                'first_name' => $firstName,
                'last_name' => $lastName,
            ]);
        }

        $_SESSION['user_name'] = trim($firstName . ' ' . $lastName);
        $success = 'Perfil actualizado correctamente.';

        $user = supabase_select_one(
            'users',
            ['id' => (string) $user['id']],
            'id,first_name,last_name,email,password,created_at'
        );
    }
}

$createdAt = 'Sin fecha registrada';
if (!empty($user['created_at'])) {
    $createdAt = (new DateTimeImmutable($user['created_at']))->format('d/m/Y H:i');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel de usuario — NEXCORE</title>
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
        <form class="nav-logout-form" action="logout.php" method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>" />
          <button type="submit" class="nav-cta">Cerrar sesión</button>
        </form>
      </nav>
    </div>
  </header>

  <main class="auth-page">
    <section class="section auth-section">
      <div class="section-inner dashboard-shell">
        <span class="section-label">— Panel protegido</span>
        <h1 class="section-title">Mi cuenta <em>NEXCORE</em></h1>
        <p class="section-sub">Consulta y actualiza la información de tu perfil.</p>

        <div class="metrics-grid dashboard-grid">
          <div class="metric-card">
            <span class="metric-label">Nombre</span>
            <span class="dashboard-email"><?= htmlspecialchars(trim($user['first_name'] . ' ' . $user['last_name']), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="metric-sub">Usuario autenticado</span>
          </div>
          <div class="metric-card">
            <span class="metric-label">Correo</span>
            <span class="dashboard-email"><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></span>
            <span class="metric-sub">Correo registrado</span>
          </div>
          <div class="metric-card">
            <span class="metric-label">Fecha de registro</span>
            <span class="dashboard-email"><?= htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="metric-sub">Alta en la plataforma</span>
          </div>
        </div>

        <form class="contact-form dashboard-form" action="dashboard.php" method="post" novalidate>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>" />
          <?php if ($success): ?>
            <div class="form-alert show success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>

          <?php if ($errors): ?>
            <div class="form-alert show error">
              <?php foreach ($errors as $error): ?>
                <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <div class="dashboard-form-grid">
            <div class="form-group">
              <label for="first_name" class="form-label">Nombre</label>
              <input type="text" id="first_name" name="first_name" class="form-input" maxlength="80" minlength="2" autocomplete="given-name" value="<?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>" required />
            </div>

            <div class="form-group">
              <label for="last_name" class="form-label">Apellido</label>
              <input type="text" id="last_name" name="last_name" class="form-input" maxlength="80" minlength="2" autocomplete="family-name" value="<?= htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8') ?>" required />
            </div>
          </div>

          <div class="dashboard-form-grid">
            <div class="form-group">
              <label for="current_password" class="form-label">Contraseña actual</label>
              <input type="password" id="current_password" name="current_password" class="form-input" autocomplete="current-password" />
            </div>

            <div class="form-group">
              <label for="new_password" class="form-label">Nueva contraseña</label>
              <input type="password" id="new_password" name="new_password" class="form-input" autocomplete="new-password" minlength="8" />
            </div>
          </div>

          <div class="form-group">
            <label for="password_confirmation" class="form-label">Confirmar nueva contraseña</label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-input" autocomplete="new-password" minlength="8" />
          </div>

          <button type="submit" class="btn-primary btn-submit">Guardar cambios →</button>
        </form>
      </div>
    </section>
  </main>
</body>
</html>
