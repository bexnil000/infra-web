<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/csrf.php';

if (login_from_remember_cookie()) {
    header('Location: dashboard.php');
    exit;
}

$email = '';
$errors = [];
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'La sesión expiró. Actualiza la página e intenta nuevamente.';
    }

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Ingresa un correo electrónico válido.';
    }

    if ($password === '') {
        $errors[] = 'Ingresa tu contraseña.';
    }

    if (!$errors) {
        $user = supabase_select_one(
            'users',
            ['email' => $email],
            'id,first_name,last_name,email,password,correo_verificado,is_admin'
        );

        if ($user && password_verify($password, $user['password'])) {
            if (!($user['correo_verificado'] === true || (int) $user['correo_verificado'] === 1)) {
                $errors[] = 'Debes confirmar tu correo electrónico antes de iniciar sesión.';
            } elseif (!($user['is_admin'] === true || (int) $user['is_admin'] === 1)) {
                $errors[] = 'Tu cuenta no tiene permisos de administrador.';
            } else {
                login_user($user);

                if ($remember) {
                    remember_user((int) $user['id']);
                } else {
                    forget_remembered_user();
                }

                header('Location: dashboard.php');
                exit;
            }
        }

        if (!$errors) {
            $errors[] = 'Correo o contraseña incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Iniciar sesión — NEXCORE</title>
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
        <a href="register.php" class="nav-cta">Registrarse</a>
      </nav>
    </div>
  </header>

  <main class="auth-page">
    <section class="section auth-section">
      <div class="section-inner auth-shell">
        <div class="auth-copy">
          <span class="section-label">— Sesión privada</span>
          <h1 class="section-title">Entrar al <em>panel</em></h1>
          <p class="section-sub">Accede con tu correo y contraseña para consultar el área privada.</p>
        </div>

        <form class="contact-form auth-form" action="login.php" method="post" novalidate>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>" />
          <?php if ($flash): ?>
            <div class="form-alert show <?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>">
              <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            </div>
          <?php endif; ?>

          <?php if ($errors): ?>
            <div class="form-alert show error">
              <?php foreach ($errors as $error): ?>
                <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <div class="form-group">
            <label for="email" class="form-label">Correo electrónico</label>
            <input type="email" id="email" name="email" class="form-input" maxlength="150" autocomplete="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required />
          </div>

          <div class="form-group">
            <label for="password" class="form-label">Contraseña</label>
            <input type="password" id="password" name="password" class="form-input" autocomplete="current-password" required />
          </div>

          <label class="auth-checkbox" for="remember">
            <input type="checkbox" id="remember" name="remember" value="1" />
            <span>Recordar usuario</span>
          </label>

          <a href="forgot_password.php" class="auth-link">Olvidé mi contraseña</a>

          <button type="submit" class="btn-primary btn-submit">Iniciar sesión →</button>
        </form>
      </div>
    </section>
  </main>
</body>
</html>
