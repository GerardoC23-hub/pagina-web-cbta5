<?php
// Cierra solo la sesión del alumno 
session_start();
unset($_SESSION['student'], $_SESSION['student_last_seen'], $_SESSION['student_must_change'], $_SESSION['student_notice']);
session_regenerate_id(true);

header('Location: ../../pages/acceso.php');
exit;
