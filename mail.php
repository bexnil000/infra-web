<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/**
 * Configuracion SMTP de Gmail.
 * Usa una contraseña de aplicacion de Google, no tu contraseña personal.
 */
const MAIL_HOST = 'smtp.gmail.com';
const MAIL_PORT = 587;
const MAIL_USERNAME = 'tu_correo@gmail.com';
const MAIL_PASSWORD = 'tu_password_de_aplicacion';
const MAIL_FROM_ADDRESS = 'tu_correo@gmail.com';
const MAIL_FROM_NAME = 'NEXCORE';

function mail_uses_placeholder_config(): bool
{
    return MAIL_USERNAME === 'tu_correo@gmail.com'
        || MAIL_PASSWORD === 'tu_password_de_aplicacion'
        || MAIL_FROM_ADDRESS === 'tu_correo@gmail.com';
}

function app_base_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

    return $scheme . '://' . $host . ($path === '' ? '' : $path);
}

function create_mailer(): PHPMailer
{
    $autoload = __DIR__ . '/vendor/autoload.php';

    if (!file_exists($autoload)) {
        throw new RuntimeException('PHPMailer no esta instalado. Ejecuta: composer install');
    }

    require_once $autoload;

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = MAIL_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = MAIL_USERNAME;
    $mail->Password = MAIL_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = MAIL_PORT;
    $mail->CharSet = 'UTF-8';
    $mail->SMTPDebug = SMTP::DEBUG_OFF;
    $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);

    return $mail;
}

function write_local_mail(string $email, string $subject, string $body): void
{
    $storagePath = __DIR__ . '/storage';

    if (!is_dir($storagePath)) {
        mkdir($storagePath, 0775, true);
    }

    $entry = str_repeat('=', 72) . PHP_EOL
        . 'Fecha: ' . date('Y-m-d H:i:s') . PHP_EOL
        . 'Para: ' . $email . PHP_EOL
        . 'Asunto: ' . $subject . PHP_EOL
        . PHP_EOL
        . strip_tags(str_replace(['<br>', '<br/>', '<br />'], PHP_EOL, $body)) . PHP_EOL
        . PHP_EOL;

    file_put_contents($storagePath . '/mail.log', $entry, FILE_APPEND);
}

function deliver_email(string $email, string $fullName, string $subject, string $htmlBody, string $altBody): string
{
    if (mail_uses_placeholder_config()) {
        write_local_mail($email, $subject, $htmlBody . PHP_EOL . $altBody);
        return 'local_log';
    }

    $mail = create_mailer();
    $mail->addAddress($email, $fullName);
    $mail->Subject = $subject;
    $mail->isHTML(true);
    $mail->Body = $htmlBody;
    $mail->AltBody = $altBody;
    $mail->send();

    return 'smtp';
}

function send_verification_email(string $email, string $fullName, string $token): string
{
    $verificationUrl = app_base_url() . '/verificar.php?token=' . urlencode($token);
    $safeName = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($verificationUrl, ENT_QUOTES, 'UTF-8');
    $subject = 'Confirma tu correo en NEXCORE';
    $htmlBody = "
        <h2>Confirma tu correo</h2>
        <p>Hola {$safeName}, gracias por registrarte en NEXCORE.</p>
        <p>Para activar tu cuenta, confirma tu correo desde este enlace:</p>
        <p><a href=\"{$safeUrl}\">Verificar correo</a></p>
        <p>Si el boton no funciona, copia y pega esta URL en tu navegador:</p>
        <p>{$safeUrl}</p>
    ";
    $altBody = "Hola {$fullName}, confirma tu correo visitando: {$verificationUrl}";

    return deliver_email($email, $fullName, $subject, $htmlBody, $altBody);
}

function send_password_reset_email(string $email, string $fullName, string $token): string
{
    $resetUrl = app_base_url() . '/reset_password.php?token=' . urlencode($token);
    $safeName = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
    $subject = 'Restablece tu contraseña en NEXCORE';
    $htmlBody = "
        <h2>Restablecer contraseña</h2>
        <p>Hola {$safeName}, recibimos una solicitud para cambiar tu contraseña.</p>
        <p>Este enlace es temporal y caduca en 60 minutos:</p>
        <p><a href=\"{$safeUrl}\">Crear nueva contraseña</a></p>
        <p>Si no solicitaste este cambio, puedes ignorar este correo.</p>
        <p>{$safeUrl}</p>
    ";
    $altBody = "Hola {$fullName}, restablece tu contraseña visitando: {$resetUrl}";

    return deliver_email($email, $fullName, $subject, $htmlBody, $altBody);
}
