# Guía del Sistema de Autenticación y MFA

Este documento describe el funcionamiento del nuevo sistema de autenticación de Dashboard Aparcabicis.

## 1. Características Principales
- **MFA Obligatorio**: Autenticación de doble factor vía Email activada por defecto. (Configurable en `config/config.php` modificando `MFA_OBLIGATORIO`).
- **Seguridad en Sesiones**: Fijación de sesión, protección contra XSS e inactividad (Expira en 5 minutos de inactividad).
- **Protección contra Fuerza Bruta**: Implementación de limitación de solicitudes (Rate Limiting) y bloqueo de cuenta automático tras 5 intentos fallidos.
- **CSRF Tokens**: Protección contra falsificación de solicitudes entre sitios para formularios.
- **Logs de Seguridad**: Trazabilidad detallada gracias a la tabla `log_accesos`.

## 2. Flujo de Login
1. El usuario navega a `auth/login.php` e introduce usuario y contraseña válidos.
2. Si las credenciales son correctas, se envía un correo con un pin numérico de 6 dígitos.
3. El sistema redirige a `auth/verificar_mfa.php`.
4. El usuario introduce el pin de 6 dígitos antes de que su tiempo útil expire (5 minutos).
5. Tras validar el código o en caso de reenviar múltiples correos, el sistema concede acceso creando la sesión asegurada y el usuario es dirigido al `index.php`.

## 3. Rate Limits Activos contra Abuso
- **Login**: Máximo de 5 intentos de credenciales cada 15 minutos por IP.
- **MFA**: Máximo de 3 intentos de validación incorrecta antes de bloquear la cuenta por 15 minutos exigiendo recuperar credenciales.
- **Reenvío**: Cooldown local exigido y rate limiting implementado antes de permitir enviar el email de MFA nuevamente.
- **Recuperación**: Peticiones limitadas por hora para prevenir abuso del servidor SMTP hacia el endpoint de reseteo.

## 4. Gestión de Acceso 
A los endpoints de la ruta `api/` se les ha acoplado un import al auth (`requerirAutenticacion`). Mientras tanto que a los archivos pertenecientes a `api/usuarios/` se les configuró un control de roles (`verificarRol`) indicando que solamente `admin` o `supervisor` pueden despachar las funciones.

## 5. Cambios requeridos para Producción
1. Configuración de Email: Asegurar credenciales de GMail sin test account. (En `config/email.php`).
2. Cookie Strict: En `config/session.php` modificar `ini_set('session.cookie_secure', 0);` a `1` una vez activado un proxy para HTTPS.
