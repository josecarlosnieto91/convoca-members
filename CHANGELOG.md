## [2.16.62] — 2027-01-01

### Corregido

- **#223** — Desinstalar deja huérfanos los CPT proyecto, registro_hora y convoca_documento y la carpeta uploads/convoca-documentos
- **#224** — uninstall.php no borra convoca_email_templates_locale ni convoca_email_templates_version
- **#225** — La tabla convoca_cifrado_previo sobrevive a la desinstalación
- **#226** — La suite de integración no prueba WordPress y ABSPATH se define dos veces
- **#227** — La matriz de PHPUnit en CI no cubre PHP 8.4/8.5
- **#228** — 14 fichas con estado legacy «pendiente»: «Cambiar estado» sale vacío
- **#231** — 96 fichas con plan legacy «plata»/«oro» abren el editor en «— Seleccionar —» y guardar borra el plan
- **#232** — La barra de contadores dice «Pendientes 0» con 14 fichas en estado «pendiente»
- **#229** — Colisión del id #conv-state-form con convoca-enroll: dos peticiones y un alert falso de «sesión caducada»
- **#230** — Formularios de admin sin etiqueta asociada en Planes, Plantillas de Email, Voluntarios, Campos Voluntariado, ficha e Importar CSV
- **#234** — Voluntarios: reflujo a 1624 px (CSS dentro de un @media sin cerrar), activos en dos tablas y tres estados vacíos
- **#233** — Contraste por debajo de AA en la lista, badges, botón de plantilla CSV, Escritorio y errores del alta
- **#235** — Importar CSV acepta un fichero que no es CSV, dice «0 filas detectadas» sin aviso y el botón de plantilla parece deshabilitado
- **#236** — Alta de socio: «600 000 001» se marca en rojo como inválido al salir del campo aunque el paso avanza
- **#237** — Voluntariado: la Declaración Responsable obligatoria no tiene texto ni enlace y la validación no marca aria-invalid ni mueve el foco
- **#238** — Dos puertas de acceso: con la sesión de WordPress abierta, /mi-area/ sigue pidiendo credenciales y /mi-perfil/ manda a wp-login.php
- **#239** — Jerarquía de encabezados en admin y Mi área: botones dentro del h1, saltos h1→h3 y dos h1
- **#240** — El listado de socios aprieta 13 columnas a 1440: «Consentimi ento», correos en tres líneas y acciones apiladas
- **#241** — Coherencia: h1 de Voluntarios con el nombre del sitio, logo de cliente en Ajustes y «Añadir horas»/«Añadir proyecto» en el submenú

## [2.16.61] — 2026-12-22

### Corregido

- **H-028** — El borrado GDPR no deja la ficha en baja ni limpia todos los datos personales
- **H-029** — Un socio activo cualquiera puede autoaprobarse como voluntario desde el panel
- **H-030** — La renovación automática sin token crea un pago y un correo nuevos cada día
- **H-113** — El DNI del tutor de un menor se guarda en claro y no se borra
- **H-114** — Los socios importados por CSV quedan activos pero sin cuenta de WordPress
- **H-115** — Los recordatorios de pago se quedan atascados en los 50 primeros socios pendientes
- **H-116** — Guardar Ajustes generales ignora sanitize_settings y rompe Enlaces del panel y el checkbox de copia
- **H-117** — La página de Webhooks no se navega: el menú registra conv-webhooks y todos los enlaces usan convoca-webhooks
- **H-118** — deploy.yml publica sin vendor: el plugin no podría cargar sus clases
- **H-188** — La comprobación de origen no cubre todos los POST con check_member_auth
- **H-190** — El alta anónima solo rechaza cuentas con manage_options, no otros roles de gestión
- **H-191** — README/readme.txt y Ajustes contradicen al código (PRO, requisitos, versiones y texto corrupto)
- **H-192** — La exportación CSV descifra DNI sin dejar auditoría y exporta las notas cifradas

## [2.16.60] — 2026-12-12

### Cambiado

- **Desinstalacion completa: la pagina del justificante**
- La opcion convoca_members_justificante_page se quedaba en la base.

## [2.16.59] — 2026-12-12

### Cambiado

- **El aviso de altas pendientes responde fuera del panel de admin**
- Mismo motivo que en gateway: el filtro vivia dentro de is_admin().

## [2.16.58] — 2026-12-12

### Cambiado

- **Altas pendientes de pago y documentacion en el panel**
- core#150: contador unico compartido con el widget del panel de members.

## [2.16.57] — 2026-12-12

### Cambiado

- **Capacidades propias por modulo: el monitor deja de necesitar las del blog**
- core#148: actividad, centro_turno y los CPT de cursos ya no usan capability_type post; el rol monitor_actividad pierde las ocho primitivas *_posts y las pantallas del modulo pasan a su capacidad real.

## [2.16.56] — 2026-12-11

### Cambiado

- **Un solo alta en el menu de Miembros**
- members#221: se retira el submenu duplicado «Añadir voluntario»; la URL con el parametro sigue.

## [2.16.55] — 2026-12-11

### Corregido

