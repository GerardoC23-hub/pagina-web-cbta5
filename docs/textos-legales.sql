-- Textos completos de Aviso de privacidad, Términos y condiciones y Accesibilidad.
-- Reemplaza el contenido que hoy hay en tblweb_secciones (grupo Legal). Se puede volver a editar desde el panel.
-- Formato: "## Título" abre un apartado (sale en el índice), "- " es un punto de lista, [texto](enlace) es un enlace.

UPDATE tblweb_secciones SET titulo = 'Aviso de privacidad', actualizado_en = NOW(), contenido =
'El Centro de Bachillerato Tecnológico Agropecuario No. 5 (CBTa No. 5), de Huejutla de Reyes, Hidalgo, es responsable de los datos personales que se reciben a través de este sitio. Este aviso explica qué datos se recogen, para qué se usan y cómo puedes ejercer tus derechos.

## Datos que recabamos
Solo pedimos los datos necesarios para cada servicio del sitio:
- Formulario de contacto: nombre, correo electrónico, asunto y mensaje.
- Acceso de alumnos: matrícula, nombre y contraseña (se guarda cifrada, nunca en texto simple).
- Personal y directorio: nombre, cargo, correo y teléfono institucional, y fotografía, solo cuando la persona autoriza su publicación.
- Navegación: datos técnicos básicos del equipo para que el sitio funcione y se mantenga seguro.

## Para qué usamos tus datos
- Responder los mensajes que envías desde el formulario de contacto.
- Permitir que los alumnos entren a su espacio y consulten la información que les corresponde.
- Publicar el directorio del plantel con la autorización de cada persona.
- Mantener la seguridad del sitio y mejorar su funcionamiento.

No vendemos ni compartimos tus datos con terceros con fines comerciales.

## Fotografías y publicaciones
Las fotografías de personas y las imágenes de noticias se publican con su crédito. Si una imagen en la que apareces debe retirarse, solicítalo desde la página de [Contacto](publico/contacto/pagina.php) y se retirará a la brevedad.

## Tus derechos
Puedes pedir acceso a tus datos, corregirlos, cancelarlos u oponerte a su uso (derechos ARCO). Para hacerlo, escribe desde la página de [Contacto](publico/contacto/pagina.php) indicando tu nombre y el derecho que quieres ejercer. Te responderemos por el mismo medio.

## Conservación y seguridad
Guardamos los datos solo el tiempo necesario para el fin con el que se recabaron. Usamos contraseñas cifradas, acceso con usuario para el personal autorizado y bloqueo de la cuenta tras varios intentos fallidos.

## Cambios a este aviso
Si este aviso cambia, publicaremos la nueva versión en esta página con su fecha de actualización. Para más información sobre el uso del sitio consulta los [Términos y condiciones](publico/legales/terminos.php).'
WHERE clave = 'legal_privacidad' AND grupo = 'Legal';

UPDATE tblweb_secciones SET titulo = 'Términos y condiciones', actualizado_en = NOW(), contenido =
'Al usar el sitio del CBTa No. 5 aceptas estas condiciones. Si no estás de acuerdo con ellas, te pedimos no utilizarlo.

## Uso del sitio
El sitio ofrece información del plantel y servicios para alumnos y personal. Debes usarlo de forma respetuosa y para los fines para los que fue creado.

## Cuentas de alumnos
- Tu matrícula y contraseña son personales: no las compartas con nadie.
- Eres responsable de lo que se haga con tu cuenta.
- Si sospechas que alguien más entró con tu cuenta, cambia tu contraseña y avísanos desde [Contacto](publico/contacto/pagina.php).
- El plantel puede bloquear una cuenta cuando detecte un uso indebido.

## Contenido del sitio
Los textos, imágenes, logotipos y documentos publicados pertenecen al CBTa No. 5 o a sus autores, que aparecen en el crédito. Puedes consultarlos y compartir el enlace, pero no copiarlos para fines comerciales sin autorización.

## Conductas no permitidas
- Intentar entrar a cuentas o áreas del sitio sin permiso.
- Enviar mensajes ofensivos, falsos o con contenido ajeno al plantel.
- Afectar el funcionamiento del sitio o intentar vulnerar su seguridad.

## Enlaces a otros sitios
El sitio incluye enlaces de interés a páginas externas. El CBTa No. 5 no controla su contenido ni se hace responsable de él.

## Disponibilidad
Procuramos que el sitio funcione siempre, pero puede haber interrupciones por mantenimiento o fallas ajenas al plantel.

## Cambios y contacto
Estas condiciones pueden actualizarse; la versión vigente es la que aparece aquí con su fecha. Para dudas escribe desde [Contacto](publico/contacto/pagina.php). El tratamiento de tus datos se explica en el [Aviso de privacidad](publico/legales/privacidad.php).'
WHERE clave = 'legal_terminos' AND grupo = 'Legal';

UPDATE tblweb_secciones SET titulo = 'Accesibilidad', actualizado_en = NOW(), contenido =
'El CBTa No. 5 quiere que su sitio pueda ser usado por todas las personas, con o sin discapacidad, y desde cualquier dispositivo.

## Nuestro compromiso
Trabajamos para que las páginas sean claras, tengan buen contraste y se entiendan fácilmente. Seguimos como guía las pautas de accesibilidad web WCAG 2.1, nivel AA.

## Qué hemos incluido
- Navegación completa con el teclado, con el foco visible en cada elemento.
- Texto alternativo en las imágenes y fotografías.
- Encabezados ordenados y un enlace para saltar directo al contenido principal.
- Colores con contraste suficiente y textos que se pueden ampliar sin perder información.
- Formularios con etiquetas claras y mensajes de error cortos.
- Diseño que se adapta a celulares, tabletas y computadoras.

## Cómo adaptar el sitio a tus necesidades
- Aumenta el tamaño del texto con el zoom de tu navegador (Ctrl y +).
- Usa un lector de pantalla, que puede leer todas las páginas del sitio.
- Navega solo con el teclado usando las teclas Tab, Enter y Esc.

## Limitaciones conocidas
Algunos documentos en PDF o imágenes subidos por el plantel pueden no ser totalmente accesibles. Estamos trabajando para mejorarlos.

## Cuéntanos tu experiencia
Si encuentras una página que no puedes usar, escríbenos desde [Contacto](publico/contacto/pagina.php) indicando la página y el problema. Si lo necesitas, te daremos la información por otro medio. También puedes consultar el [Mapa del sitio](publico/mapa-del-sitio/pagina.php) para encontrar todas las páginas.'
WHERE clave = 'legal_accesibilidad' AND grupo = 'Legal';
