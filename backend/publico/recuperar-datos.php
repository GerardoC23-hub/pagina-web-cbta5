<?php
// Datos de recuperar contraseña
$sent  = isset($_GET['enviado']);
$error = $_SESSION['student_error'] ?? '';
unset($_SESSION['student_error']);
