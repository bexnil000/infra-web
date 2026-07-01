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

$firstName = '';
$lastName = '';
$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'La sesión expiró. Actualiza la página e intenta nuevamente.';
    }

    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';

    // Validaciones de backend: nunca confiar solo en el navegador.
    if (strlen($firstName) < 2 || strlen($firstName) > 80) {
        $errors[] = 'El nombre debe tener entre 2 y 80 caracteres.';
    }

    if (strlen($lastName) < 2 || strlen($lastName) > 80) {
        $errors[] = 'El apellido debe tener entre 2 y 80 caracteres.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Ingresa un correo electrónico válido.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'La contraseña debe tener al menos 8 caracteres.';
    }

    if ($password !== $passwordConfirmation) {
        $errors[] = 'Las contraseñas no coinciden.';
    }

    if (!$errors) {
        $existingUser = supabase_select_one('users', ['email' => $email], 'id');

        if ($existingUser) {
            $errors[] = 'Ya existe una cuenta registrada con ese correo.';
        } else {
            $verificationToken = bin2hex(random_bytes(32));
            $createdUser = null;

            try {
                $createdUser = supabase_insert('users', [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'email_verification_token' => hash('sha256', $verificationToken),
                    'correo_verificado' => false,
                ]);

                $deliveryMode = send_verification_email(
                    $email,
                    $firstName . ' ' . $lastName,
                    $verificationToken
                );

                if ($deliveryMode === 'local_log') {
                    set_flash('success', 'Cuenta creada correctamente. Como Gmail SMTP no está configurado, el enlace de verificación se guardó en storage/mail.log.');
                } else {
                    set_flash('success', 'Cuenta creada correctamente. Revisa tu correo para confirmar la cuenta antes de iniciar sesión.');
                }
                header('Location: login.php');
                exit;
            } catch (Throwable $exception) {
                if ($createdUser && isset($createdUser['id'])) {
                    supabase_delete('users', ['id' => (string) $createdUser['id']]);
                }

                $errors[] = 'No se pudo completar el registro. Revisa la configuración de Supabase o SMTP e intenta nuevamente.';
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
  <title>Registro — NEXCORE</title>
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
          <span class="section-label">— Acceso seguro</span>
          <h1 class="section-title">Crear cuenta <em>NEXCORE</em></h1>
          <p class="section-sub">Registra tus datos para acceder al panel privado de infraestructura.</p>
        </div>

        <form class="contact-form auth-form" id="registerForm" action="register.php" method="post" novalidate>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>" />
          <?php if ($errors): ?>
            <div class="form-alert show error">
              <?php foreach ($errors as $error): ?>
                <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <div class="form-group">
            <label for="first_name" class="form-label">Nombre</label>
            <input
              type="text"
              id="first_name"
              name="first_name"
              class="form-input"
              maxlength="80"
              minlength="2"
              autocomplete="given-name"
              value="<?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>"
              required
            />
            <span class="form-error" id="error-first-name"></span>
          </div>

          <div class="form-group">
            <label for="last_name" class="form-label">Apellido</label>
            <input
              type="text"
              id="last_name"
              name="last_name"
              class="form-input"
              maxlength="80"
              minlength="2"
              autocomplete="family-name"
              value="<?= htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8') ?>"
              required
            />
            <span class="form-error" id="error-last-name"></span>
          </div>

          <div class="form-group">
            <label for="email" class="form-label">Correo electrónico</label>
            <input
              type="email"
              id="email"
              name="email"
              class="form-input"
              maxlength="150"
              autocomplete="email"
              value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
              required
            />
            <span class="form-error" id="error-register-email"></span>
          </div>

          <div class="form-group">
            <label for="password" class="form-label">Contraseña</label>
            <input
              type="password"
              id="password"
              name="password"
              class="form-input"
              autocomplete="new-password"
              minlength="8"
              required
            />
            <span class="form-error" id="error-password"></span>
          </div>

          <div class="form-group">
            <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
            <input
              type="password"
              id="password_confirmation"
              name="password_confirmation"
              class="form-input"
              autocomplete="new-password"
              minlength="8"
              required
            />
            <span class="form-error" id="error-password-confirmation"></span>
          </div>

          <div id="register-alert" class="form-alert" role="alert" aria-live="polite"></div>

          <button type="submit" class="btn-primary btn-submit">Crear cuenta →</button>
        </form>
      </div>
    </section>
  </main>

  <script>
    (function initRegisterValidation() {
      const form = document.getElementById('registerForm');
      if (!form) return;

      const firstName = document.getElementById('first_name');
      const lastName = document.getElementById('last_name');
      const email = document.getElementById('email');
      const password = document.getElementById('password');
      const confirmation = document.getElementById('password_confirmation');
      const alertBox = document.getElementById('register-alert');

      function isValidEmail(value) {
        return /^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/.test(value);
      }

      function setError(input, id, message) {
        const error = document.getElementById(id);
        if (error) error.textContent = message;
        input.classList.toggle('error', Boolean(message));
        input.classList.toggle('success', !message && input.value.trim() !== '');
      }

      function validate() {
        let valid = true;
        alertBox.className = 'form-alert';
        alertBox.textContent = '';

        if (firstName.value.trim().length < 2) {
          setError(firstName, 'error-first-name', 'El nombre debe tener al menos 2 caracteres.');
          valid = false;
        } else {
          setError(firstName, 'error-first-name', '');
        }

        if (lastName.value.trim().length < 2) {
          setError(lastName, 'error-last-name', 'El apellido debe tener al menos 2 caracteres.');
          valid = false;
        } else {
          setError(lastName, 'error-last-name', '');
        }

        if (!isValidEmail(email.value.trim())) {
          setError(email, 'error-register-email', 'Ingresa un correo electrónico válido.');
          valid = false;
        } else {
          setError(email, 'error-register-email', '');
        }

        if (password.value.length < 8) {
          setError(password, 'error-password', 'La contraseña debe tener al menos 8 caracteres.');
          valid = false;
        } else {
          setError(password, 'error-password', '');
        }

        if (confirmation.value !== password.value) {
          setError(confirmation, 'error-password-confirmation', 'Las contraseñas no coinciden.');
          valid = false;
        } else {
          setError(confirmation, 'error-password-confirmation', '');
        }

        return valid;
      }

      [firstName, lastName, email, password, confirmation].forEach(input => {
        input.addEventListener('blur', validate);
      });

      form.addEventListener('submit', event => {
        if (!validate()) {
          event.preventDefault();
          alertBox.textContent = 'Por favor corrige los errores antes de continuar.';
          alertBox.className = 'form-alert show error';
        }
      });
    })();
  </script>
</body>
</html>
