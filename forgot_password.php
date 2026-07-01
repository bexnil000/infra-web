<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/mail.php';

if (is_authenticated()) {
    header('Location: dashboard.php');
    exit;
}

$email = '';
$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'La sesión expiró. Actualiza la página e intenta nuevamente.';
    }

    $email = strtolower(trim($_POST['email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Ingresa un correo electrónico válido.';
    }

    if (!$errors) {
        $user = supabase_select_one(
            'users',
            ['email' => $email],
            'id,first_name,last_name,email,correo_verificado'
        );

        // Respuesta genérica para no revelar si el correo existe.
        $success = 'Si el correo existe y está verificado, recibirás un enlace para restablecer tu contraseña.';

        if ($user && ($user['correo_verificado'] === true || (int) $user['correo_verificado'] === 1)) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expiresAt = (new DateTimeImmutable('+60 minutes'))->format(DateTimeInterface::ATOM);
            $createdReset = false;

            try {
                supabase_delete('password_resets', ['user_id' => (string) $user['id']]);
                supabase_insert('password_resets', [
                    'user_id' => (int) $user['id'],
                    'token_hash' => $tokenHash,
                    'expires_at' => $expiresAt,
                ]);
                $createdReset = true;

                $deliveryMode = send_password_reset_email(
                    $user['email'],
                    trim($user['first_name'] . ' ' . $user['last_name']),
                    $token
                );

                if ($deliveryMode === 'local_log') {
                    $success = 'Gmail SMTP no está configurado. El enlace de recuperación se guardó en storage/mail.log.';
                }
            } catch (Throwable $exception) {
                if ($createdReset) {
                    supabase_delete('password_resets', ['user_id' => (string) $user['id']]);
                }

                $errors[] = 'No se pudo enviar el correo de recuperación. Revisa la configuración de Supabase o SMTP.';
                $success = null;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Recuperar contraseña — NEXCORE</title>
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
          <span class="section-label">— Recuperación</span>
          <h1 class="section-title">Olvidé mi <em>contraseña</em></h1>
          <p class="section-sub">Te enviaremos un enlace temporal para crear una nueva contraseña.</p>
        </div>

        <form class="contact-form auth-form" action="forgot_password.php" method="post" novalidate>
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

          <div class="form-group">
            <label for="email" class="form-label">Correo electrónico</label>
            <input type="email" id="email" name="email" class="form-input" maxlength="150" autocomplete="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required />
          </div>

          <button type="submit" class="btn-primary btn-submit">Enviar enlace →</button>
        </form>
      </div>
    </section>
  </main>
</body>
</html>
