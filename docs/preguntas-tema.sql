-- Preguntas frecuentes: agrega el tema de cada pregunta (para el filtro del sitio).
-- 1. Ejecutar una sola vez en la base u408544566_proyecto_cbta5.
ALTER TABLE tblweb_preguntas
    ADD COLUMN tema VARCHAR(60) NOT NULL DEFAULT 'General' AFTER pregunta;

-- 2. Asignar tema a las preguntas que ya existen (se revisan después desde el panel).
UPDATE tblweb_preguntas SET tema = 'Acceso de alumnos'
 WHERE pregunta LIKE '%acceso%' OR pregunta LIKE '%matrícula%' OR pregunta LIKE '%iniciar sesión%';
UPDATE tblweb_preguntas SET tema = 'Contraseña'
 WHERE pregunta LIKE '%contraseña%' OR pregunta LIKE '%clave%';
UPDATE tblweb_preguntas SET tema = 'Inscripción'
 WHERE pregunta LIKE '%inscrib%' OR pregunta LIKE '%inscripción%' OR pregunta LIKE '%nuevo ingreso%';
UPDATE tblweb_preguntas SET tema = 'Documentos'
 WHERE pregunta LIKE '%documento%' OR pregunta LIKE '%constancia%' OR pregunta LIKE '%certificado%';
UPDATE tblweb_preguntas SET tema = 'Solicitudes'
 WHERE pregunta LIKE '%solicitud%' OR pregunta LIKE '%trámite%';
