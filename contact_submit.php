<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/csrf.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(419);
    echo json_encode(['ok' => false, 'message' => 'La sesión expiró. Actualiza la página e intenta nuevamente.']);
    exit;
}

$name = trim($_POST['nombre'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$company = trim($_POST['empresa'] ?? '');
$message = trim($_POST['mensaje'] ?? '');
$errors = [];

if (strlen($name) < 2 || strlen($name) > 100) {
    $errors[] = 'El nombre debe tener entre 2 y 100 caracteres.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    $errors[] = 'Ingresa un correo electrónico válido.';
}

if (strlen($company) > 100) {
    $errors[] = 'La empresa no puede superar 100 caracteres.';
}

if (strlen($message) < 10 || strlen($message) > 1000) {
    $errors[] = 'El mensaje debe tener entre 10 y 1000 caracteres.';
}

if ($errors) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => implode(' ', $errors)]);
    exit;
}

supabase_insert('contact_messages', [
    'name' => $name,
    'email' => $email,
    'company' => $company !== '' ? $company : null,
    'message' => $message,
]);

echo json_encode([
    'ok' => true,
    'message' => 'Mensaje enviado. Nuestro equipo te contactará en menos de 4 horas.',
]);
