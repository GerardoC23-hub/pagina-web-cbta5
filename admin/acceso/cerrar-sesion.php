<?php
require_once __DIR__ . '/../../comun/sesion-segura.php';

startSecureSession();
session_unset();
session_destroy();
header('Location: iniciar-sesion.php');
exit;
