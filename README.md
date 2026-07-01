# NEXCORE - PHP 8.2 + Supabase

## Instalacion

1. Sube la carpeta `infra-web` a un servidor o hosting con PHP 8.2+.
2. Asegurate de que el servidor apunte al directorio del proyecto.
3. Crea un proyecto en Supabase.
4. En Supabase, abre SQL Editor y ejecuta `supabase_schema.sql`.
5. En `config/database.php`, configura:

```text
SUPABASE_URL = Project URL
SUPABASE_SERVICE_ROLE_KEY = service_role key
```

La `service_role key` debe permanecer solo en PHP del servidor. No la uses en JavaScript ni la publiques.

6. Instala PHPMailer desde la carpeta del proyecto:

```text
composer install
```

7. Configura Gmail SMTP en `mail.php`:

```text
MAIL_USERNAME = tu correo Gmail
MAIL_PASSWORD = contraseña de aplicacion de Google
MAIL_FROM_ADDRESS = el mismo correo remitente
```

Si dejas los datos de ejemplo, el sistema funcionara en modo local y guardara los enlaces de verificacion/recuperacion en `storage/mail.log`.

## Crear tu usuario administrador

1. Registra tu cuenta desde `register.php`.
2. Verifica tu correo usando el enlace recibido o el enlace guardado en `storage/mail.log`.
3. En Supabase SQL Editor ejecuta:

```sql
update public.users
set is_admin = true
where email = 'tu-correo@gmail.com';
```

Solo los usuarios con `is_admin = true` pueden iniciar sesion y acceder al panel protegido.

## Funcionalidad

- Registro de usuarios con `password_hash()`.
- Acceso privado solo para administradores (`is_admin = true`).
- Validacion de correos duplicados en Supabase.
- Inicio y cierre de sesion con sesiones PHP.
- Opcion de recordar usuario con token seguro en Supabase.
- Verificacion de correo con PHPMailer y Gmail SMTP.
- Recuperacion de contraseña por correo con token temporal.
- Middleware para proteger `dashboard.php`.
- Panel de usuario protegido para consultar y editar perfil.
- Proteccion CSRF en formularios POST.
- Formulario de contacto guardado en Supabase.
- Cliente REST centralizado en `config/database.php`.
