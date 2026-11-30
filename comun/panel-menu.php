<?php
// Panel sections. One page per module, grouped in folders under admin/ ('file' is relative to admin/).
// 'roles' = who can see and open it. 'group' = heading in the side menu.
return [
    ['id' => 'inicio', 'label' => 'Inicio', 'file' => 'index.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Principal', 'icon' => 'home'],
    ['id' => 'carrusel', 'label' => 'Carrusel del inicio', 'file' => 'carrusel/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Contenido', 'icon' => 'image'],
    ['id' => 'noticias', 'label' => 'Noticias y avisos', 'file' => 'noticias/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Contenido', 'icon' => 'news'],
    ['id' => 'clubes', 'label' => 'Clubes', 'file' => 'clubes/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Contenido', 'icon' => 'club'],
    ['id' => 'actividades', 'label' => 'Actividades', 'file' => 'actividades/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Contenido', 'icon' => 'calendar'],
    ['id' => 'oferta', 'label' => 'Oferta y nuevo ingreso', 'file' => 'oferta/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Contenido', 'icon' => 'book'],
    ['id' => 'productos', 'label' => 'Productos', 'file' => 'productos/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Contenido', 'icon' => 'box'],
    ['id' => 'preguntas', 'label' => 'Preguntas frecuentes', 'file' => 'preguntas/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Contenido', 'icon' => 'info'],
    ['id' => 'servicios', 'label' => 'Servicios', 'file' => 'servicios/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Contenido', 'icon' => 'tool'],
    ['id' => 'nosotros', 'label' => 'Nosotros', 'file' => 'nosotros/pagina.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Información', 'icon' => 'info'],
    ['id' => 'personal', 'label' => 'Personal y directorio', 'file' => 'personal/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Información', 'icon' => 'staff'],
    ['id' => 'contacto', 'label' => 'Datos de contacto', 'file' => 'contacto/pagina.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Información', 'icon' => 'phone'],
    ['id' => 'documentos', 'label' => 'Documentos y materiales', 'file' => 'documentos/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Información', 'icon' => 'file'],
    ['id' => 'legales', 'label' => 'Avisos legales', 'file' => 'legales/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Información', 'icon' => 'shield'],
    ['id' => 'galeria', 'label' => 'Galería', 'file' => 'galeria/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Información', 'icon' => 'image'],
    ['id' => 'mensajes', 'label' => 'Mensajes y solicitudes', 'file' => 'mensajes/lista.php', 'roles' => ['Administrador', 'Editor'], 'group' => 'Atención', 'icon' => 'mail'],
    ['id' => 'alumnos', 'label' => 'Cuentas de alumnos', 'file' => 'alumnos/lista.php', 'roles' => ['Administrador'], 'group' => 'Administración', 'icon' => 'user'],
    ['id' => 'usuarios', 'label' => 'Usuarios del panel', 'file' => 'usuarios/lista.php', 'roles' => ['Administrador'], 'group' => 'Administración', 'icon' => 'shield'],
    ['id' => 'bitacora', 'label' => 'Bitácora', 'file' => 'bitacora/lista.php', 'roles' => ['Administrador'], 'group' => 'Administración', 'icon' => 'list'],
];
