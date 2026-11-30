<?php
// Inicia la sesión con la cookie protegida: JavaScript no puede leerla
// y el navegador no la manda desde formularios de otros sitios.
function startSecureSession(): void
{
  if (session_status() !== PHP_SESSION_NONE) {
    return;
  }

  $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

  session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  ini_set('session.use_strict_mode', '1');
  session_start();
}