- **El CSV exporta el DNI y la dirección descifrados** (members#219). Se guardan con `Convoca\Core\Cifrado`
  y el exportador tomaba el meta en crudo: el fichero salía con `enc:v1:…`, inservible fuera del panel y
  peligroso al reimportar.
- **Guardar horas sin los campos opcionales ya no deja avisos** (members#220): `actividad_id` y
  `nota_admin` se leen con `isset`, como `proyecto_id`.

## [2.16.54] — 2026-12-11

### Cambiado

- **Los registros y el estado del sistema se consultan en un solo sitio** (core#144). Este plugin tenía
  su pantalla de logs —un **subconjunto** de la consolidada, con otro formato de fecha y su propio
  botón de purga— y un «Estado del Sistema» que repetía comprobaciones. Las dos salen del menú; sus
  URL (`conv-members-logs`, `conv-members-status`) **redirigen**: a la pantalla única de registros con
  el origen `Members` y al diagnóstico consolidado de Core. Así deja de haber dos entradas llamadas
  «Registros» y una sola forma de borrar.

### Pruebas

- `RegistrosYEstadoUnicosTest`: las dos redirigen con el filtro puesto y ninguna ocupa menú.

## [2.16.53] — 2026-12-11

### Corregido

- **Las tablas del voluntariado no desbordan la pantalla** (members#217): a 1440 la página ganaba 55 px
  de scroll horizontal y el campo de fecha, el menú «⋯» y «Cerrar entrevista» quedaban cortados. Las
  tres tablas del circuito van en `.convoca-tabla-scroll` (scroll propio) y las celdas envuelven en
  vez de `nowrap`; el campo de fecha acota su ancho.

### Pruebas

- `VoluntariosSinDesbordeTest`: las tres tablas con su contenedor y el CSS con `overflow-x: auto` y
  `white-space: normal` en las celdas.

## [2.16.52] — 2026-12-11

### Corregido

- **El título de un proyecto lleva a su ficha** (members#218). `proyecto` no es un CPT público, así que
  `get_edit_post_link()` devuelve vacío y la tabla pintaba `<a href="">`: un enlace que no hacía nada.
  Ahora, cuando WordPress no da enlace, se usa el editor del producto
  (`admin.php?page=conv-proyecto-editor&id=N`) y el valor pasa por `esc_url()`.

### Pruebas

- `ProyectosEnlacesTest`: hay respaldo al editor propio y el enlace se escapa.

## [2.16.51] — 2026-12-11

### Corregido

- **Una sola pantalla para el alta: socios y voluntarios** (members#216). «Añadir voluntario» era una
  página propia que renderizaba el mismo formulario —similitud 1,0, misma longitud— con otra URL: dos
  plantillas para lo mismo y una promesa incumplida. Ahora es el editor común con `&voluntario=1`: el
  título pasa a «Añadir voluntario» y la casilla de voluntariado va marcada. Las URL viejas
  (`page=conv-member-editor-voluntario`) redirigen, para no romper un marcador.

### Pruebas

- `AltaVoluntarioTest`: la entrada del menú apunta al editor con el parámetro, no hay segunda pantalla,
  la URL vieja redirige y el editor entiende el parámetro.

## [2.16.50] — 2026-12-11

### Corregido

- **«Renovar membresía» renueva** (members#214). La URL del endpoint se montaba con un ternario dentro
  del `fetch`: «/me/renovar» solo se añadía cuando `convMiArea` no existía —y siempre existe—, así que
  la petición salía a la raíz del API y devolvía 404. Ahora la URL se compone en PHP (`rest_url` del
  endpoint, con el filtro `convoca_members_url_renovar`) y se embebe entera.
- **El botón de renovar se ve como el resto del área** (members#214): usaba `button button-primary`,
  que son clases del escritorio y no se cargan en el front — salía con el gris del navegador. Nuevo
  `.convoca-boton` en el CSS público, con colores del producto (neutros, no de la paleta de un sitio).
- **Un fallo de renovación explica qué pasó** (members#214): se traduce por estado — sesión caducada,
  renovación no disponible, pasarela caída — y por código. Nunca más un «Error» a secas.
- **El alta de horas no acaba en un 500 por un campo vacío** (members#215): la validación vuelve al
  editor con el aviso y **con lo que se había escrito**, en vez de `wp_die()`.
- **Sin proyectos, la pantalla dice qué falta y lleva a crear el primero** (members#215), en lugar de
  un desplegable vacío.

### Pruebas

- `MiAreaJsTest`: el `fetch` va al endpoint completo, sin ternarios, y el botón usa la clase del
  producto; los fallos tienen frase propia.
- `HorasSinProyectosTest`: aviso y enlace cuando no hay proyectos, validación que vuelve al formulario,
  manejador que tolera la ausencia del campo y la regla de fondo (la junta necesita proyecto, el
  voluntario no).

## [2.16.49] — 2026-12-11

### Corregido

- **Un dato mal escrito en el alta ya no deja el formulario sin responder** (core#143): el sello
  anti-bot se gastaba al validarlo, así que el segundo intento se rechazaba como reenvío. Ahora se
  gasta cuando el alta se acepta, al final del registro.

## [2.16.48] — 2026-12-11

### Corregido

- **Los enlaces de confirmación de correo y teléfono llevan al área del socio** (members#213). Iban
  fijos a `/mi-cuenta/`, que no existe en todos los sitios (en un sitio el área es `/mi-area/`): el
  socio verificaba y aterrizaba en un 404 aunque el dato quedaba guardado. La URL se resuelve ahora
  por la página del área (slug `mi-area`, o la que lleve el shortcode `[convoca_mi_area]`) y el sitio
  puede fijarla con el filtro `convoca_members_area_url`. Se aplica a éxitos y a errores.

### Pruebas

- Tres pruebas nuevas: la URL es la de la página del área, el filtro manda y sin página no se inventa
  `/mi-cuenta/`.

## [2.16.47] — 2026-12-07

### Corregido

- **El número de socio de respaldo devolvía el identificador de otra tabla.** El arreglo de #209 en 2.16.46
  leía `LAST_INSERT_ID()` después de un `INSERT` que **no** pasaba por un `AUTO_INCREMENT`: en ese caso
  MySQL no toca el último identificador de la sesión y la llamada devolvía el de un `INSERT` anterior de la
  misma conexión. Verificado en la demo con la secuencia real: la primera llamada devolvía `65000`.
  Ahora la expresión va en el propio `VALUES` (`LAST_INSERT_ID(1)`), así que las dos ramas —fila nueva y
  fila existente— dejan el valor bueno.

  Salió en 2.16.46 y se vio al comprobarlo en la demo, no en las pruebas: el arnés no tiene MySQL. Por eso
  la secuencia se prueba también contra la base real.

## [2.16.46] — 2026-12-07

### Permisos

- **Reconciliar la ficha exige `gestionar_miembros` (#207).** Pedía `edit_posts`, que la tiene cualquier
  autor, y la acción cambia la condición de socio. Ahora la capacidad del propio plugin, la misma que abre
  el listado.
- **El editor comprueba que el post es una ficha (#208).** `edit_post` solo mira el post concreto: con el
  nonce de una entrada cualquiera se escribían las metas de socio y el título en un post que no es un
  socio. Se comprueba el tipo y se exige además `gestionar_miembros`.

### Datos

- **Cambiar el teléfono borra su verificación (#198).** Un número nuevo heredaba
  `_convoca_telefono_verificado = 1` del anterior y quedaba como comprobado sin comprobarlo.
- **El número de socio de respaldo ya no puede salir duplicado (#209).** El camino de emergencia hacía
  leer-con-cerrojo, actualizar y, si la fila no existía, insertar: dos aprobaciones simultáneas sin fila
  previa leían ambas «no hay» y una chocaba con la clave única sin que nadie lo viera. Ahora una sola
  sentencia, `INSERT … ON DUPLICATE KEY UPDATE option_value = LAST_INSERT_ID(option_value + 1)`.

### Cobros

- **El origen del pago se mira antes del cerrojo (#201).** El cerrojo de deduplicación se toma por
  `$pago_id`, y los identificadores no son únicos entre productos: si members lo tomaba para un pago de
  otro plugin, el suyo —con el mismo número— se descartaba como «ya procesado» y la renovación no se
  registraba.
- **La desinstalación borra todas las ocurrencias del cron (#202).** `wp_clear_scheduled_hook()` sin
  argumentos solo borra las entradas **sin** argumentos; el reintento de pago se programa con cuatro, así
  que seguía disparándose tras desinstalar, llamando a un método que ya no existía. Ahora
  `wp_unschedule_hook()`, que borra el hook entero.

### Certificados y avisos

- **Sin objetivo de horas no hay certificado «completado» (#204).** Un plan sin horas deja el objetivo en
  0, y `0 >= 0` daba por completado a quien no había hecho ninguna.
- **El límite de avisos tiene tope: 100 (#203).** `?limit=999999` volcaba la ficha entera en una
  respuesta.

### Rendimiento

- **La exportación de socios va por lotes de 200 (#211).** Traía todos los `WP_Post` a memoria y cada fila
  resolvía sus metas una a una; ahora se pagina y se priman las metas del lote con una consulta.
- **El desplegable del editor de horas está acotado a 500 (#211).** Cargaba todas las fichas con sus metas
  en cada visita, para pintar títulos.

### Mensajes

- **El aviso de la modalidad Juvenil dice la condición que se aplica (#205).** Decía «menores de 30» y el
  código rechaza a partir de 31: quien tenía 30 leía una condición que no era la suya. Se corrige el
  mensaje, no la condición — cambiarla habría dejado fuera a quien hoy se admite.

### Traducciones

Catálogo al día: se incorporan siete cadenas que faltaban de tandas anteriores.

### Pruebas

1250 pruebas, 4285 aserciones. Doce casos nuevos, comprobados al revés: reponiendo cada defecto, los doce
fallan.

## [2.16.45] — 2026-12-06

### Seguridad

- **La actividad de «Mi área» se pinta escapada (#206).** El título iba crudo a `sprintf`: uno con HTML,
  de quien tenga `unfiltered_html`, salía tal cual, y el `href` sin `esc_url`. Ahora `esc_html( … )` y
  `esc_url( … )`, y la fecha también.
- **El carnet temporal ya no queda legible por otros usuarios del servidor (#210).** Se escribía en
  `sys_get_temp_dir()` con el umask de siempre (0644), y lleva nombre y número de socio. Ahora se abre en
  exclusiva (`xb`: falla si ya existe, así no se puede plantar un enlace simbólico), se baja a `0600`
  **antes** de escribir y solo entonces se vuelca.
- **El identificador del certificado pasa de 5 a 10 caracteres (#200).** Eran 60 millones por año: un
  barrido con paciencia descubría nombre y horas de los voluntarios. Con 10 son 3,6 · 10^15. Los
  certificados ya emitidos siguen valiendo. Y la página de verificación tiene tope de 20 intentos por IP y
  hora.
- **El enlace del justificante sirve una sola vez (#199).** Quien lo tuviera —un reenvío, el historial del
  navegador— podía sustituir el justificante tantas veces como quisiera hasta que caducara. Se anota el
  enlace gastado en la ficha, y se anota **después** de guardar: si la subida falla, el socio reintenta
  con el mismo enlace.

### Traducciones

Catálogo al día.

### Pruebas

1238 pruebas, 4255 aserciones. Ocho casos nuevos, los cuatro comprobados al revés: reponiendo el defecto,
cinco de ellos fallan.

## [2.16.44] — 2026-12-06

### Seguridad

- **Los POST del panel del socio ya no se pueden forzar desde otro sitio (#197).** La sesión del socio es
  una cookie **propia** (`convoca_member_session`), así que la comprobación de nonce de WordPress no la ve:
  `rest_cookie_check_errors` solo mira la cookie de sesión de WP. Con `SameSite=Lax`, un POST desde otro
  sitio no lleva la cookie — pero desde un **subdominio** del mismo dominio registrable sí, porque cuenta
  como same-site. Eso permitía forzar `/me/unsubscribe`, `/me/renovar` o el cambio de perfil con un
  formulario desde `cualquier.cosa.tudominio.com`.
  Ahora, en los métodos que no son GET, se exige que `Origin` (o, si no viene, `Referer`) sea
  **exactamente** el host del sitio. Un subdominio tiene otro origen y no pasa. Sin ninguna de las dos
  cabeceras tampoco se pasa: no saber de dónde viene no es permiso.

### Pruebas

1230 pruebas, 4214 aserciones. Seis casos sobre el origen: otro host, un subdominio, el mismo host, el
`Referer` del mismo sitio, sin origen y un GET. Comprobados al revés: desactivando la comprobación, fallan.

## [2.16.43] — 2026-12-06

### Corregido

- **El acceso vuelve a cerrarse por cuenta, y solo ahí (core#111, members#46).** El núcleo pasó a no cerrar
  la puerta por identidad para que un tercero no pudiera dejar fuera a una socia mandando intentos con su
  correo. Era lo correcto en los formularios públicos y **no** en el acceso: ahí el atacante prueba
  contraseñas contra una cuenta concreta y, sin bloqueo por cuenta, puede seguir desde otra dirección.
  `Member_Auth` pide el bloqueo por identidad; el alta de socio y el voluntariado, no.
- **Y la sede deja de quedarse fuera.** Cuando alguien agotaba su cupo, el tope de conexión bajaba a `$max`
  y tumbaba a todas las personas de la misma línea. Ahora el refuerzo baja a la mitad del normal.

### Pruebas

1224 pruebas, 4205 aserciones. Actualizados los casos que describían el comportamiento anterior y los que
pasaban por el defecto del arnés (`user_can()` con un id devolvía siempre `false`, así que las pruebas de
permisos no comprobaban nada).

## [2.16.42] — 2026-12-06

### Corregido

- **El voluntario se identifica por el vínculo canónico de la ficha (#188).** `save_hours_record()`
  escribe `_convoca_usuario_id` desde `_convoca_user_id`, y la aprobación deja de adivinar por el
  correo o por el autor del post: sin vínculo no se aprueba (un admin sí puede).
- **La dirección del perfil REST se guarda cifrada (#189).** Pasa por `Datos_Socio::guardar_meta()`,
  que es la única puerta de los campos cifrados.
- **`confirm_email` exige correo pendiente (#190).** Sin él, aplicar el cambio dejaba la ficha sin
  correo.
- **Buscar socios exige gestión (#191).** Un socio cualquiera ya no puede averiguar por teléfono,
  correo o DNI a quién pertenece una ficha, ni listarlas con dos letras.
- **El alta no enlaza cuentas con permisos ni ya vinculadas (#192).** Esas fichas quedan sin cuenta
  con una incidencia anotada, en vez de sobrescribir el vínculo de un editor.
- **El pago tiene que cuadrar con la cuota (#193).** Un importe distinto no renueva: se anota la
  incidencia para revisar.
- **El enlace de pago del metabox redondea y reutiliza el pendiente (#194).** `(int) ( 19.99 * 100 )`
  daba 1998; ahora es `round()` sobre `precio_renovacion()` y no se apilan pagos.
- **El metabox valida la transición antes de tocar número y cuota (#195).** Un cambio rechazado deja
  la ficha como estaba.
- **`approve_member` avisa después del COMMIT (#196).** El correo de bienvenida ya no sale dentro de
  una transacción que puede revertirse, y el ROLLBACK limpia la caché de la ficha.

## [2.16.41] — 2026-12-06

### Corregido

- **Un monitor ya no ve datos de socios (#184).** `gestionar_miembros` y
  `gestionar_documentos_voluntariado` dejan de repartirse a `monitor_actividad` y `shop_manager`: esa
  capacidad desbloquea el DNI descifrado, la búsqueda de socios y el alta de fichas. El monitor tampoco
  recibe ya `publish_posts` ni `read_private_posts`, que le dejaban publicar en el blog y leer entradas
  privadas. La migración 2.16.41 quita esas capacidades en las instalaciones que ya las tenían.
- **El editor de horas solo actualiza registros de horas (#183).** Con un `id` de otro tipo de contenido,
  el guardado convertía ese post en `registro_hora` y perdía su contenido.

## [2.16.40] — 2026-11-27

### Corregido

- **El enlace de renovación se conserva (#128).** La URL firmada se guarda con el pago y se devuelve
  byte a byte en las siguientes pulsaciones, en vez de regenerar la firma con otro timestamp.

## [2.16.39] — 2026-11-27

### Corregido

- **La búsqueda del pago pendiente usa el meta real del gateway (#128).** El gateway guarda
  `_convoca_status`/`pending`, no `_convoca_estado`/`pendiente`; la consulta corregida reutiliza el
  pago también desde el cron.

## [2.16.38] — 2026-11-27

### Corregido

- **Renovar dos veces reutiliza el pago pendiente (#128).** La renovación manual devuelve el mismo
  `pago_id` y enlace si ya hay uno pendiente, y elige el método de `payment_methods` del plan en vez
  de forzar tarjeta.

## [2.16.37] — 2026-11-27

### Corregido

- **Pestañas de Mi Área operables con teclado (#129).** `role="tablist"`/`tab`/`tabpanel`,
  `aria-selected` y `tabindex` gestionados; flechas recorren, Intro y Espacio activan, y el panel
  anuncia su pestaña con `aria-labelledby`.

## [2.16.36] — 2026-11-27

### Corregido

- **Errores del alta asociados a su campo y foco al cambiar de paso (#130).** Un solo aviso por
  campo con `id` y `aria-describedby`; al avanzar, el foco va al título del paso y se anuncia
  «Paso N de 4».

## [2.16.35] — 2026-11-27

### Corregido

- **La fecha de nacimiento también se valida al salir del campo (#131).** Además de los otros
  cuatro campos, una fecha futura se marca en el sitio.

## [2.16.34] — 2026-11-27

### Corregido

- **La validación en vivo escucha los campos reales (#131).** Los selectores usan los `id` del
  formulario (`#conv-dni`, `#conv-email`, `#conv-telefono`, `#conv-nombre`, `#conv-fechanac`), no la
  copia inexistente con prefijo `conv-alta-`.

## [2.16.33] — 2026-11-27

### Corregido

- **«voluntariado» no se acepta como pago de un plan con cuota (#132).** Se rechaza con un mensaje
  que remite al formulario de voluntariado. Con un plan de importe 0 el alta queda como
  `pendiente_documentacion`, con cuota `no_aplica` y sin pedido de pago.

## [2.16.32] — 2026-11-27

### Corregido

- **El aviso de alta lleva los dos argumentos que espera Core (#133).** En 2.16.31 el hook
  `convoca_members_created` se emitía con un solo argumento y Core lanzaba un fatal al registrar;
  ahora recibe `id` y los datos del alta, después de construirlos.

## [2.16.31] — 2026-11-27

### Corregido

- **Alta y re-alta dejan su asiento en el historial (#133).** El estado se escribe desde
  `Estados::change()`, no antes; el alta registra «Registro inicial» y
  `_convoca_fecha_pendiente_pago`, y la re-alta «Re-alta» sin borrar lo anterior.

## [2.16.30] — 2026-11-27

### Corregido

- **Altas simultáneas de la misma persona se serializan (#134).** Cerrojo
  `convoca_alta_<hash>` por DNI+correo antes de la transacción; la segunda recibe `409` y el
  cerrojo se libera siempre en `finally`.

## [2.16.29] — 2026-11-27

### Corregido

- **Voluntariado y socios comprueban el DNI en el mismo sitio (#135).** El alta de voluntariado
  consulta la ficha (`Datos_Socio::ficha_por_dni()`), no la meta de usuario que el alta de socios no
  escribe.

## [2.16.28] — 2026-11-27

### Corregido

- **Cobro y revisión de vencimientos comparten cerrojo (#136).** El listener de pago usa
  `convoca_autorenewal_{id}`; si el cron lo tiene tomado, reprograma el pago en 10 minutos y lo
  libera siempre en `finally`.

## [2.16.27] — 2026-11-27

### Corregido

- **Panel y cron cobran la misma tarifa al renovar (#137).** Ambos usan la tarifa vigente del plan
  mediante `CPT_Miembro::precio_renovacion()`; el filtro `convoca_members_precio_renovacion` permite
  conservar una tarifa o aplicar una diferencia expresa.

## [2.16.26] — 2026-11-27

### Corregido

- **La renovación por horas deja constancia en el historial (#138).** Un asiento con horas, objetivo y
  cambio de vigencia; sin pago ni recibo.

## [2.16.25] — 2026-11-27

### Corregido

- **Una sola fecha de nacimiento (#140).** El alta y el autoservicio usan
  `_convoca_fecha_nacimiento`; `_convoca_cumpleanos` se migra al canónico sin borrarse.

## [2.16.24] — 2026-11-27

### Corregido

- **Buscador de Mi Área accesible (#141).** Etiqueta `for` en el campo, nombre accesible en el botón
  y región `role="status"` que anuncia la búsqueda, el número de resultados o la ausencia de ellos.

## [2.16.23] — 2026-11-27

### Corregido

- **Los seis filtros del listado tienen etiqueta propia (#142).** El lector de pantalla anuncia
  «Estado del socio», «Tipo», «Plan», «Cuota», «Privacidad» o «Consentimiento» aunque el valor
  elegido no sea la primera opción.

## [2.16.22] — 2026-11-27

### Corregido

- **El código de acceso legado deja de presentarse como credencial (#143).** Se retira del panel y
  de `GET /me`; la meta se conserva solo para exportación e importación heredadas.

## [2.16.21] — 2026-11-27

### Corregido

- **Una sola definición de `fetchProfile` (#144).** Se retira el stub sobrescrito; el panel
  conserva la implementación efectiva que carga el perfil.

## [2.16.20] — 2026-11-27

### Corregido

- **El alta AJAX devuelve `member_id` (#145).** El adaptador expone el `id` real, evita avisos de
  índice indefinido y no repite el hook legado de creación, que Core ya atiende.

## [2.16.19] — 2026-11-27

### Corregido

- **La descarga de documentos usa el vínculo canónico (#146).** El titular se resuelve con
  `_convoca_user_id` de la ficha; para fichas sin cuenta se mantiene `_convoca_member_id`.

## [2.16.18] — 2026-11-27

### Corregido

- **Contraste AA en la vista de renovación (#114).** Las reglas de alerta se aplican también en
  `mi-area.css`, que es la hoja que carga esa pantalla; antes solo estaban en la CSS pública.

## [2.16.17] — 2026-11-27

### Corregido

- **El enlace del aviso de renovación alcanza contraste AA (#114).** Las alertas declaran fondo y
  color propios (`--info`, `--warning`) y el enlace hereda el color del texto con subrayado.

## [2.16.16] — 2026-11-27

### Corregido

- **Activar a mano concede la condición de socio (#119).** Aprobar desde el listado o activar en el
  editor registra `es_socio` con cumplimiento `manual`; la reconciliación reconoce la activación
  manual sin inventar un pago.

## [2.16.15] — 2026-11-27

### Corregido

- **El editor no anuncia un cambio de estado que no ocurrió (#120).** Valida la transición antes de
  escribir; si falla, no toca título, número ni cuota y muestra el motivo. Si el fallo llega después,
  restaura número y cuota.

## [2.16.14] — 2026-11-27

### Corregido

- **La solicitud de baja no finge éxito (#121).** Si `Estados::change` falla, responde `409` con el
  motivo, no cambia nada y no dispara el aviso; solo hay `success` cuando el estado cambió.

## [2.16.13] — 2026-11-27

### Corregido

- **«Aprobar alta» solo aparece cuando procede (#122).** Exige `edit_users` y una transición válida
  a `activo`; una baja no se reactiva con un clic y las reactivaciones piden confirmación.

## [2.16.12] — 2026-11-27

### Corregido

- **El cambio de correo actualiza la cuenta de WordPress (#123).** Al confirmar, el correo se aplica
  también a `wp_users.user_email`; si otro usuario ya lo usa, no se cambia y se avisa.

## [2.16.11] — 2026-11-27

### Corregido

- **El buscador encuentra por nombre y apellidos (#124).** El alta y la importación guardan
  `_convoca_nombre` y la búsqueda incluye nombre, apellidos, correo, DNI y teléfono.

## [2.16.10] — 2026-11-27

### Corregido

- **La paginación sobrevive a la página 2 (#126).** La consulta ya no desactiva el recuento: con 21
  fichas hay dos páginas y con 45, tres; la búsqueda y los filtros se conservan al navegar.

## [2.16.9] — 2026-11-27

### Corregido

- **El listado refleja al instante las altas y ediciones (#127).** La caché se consulta antes de la
  consulta completa y se invalida al crear, editar, cambiar de estado o borrar una ficha.

## [2.16.8] — 2026-11-27

### Corregido

- **La baja en lote ya se aplica (#125).** El manejador comprueba `_convoca_nonce`, el nonce que emite
  el formulario, en vez de `_wpnonce`; sigue comprobando `edit_post` ficha a ficha y deja historial.
- **Pruebas alineadas con el cifrado del core.** La suite inyecta la clave y los dobles siembran el
  índice ciego del DNI, como los datos reales.

## [2.16.7] — 2026-11-27

### Corregido

- **Probar un webhook dice la verdad (#50).** Si la entrega falla, la pantalla avisa del fallo en vez de
  anunciar «Ping enviado»; con un 200 sigue confirmando el envío.

## [2.16.6] — 2026-11-27

### Corregido

- **El alta rechaza nombre y DNI vacíos (#23).** `Process_Member::register()` devuelve `validation_error`
  con el campo que falta antes de crear la ficha; un DNI con letra inválida tampoco pasa.
- **El aviso de alta usa el identificador real (#D5).** El adaptador AJAX publica `id`, no `member_id`.
- **Sin pruebas incompletas en Members.** Las dos regresiones pendientes de #23 y #26 quedan activadas:
  el contador de importación solo suma filas creadas y el alta vacía se prueba en el motor.

## [2.16.5] — 2026-11-27

### Corregido

- **La ficha familiar/juvenil guarda la clave del subplan cobrado (#115).** `_convoca_plan` deja de llevar la
  modalidad; renovación automática, objetivo de horas y filtro del listado resuelven el plan correcto.
- **«Cerrar sesión» invalida la sesión en el servidor (#116).** Nueva ruta `POST /me/logout`; el botón de Mi
  Área la llama y después recarga. Antes solo intentaba borrar una cookie distinta de la real.
- **Una ficha de baja ya no abre sesión de WordPress (#117).** El estado se comprueba antes de emitir la cookie.
- **La baja automática alcanza a los suspendidos (#118).** El cron de expiraciones incluye `suspendido`, no solo
  `activo`; la suspensión previa ya no detiene el ciclo.

## [2.16.4] — 2026-11-11

### Corregido

- **El aviso del paso 1 se limpia al elegir un plan**
- El cambio de radio de plan oculta el aviso de validación anterior.

## [2.16.3] — 2026-11-09

### Seguridad

- **`wp convoca-members migrar-opciones`** cifra el IBAN que siga en claro en
  `convoca_members_settings` y `convoca_gateway_settings`, con copia previa en
  `{prefijo}convoca_cifrado_previo`. `--dry-run` solo cuenta. Idempotente.

## [2.16.2] — 2026-11-09

### Seguridad

- **Cifrado en reposo de DNI, direcciones y notas.** Las escrituras pasan por
  `Datos_Socio::guardar_meta()` y `guardar_meta_usuario()`: el valor se cifra con
  `Convoca\Core\Cifrado` y el DNI deja su índice ciego para buscar por igualdad sin descifrar la tabla.
  Las lecturas usan `leer_meta()` / `leer_meta_usuario()` o `dni()` con capability y auditoría.
- **Migración con copia previa.** `wp convoca-members migrar-cifrado [--dry-run] [--limit=N]` cifra lo
  que siga en claro, guarda las filas originales en `{prefijo}convoca_cifrado_previo` y es idempotente.
  Exige `CONVOCA_ENCRYPTION_KEY` válida; sin llave no toca nada.
- La búsqueda por DNI usa el índice ciego cuando hay llave y mantiene el meta en claro cuando no la hay.

## [2.16.1] — 2026-11-09

### Corregido

- **#109 — la importación CSV pasa por la máquina de estados.** Se acabó el `update_post_meta`
  directo: `Estados::change()` deja el historial («Importación CSV») y dispara la bienvenida por el
  camino único.
- La casilla «Enviar email de bienvenida a cada socio» ya manda ese correo: antes solo avisaba a
  administración. Sin casilla no sale bienvenida, pero el aviso interno y el historial quedan.
- `Estados::registrar_nota()` para fichas que ya estaban activas: la importación queda auditada sin
  cambiar de estado.
- Filtro `convoca_members_enviar_bienvenida` para silenciar la bienvenida sin saltarse el estado.

## [2.16.0] — 2026-11-08

### Añadido

- **#105 — cada intento de alta queda registrado**, también los que no llegan a socio: aceptado,
  rechazado por validación, bloqueado por el limitador, sin sello o detectado como bot. Va a la tabla
  `convoca_intentos` del core con el correo y la IP **hasheados** (HMAC), no en claro, y con el motivo
  cuando lo hay (el primer mensaje de error, recortado).
- **#106 — barrera anti-bot en el alta**: honeypot (`convoca_web`) y sello de tiempo firmado
  (`convoca_t`, 3 s mínimo, 24 h de vigencia) del core. Un bot recibe un error genérico, sin pistas sobre
  qué campo falló. Si el formulario llega sin sello —una página cacheada puede servirse sin él— **no se
  bloquea**, pero se anota como `sin_sello` para medirlo.

Requiere `convoca-core` 2.5.0 o superior.

## [2.15.2] — 2026-11-08

### Corregido

- **#104 — el bloqueo del login responde 429, no 401.** Un 401 significa «credenciales mal» y mandaba a los
  clientes a «contraseña incorrecta» cuando lo que tocaba era esperar. Ahora el error `rate_limited` lleva
  `status 429` y `retry_after` (900 s), la respuesta incluye `retry_after` y la cabecera `Retry-After`.
  `Member_Auth::LOGIN_LOCKOUT_SECONDS` pasa a público porque es la política que necesita la API.

1 prueba nueva: el bloqueo del login devuelve 429 y 900 segundos.

## [2.15.1] — 2026-11-08

### Corregido

- **la página de justificante puede no existir** y entonces el correo se quedaba sin enlace: `url()` la
  crea en el momento (`asegurar_pagina()`) y `pagina()` también reconoce una página con el shortcode en
  otro slug. Detectado al verificar #102 en la demo, donde la opción estaba vacía y no había página.

1 prueba nueva.

## [2.15.0] — 2026-11-08

### Corregido

- **#101 — el correo de solicitud sale después del pedido de pago.** Antes se enviaba antes de crear el
  pedido, así que el «Concepto» de la transferencia caía al nombre de la persona porque
  `_convoca_pago_id` todavía era 0. Tesorería no podía casar el ingreso con la ficha; ahora el correo
  lleva el mismo código que la página de pago.
- **#102 — el correo de solicitud dice dónde subir el justificante.** El bloque de la transferencia
  incluía el enlace firmado de 3 días (`Justificante::url()`, sin sesión, caduca y lo dice) y el botón de
  respaldo de `solicitud_recibida` pasa de «Acceder a Mi Área» a «Subir el justificante»: a un socio
  recién inscrito Mi Área le está cerrada («las credenciales llegan al ser aprobado»).

3 pruebas nuevas en `CorreoSolicitudTest`.

## [2.14.1] — 2026-11-08

### Corregido

- **#103 — la API ya no acepta el plan «voluntariado».** No es una cuota que el formulario ofrezca, pero
  entraba por la API y dejaba una ficha de 0 € en `pendiente_pago` para siempre, sin cobro que la sacara
  de ahí. Ahora se valida que el plan sea de una modalidad elegible (Numerario, Familiar o Juvenil), tanto
  en `validate()` como en `register()`.

1 prueba nueva: `test_el_plan_voluntariado_no_es_una_cuota`.

## [2.14.0] — 2026-11-08

### Corregido

- **#107 — subir el justificante ya no da la condición de socio.** Se guarda, se marca como pendiente y
  se avisa a administración; la ficha sigue en `pendiente_pago` hasta que alguien comprueba el ingreso.
  Antes, subir cualquier fichero (una foto del gato servía) activaba la ficha sin verificación, mientras
  la página de pago prometía justo lo contrario.
- **#108 — el justificante tiene tipo y tope.** Solo PDF, JPG o PNG (extensión **y** tipo declarado), y
  como máximo 5 MB, comprobado antes de `media_handle_upload`; además se sube con `mimes` propios,
  nombre saneado (`justificante-<ficha>-<fecha>.<ext>`) y marca de privado. Antes entraba cualquier cosa
  del tamaño que permitiera el servidor en la biblioteca de medios, desde un enlace público.

La página de resultado dice ahora la verdad: «lo revisaremos y te avisaremos cuando esté comprobado».
Los errores de tipo y tamaño se explican en la propia página.

4 pruebas nuevas en `JustificanteTest`.

## [2.13.1] — 2026-11-08

### Corregido

- **el campo marcado cuando falta el tutor era el equivocado.** «El nombre del tutor o tutora es
  obligatorio» casaba también con `nombre` y el formulario marcaba el nombre de la persona en vez del
  tutor. Ahora cada mensaje se queda con el primer campo que le corresponde.

## [2.13.0] — 2026-11-08

### Corregido

- **#93 — un menor ya no se da de alta sin tutor.** El servidor exige nombre y DNI del tutor cuando la
  fecha de nacimiento da menos de 18 años, valida la letra del DNI y solo marca `tutor_autorizacion`
  cuando hay datos de verdad. Antes aceptaba la ficha con la autorización puesta y el tutor vacío.
- **#94 — el método de pago tiene que ser del plan.** Se rechaza lo que el plan no admite antes de crear
  la ficha, en vez de guardarlo y quedarse sin pedido de pago. `voluntariado` no es un cobro y se admite
  siempre.
- **#95 — el camino sin JavaScript pasa por el limitador.** El cupo vive ahora en el motor del alta, así
  que los tres accesos (REST, AJAX y formulario clásico) cuentan en el mismo sitio y no hay una puerta
  sin guarda.
- **#96 — un rechazo del servidor marca el campo y vuelve al paso.** La respuesta lleva `fields` (campo →
  mensaje), el formulario salta al paso que lo contiene, lo marca y le lleva el foco. Sin JavaScript, el
  aviso se pinta en la página (antes se quedaba en la URL) y el campo se marca con `aria-invalid`.
- **#97 — el navegador comprueba lo mismo que el servidor.** DNI/NIE con su letra y teléfono español, con
  el mismo algoritmo, antes de enviar.
- **#98 — el teléfono se normaliza.** `+34 600 111 222`, `600-111-222`, `600.111.222`, `(600) 111 222` y
  `0034…` son el mismo número; se guarda en nueve cifras.
- **#99 — un fallo de validación no gasta cupo.** El limitador se mira después de validar, sube a 6 altas
  válidas por correo y hora, y el aviso dice el correo afectado y a quién escribir.
- **#100 — el paso 1 se lee como un texto.** «Desde» solo aparece si hay más de una modalidad, y las horas
  van con coma decimal (22,5 h, no 22.5h).

### Añadido

- `Telefono` (normalización y validación) y `Formato` (precio y horas), con 8 pruebas nuevas.

## [2.12.3] — 2026-11-08

### Corregido

- **el carnet y el certificado usan el color del sitio** (#92): `Estilos_PDF` gana `uva()` y
  `naranja()`, que leen `Site_Settings` y caen a la marca solo si no hay ajuste. La sustitución se hace
  al final del documento (`Estilos_PDF::aplicar()`), en un solo sitio, para no tocar los constructores
  de HTML.
- **las páginas se resuelven, no se escriben** (#92): nuevo `Paginas::url()` busca la página por slug y,
  si el sitio la ha renombrado, por su shortcode; si no hay ninguna, usa un respaldo que existe. Lo usan
  el QR del carnet (`verificar-socio`), el del certificado (`verificar-certificado`) y el enlace del
  correo al área del socio.

Tres pruebas nuevas para los colores y la resolución de páginas.

## [2.12.2] — 2026-11-08

### Cambiado

- **el CSS deja de depender de la paleta del tema**: Las tres hojas (pública, área del socio y administración) usan tokens neutros en vez de **68 presets** y **34 colores** de la paleta de un cliente. Los plugins usan tokens `--conv-*` con valor
  neutro y el tema de Convoca los rellena con su paleta, así que su aspecto no cambia. Prueba nueva
  (`CssTokensTest`) que falla si vuelven los presets o un color de cliente.

## [2.12.1] — 2026-11-08

### Añadido

- **el DNI se puede configurar** (#90): ajuste «DNI/NIE en los formularios» con obligatorio, opcional o no
  pedirlo, por defecto obligatorio. Se aplica al alta de socio y al voluntariado: con «no pedirlo» el campo
  no se pinta ni se guarda; con «opcional» se valida solo si viene relleno. El DNI del tutor de un menor
  sigue siendo obligatorio. Ocho pruebas nuevas.

### Corregido

- **una página opcional que falta es un aviso, no un error crítico** (#89): de las seis páginas con
  shortcode, solo «Alta de Socio» y «Área de Miembro» son imprescindibles; Voluntariado, Verificación,
  Renovar y Panel de Reservas salen como aviso. El panel ya separa las dos cuentas desde core 2.4.5.

## [2.12.0] — 2026-11-04

### Añadido

- **Los enlaces del panel de socio se configuran en Ajustes**, sin límite y sin tocar código: una línea
  por enlace con el formato «Etiqueta | URL». Se guardan saneados (etiqueta y URL) y las líneas
  incompletas o con URL inválida se descartan.
- El filtro `convoca_mi_area_links` **se mantiene y manda** sobre el ajuste si coinciden, para que un
  sitio que ya los ponía por código no cambie de comportamiento. El mismo enlace no se duplica.

### Pruebas

- 6 nuevas: los enlaces del ajuste se pintan, el filtro tiene prioridad sin duplicar, y el contrato de
  texto del formulario (ida y vuelta, líneas incompletas y URL inválida).

## [2.11.18] — 2026-11-02

### Cambiado

- **el tema de documentos se guarda por Core**: `Utils::set_document_theme()` en vez de la copia
  local de la validación. Mismo comportamiento, una sola regla para todo el ecosistema.

## [2.11.17] — 2026-11-02

### Corregido

- **el autocompletar del panel no encontraba por correo**: el método promete «name or email» y
  solo buscaba en el título. Ahora hace las mismas dos consultas que la búsqueda global, y las
  seis claves viven en un solo sitio (`meta_query_de_socio`), así que añadir un dato se hace una vez.

## [2.11.16] — 2026-11-02

### Corregido

- **la búsqueda de socios no encontraba por nombre ni por dato** (members#88).
  WordPress junta `s` y `meta_query` con AND, así que el término tenía que estar en el título
  **y** en alguno de los seis metadatos. Medido en la demo con 14 socios: por título 1 resultado,
  por metadato 0, y el endpoint devolvía 0 —incluso buscando por el nombre, porque
  `_convoca_nombre` está vacío en los datos reales.
  Ahora son dos consultas (texto y datos) unidas por ID, sin duplicados: el resultado es un
  superconjunto de lo que devolvía antes, así que no se pierde ninguna búsqueda que funcionara.

## [2.11.15] — 2026-11-02

### Cambiado

- **`chillerlan/php-qrcode` deja de viajar en este plugin**: la sirve Core (2.3.55)
  desde su propio autoloader. El QR se sigue generando igual (la llamada no cambia);
  se evita llevar la misma librería de 548 KB tres veces en el mismo sitio.
  Queda en `require-dev` para que PHPStan y las pruebas la resuelvan, y el empaquetado
  (`composer install --no-dev`) no la incluye.

## [2.11.14] — 2026-11-02

### Cambiado

- **la búsqueda global deja de repetir seis veces la misma cláusula**: 45 líneas de `meta_query`
  idénticas pasan a una lista y un bucle. Misma consulta, mismos resultados.
- **prueba de regresión nueva**: una ficha por cada una de las seis claves (correo, DNI, teléfono,
  número de socio, código de acceso y nombre). Comprobada en negativo: al quitar una clave del
  bucle, la prueba falla y dice cuántas fichas faltan.

### Detectado, no corregido

- La consulta junta `s` y `meta_query` en AND, así que **buscar por DNI, correo, teléfono o número
  de socio no encuentra nada** salvo que el término esté también en el título. Medido con un socio
  real en la demo: 0 resultados con la consulta actual, 1 sin `s`. Se deja como está y se documenta
  porque corregirlo cambia lo que devuelve la búsqueda pública.

## [2.11.13] — 2026-11-01

### Cambiado

- **carné y certificado salen de `Rest_API`**: 1.653 → 1.587 líneas y tres métodos menos.
  El carné en HTML, el estado del certificado y su descarga en PDF viven en
  `Rest\Certificados`. Las 27 rutas se capturan idénticas y la batería sigue en 1.101 pruebas.

## [2.11.12] — 2026-11-01

### Cambiado

- **la privacidad del socio sale de `Rest_API`**: 1.702 → 1.653 líneas y tres métodos menos.
  Ver el estado, descargar los datos y pedir la supresión viven en `Rest\Privacidad`.
  Las 27 rutas se capturan idénticas y la batería sigue en 1.101 pruebas.

## [2.11.11] — 2026-11-01

### Cambiado

- **los avisos del socio salen de `Rest_API`**: 1.752 → 1.702 líneas y tres métodos menos.
  Los tres manejadores (leer, marcar uno, marcar todos) viven en `Rest\Notificaciones`, que
  solo depende de la sesión del socio y de `Convoca\Core\Notifications`. Las 27 rutas se
  capturan idénticas antes y después, y la batería sigue en 1.101 pruebas.

## [2.11.10] — 2026-11-01

### Cambiado

- **el arreglo de una comprobación va aparte**: `Diagnostico::resultado()` se queda en
  cuatro parámetros y el texto del arreglo se añade con `con_arreglo()`. PHPMD marcaba los
  cinco parámetros y la firma de cinco no era necesaria para las comprobaciones correctas.
  Mismos textos y mismas severidades en la pantalla.

## [2.11.9] — 2026-11-01

### Corregido

- **requisito real de PHP**: la ficha declaraba 8.1 pero `chillerlan/php-qrcode 6.0.1` exige `^8.2`.
  Se declara el suelo real (8.2) en cabecera, readme y composer. Comprobado
  con `composer why-not php 8.1`.

## [2.11.8] — 2026-11-01

### Cambiado

- **`Admin_Status` delega en Core**: las comprobaciones de PHP, tablas y cron y el
  pintado pasan a `Convoca\Core\Admin\Diagnostico`. La comprobación de la página
  del área del socio sigue aquí, que es donde pertenece. La API pública del clase no
  cambia: constantes y métodos se mantienen.

## [2.11.7] — 2026-11-01

### Cambiado

- **la cache del listado, a su clase**

## [2.11.6] — 2026-11-01

### Cambiado

- **contadores y widget con la misma lista de estados**

## [2.11.5] — 2026-11-01

### Cambiado

- **los contadores cuentan lo mismo que la tabla**

## [2.11.4] — 2026-11-01

### Cambiado

- **el listado deja de servir fichas borradas**

## [2.11.3] — 2026-11-01

### Cambiado

- **el lector de xlsx y todas las clases, en el autoload**

## [2.11.2] — 2026-10-31

### Cambiado

- **pruebas del respaldo por correo**

## [2.11.1] — 2026-10-31

### Cambiado

- **respaldo por correo cuando falta el vinculo con el usuario**

## [2.11.0] — 2026-10-31

### Cambiado

- **datos del socio para la matricula y cursos en su area**

## [2.10.1] — 2026-10-31

### Cambiado

- **no perder la subida si el cambio de estado falla**

## [2.10.0] — 2026-10-31

### Cambiado

- **alta sin JavaScript y justificante con enlace de 3 dias**

## [2.9.19] — 2026-10-26

### Cambiado

- **cierre de los 18 issues del repositorio**
- El guardado de una ficha sin correo ya no borra inscripciones ajenas (RGPD).
- La coma decimal de un plan se respeta: 25,50 son 25,50 EUR, no 25.
- La puerta de renovacion distingue un socio de baja de uno sin sesion.
- Las ventajas de un plan se guardan como lista y no pierden el cero.
- Las nueve plantillas de correo que faltaban tienen CTA de respaldo.

## [2.9.18] — 2026-10-22

### Añadido

- **Members contesta quién es socio activo.** Filtro `convoca_es_socio_activo` (`$es_socio, $user_id`), que
  necesita Convoca Courses para aplicar el precio de socio. La respuesta no se queda en «tiene el rol»:
  resuelve la ficha con `Roles_Miembro::ficha_de_usuario()`, comprueba `es_socio()` y exige estado
  `activo`, así que **un socio de baja no sigue pagando precio de socio**. Las fichas anteriores al
  circuito de estados (sin metadato) se consideran activas: cobrarles el precio general por un campo que
  no existía sería un error caro. Sin este contrato, Courses cobra el precio general a todo el mundo y no
  hay fatal.

## [2.9.17] — 2026-10-21

### Añadido

- **Members contesta también la identidad del socio.** Dos filtros nuevos del núcleo:
  `convoca_member_identity` (quién tiene la sesión abierta, con su ficha) y `convoca_member_priority` (si
  una inscripción tiene prioridad por ser de un socio al día). El segundo es el código que vivía dentro de
  Convoca Enroll, con su `class_exists( 'Process_Member' )` delante: se resuelve la ficha por el vínculo de
  la inscripción o por el correo, y se mira el estado de la cuota.

De paso, Enroll deja de nombrar `Member_Auth` y `Process_Member`: los cuatro sitios que los usaban preguntan
al contrato.

### Pruebas

- `IntegracionContratosTest` cubre los dos filtros nuevos además de los dos anteriores.

## [2.9.16] — 2026-10-21

### Corregido

- **Los administradores vuelven a salir entre las personas asignables.** El contrato devolvía sólo
  voluntarios aprobados y monitores, pero los selectores de Shifts usaban
  `role__in => administrator|voluntario_aprobado`: hasta hoy el administrador aparecía en el desplegable de
  responsable. Medido en producción antes de desplegar: **5 usuarios, 0 con rol de voluntario o monitor**,
  así que sin esta corrección el desplegable se quedaba vacío en una instalación que funcionaba. Se suman en
  los dos contextos (responsable y monitor), sin duplicar.

## [2.9.15] — 2026-10-21

### Añadido

- **Members contesta los contratos del ecosistema**: `convoca_can_credit_hours` (con su regla de siempre:
  voluntariado aprobado, monitor o administración) y `convoca_shifts_personas_asignables` (voluntarios
  aprobados y monitores, por contexto). Es lo que aporta Members al resto: **las personas**. Antes lo
  averiguaba cada plugin leyendo roles por su cuenta.

### Cambiado

- **Members deja de crear roles.** `socio`, `voluntario_aprobado` y `monitor_actividad` los crea Convoca
  Core, que es el dueño del vocabulario. Members sigue administrando **quién** los tiene —sus fichas y sus
  aprobaciones— y les añade las capacidades de sus propias pantallas, pero ya no crea el vocabulario.

### Pruebas

- `IntegracionContratosTest` (4 casos): la puerta de horas es la de Members y no propaga lo que le pasan,
  las listas salen bien formadas en los dos contextos, los contextos no comparten consulta, y no vuelve a
  crearse un rol (probado en negativo).

## [2.9.14] — 2026-10-21

### Cambiado

- **Aporta su diagnóstico, sus planes y sus estados al núcleo por filtro** (`convoca_system_checks`,
  `convoca_member_plans`, `convoca_member_states`), en vez de que el núcleo llegue a sus clases por
  reflexión y `class_exists`.
- **Los estados se registran con `Estados::labels()`, que es la API real** (la constante `LABELS` que
  esperaba el núcleo no existía: el `foreach` habría lanzado `Error: Undefined constant`).

## [2.9.13] — 2026-10-20

### Arreglado

- **La página pública de verificación de certificados se llevaba el área privada.** Encolaba
  `mi-area.css` (13 KB) y `mi-area.js` (61 KB) en un shortcode que abre cualquiera con el código, y
  **sus 6 clases propias no existían en ninguna hoja** del ecosistema. Ahora carga la hoja pública y
  las reglas de `conv-verify-*` / `conv-cert-*` están escritas.
- **La hoja pública no declaraba dependencia de `convoca-common.css`** (el script sí): el JS llegaba
  y las clases `convoca-*` salían sin estilo. Las cuatro hojas y el registro del bloque dependen ya
  del handle `convoca-core`.
- **El bloque de alta declaraba `style => convoca-mi-area`**, la hoja del área privada, cuando su
  markup usa las clases de `convoca-members-public.css`.
- **`<h3>` cerrados con `</h4>`** en los métodos de pago del alta y en el bloque de transferencia.
- **La insignia de edad no tenía ninguna regla**: el JS la hace visible y salía como texto suelto.

### Cambiado

- «Convoca Common» → «Convoca Core» en los textos que ve el usuario y en los catálogos `.pot`/`.po`.
- Los ejemplos con nombres de plan reales de una instalación (en el comentario de `PDF_Card` y en la
  especificación de cuota) pasan a nombres genéricos. El nivel de gamificación «Deva» se queda: es
  mitología asturiana, no una clave de plan.

## [2.9.12] — 2026-10-20

### Arreglado
- **El cron diario de renovaciones moría con Members sin Gateway** (issue #64): leía el token de cobro,
  que vive en una clase de Convoca Gateway, antes de comprobar que Gateway estuviera activo. Ahora la
  comprobación va primero.

## [2.9.11] — 2026-10-17

### Arreglado
- **El correo del cambio de email llegaba entero en inglés (issue #60).** No era el catálogo: las
  plantillas de correo de fábrica son texto **ya traducido** que se guarda en la opción
  `convoca_email_templates`, así que quedan **congeladas** en el idioma en que se sembraron. En la demo
  la siembra ocurrió con el catálogo en inglés y desde entonces los correos salían en inglés aunque el
  sitio esté en castellano — y el pie en castellano, porque viene de otro sitio. Medido en un envío real
  (capturado por el mailcatcher de la demo):

  ```
  Asunto: Confirm your new email — Convoca Demo
  Cuerpo: Hi Mika QA Demo, You have requested to change your contact email to …
  ```

  El arreglo no es traducir al enviar (las plantillas las edita el admin): ahora se **anota el idioma de
  siembra** y, si deja de coincidir con el del sitio, se re-siembran **solo las plantillas que siguen
  siendo las de fábrica de su idioma de origen**. Lo que el admin haya escrito no coincide con ninguna
  de fábrica y se respeta. Cubre también los sitios sembrados antes de existir esta marca.

### Pruebas
- `PlantillasDeCorreoEnElIdiomaDelSitioTest` (4 casos: sin marca, mismo idioma, personalizada respetada y
  enganche) y dobles de `determine_locale`/`switch_to_locale`/`restore_previous_locale` en el bootstrap
  unitario, que el del núcleo no trae. 418 tests, 1600 aserciones.

## [2.9.10] — 2026-10-17

### Arreglado
- **El panel ofrecía el área de horas del voluntariado a quien no es voluntario (issue #55).** Con una
  cuenta sin voluntariado se veía todo: «Mis Horas de Voluntariado», los niveles, el formulario «Añadir
  Nuevo Registro» con la lista de proyectos y «Progreso hacia el certificado». Ahora el panel lo sabe
  porque `/me/horas` devuelve el estado del voluntariado, y a quien no lo es se le explica cómo pedirlo
  en vez de ofrecerle un formulario que no le corresponde.

  El detalle que costaba: `estado()` devuelve **«solicitud» por defecto**, también para quien no ha
  pedido nada, así que «no es voluntario» no es «estado vacío». Lo que distingue es **haber pasado el
  circuito** (`entrevista`, `activo`, `desvinculado`) **o** tener horas registradas — quien se desvinculó
  sigue viendo lo suyo, que son sus datos y su certificado.
- **El progreso del certificado imprimía `undefined / 15 horas (undefined%)` (issue #55).** El arreglo
  anterior cubrió el porcentaje y dejó el numerador: ahora usa el total ya calculado.

### Pruebas
- `AreaDeHorasDelPanelTest`: el estado del voluntariado viaja en `/me/horas`, el panel lo comprueba antes
  de ofrecer el área y el progreso no imprime `undefined`. 413 tests, 1592 aserciones.

## [2.9.9] — 2026-10-17

### Arreglado
- **«Error cargando pagos» en la pestaña de Pagos y Cuotas (issue #56).** El panel llamaba a
  `this.esc()` desde cuatro sitios, pero en el objeto sólo existían `escAttr` y `escHtml`: `esc` **no
  estaba**. La rama del recibo es la única que lo usa dentro de Pagos, por eso la pestaña cargaba bien
  con un pago pendiente (sin recibo) y reventaba con un pago pagado y su recibo. Medido en la demo con
  la ficha 2215, con la consola abierta:

  ```
  convoca-members: error cargando pagos TypeError: this.esc is not a function
    at mi-area.js:665  (rama del recibo)
  ```

  Se añade `esc()` (escape de contenido). Los otros dos usos que estaban roto por lo mismo —la línea de
  la política aceptada en «Mis datos y privacidad» y el mensaje de respuesta al renovar por horas—
  quedan arreglados con el mismo cambio.

### Pruebas
- `AyudantesDelPanelTest`: comprueba que **todo** `this.X()` que usa el panel tiene su definición. Es la
  comprobación que habría cazado esto el primer día. 410 tests, 1587 aserciones.

## [2.9.8] — 2026-10-16

### Arreglado
- **Al aceptar el acuerdo no se generaba el documento: la ficha señalaba uno ajeno y caducado
  (issue #58).** `PDF_Document::generate_volunteer_agreement()` comprobaba antes si el socio «ya tenía»
  documento, pero esa comprobación filtraba **sólo por `_convoca_usuario_id`**: el primero que
  apareciera valía. Con un DNI caducado de otra prueba en la ficha, devolvía **ese** documento
  (2678, «QA DNI caducado», sin huella y con fecha de caducidad pasada) y no generaba nada. Ahora el
  documento del acuerdo se marca con `_convoca_es_acuerdo_voluntariado` y las **dos** consultas (la
  previa y la que va con bloqueo) exigen esa marca, así que un acuerdo nuevo se genera de verdad.

### Pruebas
- `AcuerdoDeVoluntariadoTest`: vigila que las dos consultas lleven su join con la marca y que al crear
  el documento se ponga. 408 tests, 1584 aserciones.

## [2.9.7] — 2026-10-16

### Arreglado
- **El tablero de voluntariado cambiaba estado por GET (issue #63).** «Desvincular» y el formulario de
  citar eran `method="get"`, y confirmar la baja o dar la entrevista por hecha eran enlaces `<a href>`:
  la acción viajaba en la URL. Con el nonce delante no era un agujero, pero desvincular a alguien no se
  debe disparar con un prefetch, un escáner o un clic accidental. Ahora:
  - la **acción se lee sólo de `$_POST`** (un GET no cambia nada),
  - los dos formularios van por `post`,
  - los tres enlaces de acción pasan a formularios con botón (`boton_post()`), con su nonce dentro,
  - los datos (ficha, fecha, hora, causa, motivo) se leen con POST primero y GET como respaldo, para que
    un enlace antiguo no rompa la lectura.

  Y de paso: un POST que antes devolvía 200 con el cuerpo vacío y no hacía nada ahora es el camino
  normal de la acción.

## [2.9.6] — 2026-10-16

### Corregido
- **La baja pedida seguía quedando con autor 0 (issue #59, el arreglo de 2.9.5 no bastaba).** Se usaba
  el `_convoca_usuario_id` en crudo, que en esa ficha está **vacío**; el ayudante que ya existía,
  `usuario_de_ficha()`, lo resuelve y devuelve el 145. Medido en la demo: `usuario_de_ficha(2215)` = 145.
  Sin duplicar código: se retira el ayudante que había añadido y se usa el de la casa.

## [2.9.5] — 2026-10-16

### Arreglado
- **El botón «Añadir» del registro de horas no hacía nada (issue #57).** El manejador llamaba a
  `conv.form.validate()`, que **no existe** en el JS del panel: lanzaba un TypeError que se tragaba el
  listener, así que no había ni mensaje ni error ni registro — y por el camino del producto
  (`POST /me/horas`) sí funcionaba, que es lo que despistaba. Ahora valida con el navegador
  (`checkValidity`).
- **La baja pedida por el socio quedaba con autor 0 (issue #59).** `registrar()` tomaba
  `get_current_user_id()`, que en el contexto de la petición del panel llega vacío: el historial decía
  «baja_solicitada, autor 0» y no quién la pidió, justo en el paso donde el relevo tiene que quedar
  claro. `registrar()` acepta ahora el autor explícito y la petición de baja resuelve el dueño de la
  ficha cuando no hay sesión en el contexto.
- **«Error cargando pagos» sin ninguna pista (issue #56, diagnóstico).** El `catch` se tragaba el error
  real. Ahora queda en la consola con su traza, para poder medirlo en la demo.
- **El progreso del certificado imprimía `undefined / 15 horas (undefined%)` (issue #55, parte).** Con
  0 h la API no manda el porcentaje: se calcula, y si no hay objetivo, 0.
- **Tres deprecaciones por `ReflectionMethod::setAccessible()` (issue #61).** No hace nada desde PHP 8.1
  y está anunciada como deprecada para 8.5; las pruebas leen la propiedad reflejada sin ella. La suite
  pasa de «3 deprecaciones» a **ninguna**.

### Añadido
- Contrato `FormularioDeHorasDelPanelTest`: vigila que el panel no vuelva a llamar a un validador
  inexistente, que el formulario de horas se maneje por delegación y que el progreso no imprima
  `undefined`. Lee el JS **sin comentarios** (el arreglo explica en un comentario qué se llamaba antes).

## [2.9.4] — 2026-10-16

### Arreglado
- **A quien no es voluntariado no se le ofrecía el circuito** (members#51). El paso «en activo» se derivaba solo
  de la marca de aprobación, y con la marca ausente se daba por aprobada: una socia que nunca pidió ser
  voluntaria veía «Estás en: Voluntariado en activo» y los botones de aceptar el acuerdo y darse de baja. Ahora
  «en activo» exige ser voluntariado **y** estar aprobado, y el bloque solo se pinta a quien está en el circuito
  —es voluntariado, o alguna vez lo fue—. Un desvinculado sigue viendo el cierre de su etapa.
- **Un cuestionario en blanco cerraba la entrevista** (members#52): daba las gracias y pasaba a la persona a
  activo sin haber contestado nada. Ahora, con cuestionario configurado, hace falta al menos una respuesta; el
  panel lo dice y no cambia el paso. La junta sí puede dar la entrevista por hecha sin cuestionario desde el
  tablero: es su decisión, no un descuido.
- **Una marca de monitor escrita a mano sobrevivía al rechazo** (members#53). El rol de WordPress se negaba,
  pero `_convoca_es_monitor` se quedaba y `es_monitor()` contestaba que sí. Ahora `es_monitor()` exige el
  voluntariado, y el rechazo retira la marca.
- **El repaso diario de caducidad no veía a los voluntariados sin la marca de paso** (members#54): la consulta
  filtraba por `_convoca_voluntariado_estado != 'desvinculado'`, que es un INNER JOIN, así que las fichas
  anteriores al circuito —las que no tienen esa marca— quedaban fuera y no se revisaban nunca, aunque el
  tablero las enseñara «en activo». Ahora la consulta usa la misma vara que el tablero.

### Notas
- Cuatro pruebas nuevas: el circuito no se ofrece a quien no es voluntariado (y sí al desvinculado, para ver su
  cierre), el cuestionario en blanco no cierra la entrevista (y la junta sí puede darla por hecha), y la marca
  de monitor escrita a mano no vale. Total: 401 pruebas.
