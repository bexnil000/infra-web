<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$type = 'error';
$message = 'El enlace de verificación no es válido o ya fue utilizado.';

$token = trim($_GET['token'] ?? '');

if ($token !== '') {
    $tokenHash = hash('sha256', $token);
    $user = supabase_select_one(
        'users',
        ['email_verification_token' => $tokenHash],
        'id,correo_verificado'
    );

    if ($user && !($user['correo_verificado'] === true || (int) $user['correo_verificado'] === 1)) {
        supabase_update('users', ['id' => (string) $user['id']], [
            'correo_verificado' => true,
            'email_verified_at' => (new DateTimeImmutable())->format(DateTimeInterface::ATOM),
            'email_verification_token' => null,
        ]);

        $type = 'success';
        $message = 'Correo verificado correctamente. Ahora puedes iniciar sesión.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Verificar correo — NEXCORE</title>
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
          <span class="section-label">— Verificación</span>
          <h1 class="section-title">Confirmar <em>correo</em></h1>
          <p class="section-sub">Validamos tu enlace de confirmación para activar el acceso a tu cuenta.</p>
        </div>

        <div class="contact-form auth-form">
          <div class="form-alert show <?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
          </div>
          <a href="login.php" class="btn-primary btn-submit">Ir al login →</a>
        </div>
      </div>
    </section>
  </main>
</body>
</html>
