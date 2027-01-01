=== Convoca Members ===
Contributors: josecarlosnietoramos
Tags: members, volunteers, membership, certificates, associations
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 2.16.62
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Member management, memberships, volunteering, PDF certificates and gamification.

== Description ==

Manage the complete lifecycle of members: registration, renewals, cancellations, fees, membership states, volunteer hours, PDF certificates and gamification.

Free features:
* Member registration via public form or admin panel
* Member area shortcodes `[convoca_mi_area]`, `[convoca_mi_perfil]` and `[convoca_renovar]`
* Registration shortcode `[convoca_alta_socio]`
* Customizable membership types
* States: active, pending, suspended, expired, cancelled
* Automatic and manual renewals
* Member profile editing (address, phone, email, birthday)
* Email and phone verification via emailed confirmation links
* Configurable email provider (wp_mail / Mailgun)
* Soft-delete with history preservation
* Fee management and manual payments
* Volunteer hours tracking and approval
* Public membership and certificate verification
* GDPR data export
* Change audit log
* Automated emails (welcome, renewal, reminders)

PRO features (require license):
* Volunteer PDF certificates
* Gamification with badges
* Automatic PDF reports
* Member webhooks

= External services =

This plugin may contact getconvoca.app to validate PRO licenses, only when a key is entered in the admin panel.

== Installation ==

1. Ensure Convoca Core is active
2. Upload the `convoca-members` folder to `/wp-content/plugins/`
3. Activate the plugin from the Plugins menu

== Changelog ==

= 2.16.62 =

* Correcciones del banco convoca-2027: desinstalacion (CPT propios, carpeta de documentos, opciones de plantillas y tabla de copia), integracion real con WordPress, PHP 8.4/8.5 en CI y fichas con estado legado «pendiente».

= 2.16.61 =

* Correcciones de la auditoria de seguridad y calidad: 13 hallazgos (H-028, H-029, H-030, H-113, H-114, H-115, H-116, H-117, H-118, H-188, H-190, H-191, H-192).

= 2.16.60 =

* **Cambiado**

* **Desinstalacion completa: la pagina del justificante**
* La opcion convoca_members_justificante_page se quedaba en la base.

= 2.16.59 =

* **Cambiado**

* **El aviso de altas pendientes responde fuera del panel de admin**
* Mismo motivo que en gateway: el filtro vivia dentro de is_admin().

= 2.16.58 =

* **Cambiado**

* **Altas pendientes de pago y documentacion en el panel**
* core#150: contador unico compartido con el widget del panel de members.

= 2.16.57 =

* **Cambiado**

* **Capacidades propias por modulo: el monitor deja de necesitar las del blog**
* core#148: actividad, centro_turno y los CPT de cursos ya no usan capability_type post; el rol monitor_actividad pierde las ocho primitivas *_posts y las pantallas del modulo pasan a su capacidad real.

= 2.16.56 =

* **Cambiado**

* **Un solo alta en el menu de Miembros**
* members#221: se retira el submenu duplicado «Añadir voluntario»; la URL con el parametro sigue.

= 2.16.55 =

* **Corregido**

* **El CSV exporta el DNI y la dirección descifrados** (members#219). Se guardan con `Convoca\Core\Cifrado`
  y el exportador tomaba el meta en crudo: el fichero salía con `enc:v1:…`, inservible fuera del panel y
  peligroso al reimportar.
* **Guardar horas sin los campos opcionales ya no deja avisos** (members#220): `actividad_id` y
  `nota_admin` se leen con `isset`, como `proyecto_id`.

= 2.16.54 =

* **Cambiado**

* **Los registros y el estado del sistema se consultan en un solo sitio** (core#144). Este plugin tenía
  su pantalla de logs —un **subconjunto** de la consolidada, con otro formato de fecha y su propio
  botón de purga— y un «Estado del Sistema» que repetía comprobaciones. Las dos salen del menú; sus
  URL (`conv-members-logs`, `conv-members-status`) **redirigen**: a la pantalla única de registros con
  el origen `Members` y al diagnóstico consolidado de Core. Así deja de haber dos entradas llamadas
  «Registros» y una sola forma de borrar.

* **Pruebas**

* `RegistrosYEstadoUnicosTest`: las dos redirigen con el filtro puesto y ninguna ocupa menú.

= 2.16.53 =

* **Corregido**

* **Las tablas del voluntariado no desbordan la pantalla** (members#217): a 1440 la página ganaba 55 px
  de scroll horizontal y el campo de fecha, el menú «⋯» y «Cerrar entrevista» quedaban cortados. Las
  tres tablas del circuito van en `.convoca-tabla-scroll` (scroll propio) y las celdas envuelven en
  vez de `nowrap`; el campo de fecha acota su ancho.

* **Pruebas**

* `VoluntariosSinDesbordeTest`: las tres tablas con su contenedor y el CSS con `overflow-x: auto` y
  `white-space: normal` en las celdas.

= 2.16.52 =

* **Corregido**

* **El título de un proyecto lleva a su ficha** (members#218). `proyecto` no es un CPT público, así que
  `get_edit_post_link()` devuelve vacío y la tabla pintaba `<a href="">`: un enlace que no hacía nada.
  Ahora, cuando WordPress no da enlace, se usa el editor del producto
  (`admin.php?page=conv-proyecto-editor&id=N`) y el valor pasa por `esc_url()`.

* **Pruebas**

* `ProyectosEnlacesTest`: hay respaldo al editor propio y el enlace se escapa.

= 2.16.51 =

* **Corregido**

* **Una sola pantalla para el alta: socios y voluntarios** (members#216). «Añadir voluntario» era una
  página propia que renderizaba el mismo formulario —similitud 1,0, misma longitud— con otra URL: dos
  plantillas para lo mismo y una promesa incumplida. Ahora es el editor común con `&voluntario=1`: el
  título pasa a «Añadir voluntario» y la casilla de voluntariado va marcada. Las URL viejas
  (`page=conv-member-editor-voluntario`) redirigen, para no romper un marcador.

* **Pruebas**

* `AltaVoluntarioTest`: la entrada del menú apunta al editor con el parámetro, no hay segunda pantalla,
  la URL vieja redirige y el editor entiende el parámetro.

= 2.16.50 =

* **Corregido**

* **«Renovar membresía» renueva** (members#214). La URL del endpoint se montaba con un ternario dentro
  del `fetch`: «/me/renovar» solo se añadía cuando `convMiArea` no existía —y siempre existe—, así que
  la petición salía a la raíz del API y devolvía 404. Ahora la URL se compone en PHP (`rest_url` del
  endpoint, con el filtro `convoca_members_url_renovar`) y se embebe entera.
* **El botón de renovar se ve como el resto del área** (members#214): usaba `button button-primary`,
  que son clases del escritorio y no se cargan en el front — salía con el gris del navegador. Nuevo
  `.convoca-boton` en el CSS público, con colores del producto (neutros, no de la paleta de un sitio).
* **Un fallo de renovación explica qué pasó** (members#214): se traduce por estado — sesión caducada,
  renovación no disponible, pasarela caída — y por código. Nunca más un «Error» a secas.
* **El alta de horas no acaba en un 500 por un campo vacío** (members#215): la validación vuelve al
  editor con el aviso y **con lo que se había escrito**, en vez de `wp_die()`.
* **Sin proyectos, la pantalla dice qué falta y lleva a crear el primero** (members#215), en lugar de
  un desplegable vacío.

* **Pruebas**

* `MiAreaJsTest`: el `fetch` va al endpoint completo, sin ternarios, y el botón usa la clase del
  producto; los fallos tienen frase propia.
* `HorasSinProyectosTest`: aviso y enlace cuando no hay proyectos, validación que vuelve al formulario,
  manejador que tolera la ausencia del campo y la regla de fondo (la junta necesita proyecto, el
  voluntario no).

= 2.16.49 =

* **Corregido**

* **Un dato mal escrito en el alta ya no deja el formulario sin responder** (core#143): el sello
  anti-bot se gastaba al validarlo, así que el segundo intento se rechazaba como reenvío. Ahora se
  gasta cuando el alta se acepta, al final del registro.

= 2.16.48 =

* **Corregido**

* **Los enlaces de confirmación de correo y teléfono llevan al área del socio** (members#213). Iban
  fijos a `/mi-cuenta/`, que no existe en todos los sitios (en un sitio el área es `/mi-area/`): el
  socio verificaba y aterrizaba en un 404 aunque el dato quedaba guardado. La URL se resuelve ahora
  por la página del área (slug `mi-area`, o la que lleve el shortcode `[convoca_mi_area]`) y el sitio
  puede fijarla con el filtro `convoca_members_area_url`. Se aplica a éxitos y a errores.

* **Pruebas**

* Tres pruebas nuevas: la URL es la de la página del área, el filtro manda y sin página no se inventa
  `/mi-cuenta/`.

= 2.16.47 =

* **Corregido**

* **El número de socio de respaldo devolvía el identificador de otra tabla.** El arreglo de #209 en 2.16.46
  leía `LAST_INSERT_ID()` después de un `INSERT` que **no** pasaba por un `AUTO_INCREMENT`: en ese caso
  MySQL no toca el último identificador de la sesión y la llamada devolvía el de un `INSERT` anterior de la
  misma conexión. Verificado en la demo con la secuencia real: la primera llamada devolvía `65000`.
  Ahora la expresión va en el propio `VALUES` (`LAST_INSERT_ID(1)`), así que las dos ramas —fila nueva y
  fila existente— dejan el valor bueno.

  Salió en 2.16.46 y se vio al comprobarlo en la demo, no en las pruebas: el arnés no tiene MySQL. Por eso
  la secuencia se prueba también contra la base real.

= 2.16.46 =

* **Permisos**

* **Reconciliar la ficha exige `gestionar_miembros` (#207).** Pedía `edit_posts`, que la tiene cualquier
  autor, y la acción cambia la condición de socio. Ahora la capacidad del propio plugin, la misma que abre
  el listado.
* **El editor comprueba que el post es una ficha (#208).** `edit_post` solo mira el post concreto: con el
  nonce de una entrada cualquiera se escribían las metas de socio y el título en un post que no es un
  socio. Se comprueba el tipo y se exige además `gestionar_miembros`.

* **Datos**

* **Cambiar el teléfono borra su verificación (#198).** Un número nuevo heredaba
  `_convoca_telefono_verificado = 1` del anterior y quedaba como comprobado sin comprobarlo.
* **El número de socio de respaldo ya no puede salir duplicado (#209).** El camino de emergencia hacía
  leer-con-cerrojo, actualizar y, si la fila no existía, insertar: dos aprobaciones simultáneas sin fila
  previa leían ambas «no hay» y una chocaba con la clave única sin que nadie lo viera. Ahora una sola
  sentencia, `INSERT … ON DUPLICATE KEY UPDATE option_value = LAST_INSERT_ID(option_value + 1)`.

* **Cobros**

* **El origen del pago se mira antes del cerrojo (#201).** El cerrojo de deduplicación se toma por
  `$pago_id`, y los identificadores no son únicos entre productos: si members lo tomaba para un pago de
  otro plugin, el suyo —con el mismo número— se descartaba como «ya procesado» y la renovación no se
  registraba.
* **La desinstalación borra todas las ocurrencias del cron (#202).** `wp_clear_scheduled_hook()` sin
  argumentos solo borra las entradas **sin** argumentos; el reintento de pago se programa con cuatro, así
  que seguía disparándose tras desinstalar, llamando a un método que ya no existía. Ahora
  `wp_unschedule_hook()`, que borra el hook entero.

* **Certificados y avisos**

* **Sin objetivo de horas no hay certificado «completado» (#204).** Un plan sin horas deja el objetivo en
  0, y `0 >= 0` daba por completado a quien no había hecho ninguna.
* **El límite de avisos tiene tope: 100 (#203).** `?limit=999999` volcaba la ficha entera en una
  respuesta.

* **Rendimiento**

* **La exportación de socios va por lotes de 200 (#211).** Traía todos los `WP_Post` a memoria y cada fila
  resolvía sus metas una a una; ahora se pagina y se priman las metas del lote con una consulta.
* **El desplegable del editor de horas está acotado a 500 (#211).** Cargaba todas las fichas con sus metas
  en cada visita, para pintar títulos.

* **Mensajes**

* **El aviso de la modalidad Juvenil dice la condición que se aplica (#205).** Decía «menores de 30» y el
  código rechaza a partir de 31: quien tenía 30 leía una condición que no era la suya. Se corrige el
  mensaje, no la condición — cambiarla habría dejado fuera a quien hoy se admite.

* **Traducciones**

Catálogo al día: se incorporan siete cadenas que faltaban de tandas anteriores.

* **Pruebas**

1250 pruebas, 4285 aserciones. Doce casos nuevos, comprobados al revés: reponiendo cada defecto, los doce
fallan.

= 2.16.45 =

* **Seguridad**

* **La actividad de «Mi área» se pinta escapada (#206).** El título iba crudo a `sprintf`: uno con HTML,
  de quien tenga `unfiltered_html`, salía tal cual, y el `href` sin `esc_url`. Ahora `esc_html( … )` y
  `esc_url( … )`, y la fecha también.
* **El carnet temporal ya no queda legible por otros usuarios del servidor (#210).** Se escribía en
  `sys_get_temp_dir()` con el umask de siempre (0644), y lleva nombre y número de socio. Ahora se abre en
  exclusiva (`xb`: falla si ya existe, así no se puede plantar un enlace simbólico), se baja a `0600`
  **antes** de escribir y solo entonces se vuelca.
* **El identificador del certificado pasa de 5 a 10 caracteres (#200).** Eran 60 millones por año: un
  barrido con paciencia descubría nombre y horas de los voluntarios. Con 10 son 3,6 · 10^15. Los
  certificados ya emitidos siguen valiendo. Y la página de verificación tiene tope de 20 intentos por IP y
  hora.
* **El enlace del justificante sirve una sola vez (#199).** Quien lo tuviera —un reenvío, el historial del
  navegador— podía sustituir el justificante tantas veces como quisiera hasta que caducara. Se anota el
  enlace gastado en la ficha, y se anota **después** de guardar: si la subida falla, el socio reintenta
  con el mismo enlace.

* **Traducciones**

Catálogo al día.

* **Pruebas**

1238 pruebas, 4255 aserciones. Ocho casos nuevos, los cuatro comprobados al revés: reponiendo el defecto,
cinco de ellos fallan.

= 2.16.44 =

* **Seguridad**

* **Los POST del panel del socio ya no se pueden forzar desde otro sitio (#197).** La sesión del socio es
  una cookie **propia** (`convoca_member_session`), así que la comprobación de nonce de WordPress no la ve:
  `rest_cookie_check_errors` solo mira la cookie de sesión de WP. Con `SameSite=Lax`, un POST desde otro
  sitio no lleva la cookie — pero desde un **subdominio** del mismo dominio registrable sí, porque cuenta
  como same-site. Eso permitía forzar `/me/unsubscribe`, `/me/renovar` o el cambio de perfil con un
  formulario desde `cualquier.cosa.tudominio.com`.
  Ahora, en los métodos que no son GET, se exige que `Origin` (o, si no viene, `Referer`) sea
  **exactamente** el host del sitio. Un subdominio tiene otro origen y no pasa. Sin ninguna de las dos
  cabeceras tampoco se pasa: no saber de dónde viene no es permiso.

* **Pruebas**

1230 pruebas, 4214 aserciones. Seis casos sobre el origen: otro host, un subdominio, el mismo host, el
`Referer` del mismo sitio, sin origen y un GET. Comprobados al revés: desactivando la comprobación, fallan.

= 2.16.43 =

* **Corregido**

* **El acceso vuelve a cerrarse por cuenta, y solo ahí (core#111, members#46).** El núcleo pasó a no cerrar
  la puerta por identidad para que un tercero no pudiera dejar fuera a una socia mandando intentos con su
  correo. Era lo correcto en los formularios públicos y **no** en el acceso: ahí el atacante prueba
  contraseñas contra una cuenta concreta y, sin bloqueo por cuenta, puede seguir desde otra dirección.
  `Member_Auth` pide el bloqueo por identidad; el alta de socio y el voluntariado, no.
* **Y la sede deja de quedarse fuera.** Cuando alguien agotaba su cupo, el tope de conexión bajaba a `$max`
  y tumbaba a todas las personas de la misma línea. Ahora el refuerzo baja a la mitad del normal.

* **Pruebas**

1224 pruebas, 4205 aserciones. Actualizados los casos que describían el comportamiento anterior y los que
pasaban por el defecto del arnés (`user_can()` con un id devolvía siempre `false`, así que las pruebas de
permisos no comprobaban nada).

= 2.16.42 =

* **Corregido**

* **El voluntario se identifica por el vínculo canónico de la ficha (#188).** `save_hours_record()`
  escribe `_convoca_usuario_id` desde `_convoca_user_id`, y la aprobación deja de adivinar por el
  correo o por el autor del post: sin vínculo no se aprueba (un admin sí puede).
* **La dirección del perfil REST se guarda cifrada (#189).** Pasa por `Datos_Socio::guardar_meta()`,
  que es la única puerta de los campos cifrados.
* **`confirm_email` exige correo pendiente (#190).** Sin él, aplicar el cambio dejaba la ficha sin
  correo.
* **Buscar socios exige gestión (#191).** Un socio cualquiera ya no puede averiguar por teléfono,
  correo o DNI a quién pertenece una ficha, ni listarlas con dos letras.
* **El alta no enlaza cuentas con permisos ni ya vinculadas (#192).** Esas fichas quedan sin cuenta
  con una incidencia anotada, en vez de sobrescribir el vínculo de un editor.
* **El pago tiene que cuadrar con la cuota (#193).** Un importe distinto no renueva: se anota la
  incidencia para revisar.
* **El enlace de pago del metabox redondea y reutiliza el pendiente (#194).** `(int) ( 19.99 * 100 )`
  daba 1998; ahora es `round()` sobre `precio_renovacion()` y no se apilan pagos.
* **El metabox valida la transición antes de tocar número y cuota (#195).** Un cambio rechazado deja
  la ficha como estaba.
* **`approve_member` avisa después del COMMIT (#196).** El correo de bienvenida ya no sale dentro de
  una transacción que puede revertirse, y el ROLLBACK limpia la caché de la ficha.

= 2.16.41 =

* **Corregido**

* **Un monitor ya no ve datos de socios (#184).** `gestionar_miembros` y
  `gestionar_documentos_voluntariado` dejan de repartirse a `monitor_actividad` y `shop_manager`: esa
  capacidad desbloquea el DNI descifrado, la búsqueda de socios y el alta de fichas. El monitor tampoco
  recibe ya `publish_posts` ni `read_private_posts`, que le dejaban publicar en el blog y leer entradas
  privadas. La migración 2.16.41 quita esas capacidades en las instalaciones que ya las tenían.
* **El editor de horas solo actualiza registros de horas (#183).** Con un `id` de otro tipo de contenido,
  el guardado convertía ese post en `registro_hora` y perdía su contenido.

= 2.16.40 =

* **Corregido**

* **El enlace de renovación se conserva (#128).** La URL firmada se guarda con el pago y se devuelve
  byte a byte en las siguientes pulsaciones, en vez de regenerar la firma con otro timestamp.

= 2.16.39 =

* **Corregido**

* **La búsqueda del pago pendiente usa el meta real del gateway (#128).** El gateway guarda
  `_convoca_status`/`pending`, no `_convoca_estado`/`pendiente`; la consulta corregida reutiliza el
  pago también desde el cron.

= 2.16.38 =

* **Corregido**

* **Renovar dos veces reutiliza el pago pendiente (#128).** La renovación manual devuelve el mismo
  `pago_id` y enlace si ya hay uno pendiente, y elige el método de `payment_methods` del plan en vez
  de forzar tarjeta.

= 2.16.37 =

* **Corregido**

* **Pestañas de Mi Área operables con teclado (#129).** `role="tablist"`/`tab`/`tabpanel`,
  `aria-selected` y `tabindex` gestionados; flechas recorren, Intro y Espacio activan, y el panel
  anuncia su pestaña con `aria-labelledby`.

= 2.16.36 =

* **Corregido**

* **Errores del alta asociados a su campo y foco al cambiar de paso (#130).** Un solo aviso por
  campo con `id` y `aria-describedby`; al avanzar, el foco va al título del paso y se anuncia
  «Paso N de 4».

= 2.16.35 =

* **Corregido**

* **La fecha de nacimiento también se valida al salir del campo (#131).** Además de los otros
  cuatro campos, una fecha futura se marca en el sitio.

= 2.16.34 =

* **Corregido**

* **La validación en vivo escucha los campos reales (#131).** Los selectores usan los `id` del
  formulario (`#conv-dni`, `#conv-email`, `#conv-telefono`, `#conv-nombre`, `#conv-fechanac`), no la
  copia inexistente con prefijo `conv-alta-`.

= 2.16.33 =

* **Corregido**

* **«voluntariado» no se acepta como pago de un plan con cuota (#132).** Se rechaza con un mensaje
  que remite al formulario de voluntariado. Con un plan de importe 0 el alta queda como
  `pendiente_documentacion`, con cuota `no_aplica` y sin pedido de pago.

= 2.16.32 =

* **Corregido**

* **El aviso de alta lleva los dos argumentos que espera Core (#133).** En 2.16.31 el hook
  `convoca_members_created` se emitía con un solo argumento y Core lanzaba un fatal al registrar;
  ahora recibe `id` y los datos del alta, después de construirlos.

= 2.16.31 =

* **Corregido**

* **Alta y re-alta dejan su asiento en el historial (#133).** El estado se escribe desde
  `Estados::change()`, no antes; el alta registra «Registro inicial» y
  `_convoca_fecha_pendiente_pago`, y la re-alta «Re-alta» sin borrar lo anterior.

= 2.16.30 =

* **Corregido**

* **Altas simultáneas de la misma persona se serializan (#134).** Cerrojo
  `convoca_alta_<hash>` por DNI+correo antes de la transacción; la segunda recibe `409` y el
  cerrojo se libera siempre en `finally`.

= 2.16.29 =

* **Corregido**

* **Voluntariado y socios comprueban el DNI en el mismo sitio (#135).** El alta de voluntariado
  consulta la ficha (`Datos_Socio::ficha_por_dni()`), no la meta de usuario que el alta de socios no
  escribe.

= 2.16.28 =

* **Corregido**

* **Cobro y revisión de vencimientos comparten cerrojo (#136).** El listener de pago usa
  `convoca_autorenewal_{id}`; si el cron lo tiene tomado, reprograma el pago en 10 minutos y lo
  libera siempre en `finally`.

= 2.16.27 =

* **Corregido**

* **Panel y cron cobran la misma tarifa al renovar (#137).** Ambos usan la tarifa vigente del plan
  mediante `CPT_Miembro::precio_renovacion()`; el filtro `convoca_members_precio_renovacion` permite
  conservar una tarifa o aplicar una diferencia expresa.

= 2.16.26 =

* **Corregido**

* **La renovación por horas deja constancia en el historial (#138).** Un asiento con horas, objetivo y
  cambio de vigencia; sin pago ni recibo.

= 2.16.25 =

* **Corregido**

* **Una sola fecha de nacimiento (#140).** El alta y el autoservicio usan
  `_convoca_fecha_nacimiento`; `_convoca_cumpleanos` se migra al canónico sin borrarse.

= 2.16.24 =

* **Corregido**

* **Buscador de Mi Área accesible (#141).** Etiqueta `for` en el campo, nombre accesible en el botón
  y región `role="status"` que anuncia la búsqueda, el número de resultados o la ausencia de ellos.

= 2.16.23 =

* **Corregido**

* **Los seis filtros del listado tienen etiqueta propia (#142).** El lector de pantalla anuncia
  «Estado del socio», «Tipo», «Plan», «Cuota», «Privacidad» o «Consentimiento» aunque el valor
  elegido no sea la primera opción.

= 2.16.22 =

* **Corregido**

* **El código de acceso legado deja de presentarse como credencial (#143).** Se retira del panel y
  de `GET /me`; la meta se conserva solo para exportación e importación heredadas.

= 2.16.21 =

* **Corregido**

* **Una sola definición de `fetchProfile` (#144).** Se retira el stub sobrescrito; el panel
  conserva la implementación efectiva que carga el perfil.

= 2.16.20 =

* **Corregido**

* **El alta AJAX devuelve `member_id` (#145).** El adaptador expone el `id` real, evita avisos de
  índice indefinido y no repite el hook legado de creación, que Core ya atiende.

= 2.16.19 =

* **Corregido**

* **La descarga de documentos usa el vínculo canónico (#146).** El titular se resuelve con
  `_convoca_user_id` de la ficha; para fichas sin cuenta se mantiene `_convoca_member_id`.

= 2.16.18 =

* **Corregido**

* **Contraste AA en la vista de renovación (#114).** Las reglas de alerta se aplican también en
  `mi-area.css`, que es la hoja que carga esa pantalla; antes solo estaban en la CSS pública.

= 2.16.17 =

* **Corregido**

* **El enlace del aviso de renovación alcanza contraste AA (#114).** Las alertas declaran fondo y
  color propios (`--info`, `--warning`) y el enlace hereda el color del texto con subrayado.

= 2.16.16 =

* **Corregido**

* **Activar a mano concede la condición de socio (#119).** Aprobar desde el listado o activar en el
  editor registra `es_socio` con cumplimiento `manual`; la reconciliación reconoce la activación
  manual sin inventar un pago.

= 2.16.15 =

* **Corregido**

* **El editor no anuncia un cambio de estado que no ocurrió (#120).** Valida la transición antes de
  escribir; si falla, no toca título, número ni cuota y muestra el motivo. Si el fallo llega después,
  restaura número y cuota.

= 2.16.14 =

* **Corregido**

* **La solicitud de baja no finge éxito (#121).** Si `Estados::change` falla, responde `409` con el
  motivo, no cambia nada y no dispara el aviso; solo hay `success` cuando el estado cambió.

= 2.16.13 =

* **Corregido**

* **«Aprobar alta» solo aparece cuando procede (#122).** Exige `edit_users` y una transición válida
  a `activo`; una baja no se reactiva con un clic y las reactivaciones piden confirmación.

= 2.16.12 =

* **Corregido**

* **El cambio de correo actualiza la cuenta de WordPress (#123).** Al confirmar, el correo se aplica
  también a `wp_users.user_email`; si otro usuario ya lo usa, no se cambia y se avisa.

= 2.16.11 =

* **Corregido**

* **El buscador encuentra por nombre y apellidos (#124).** El alta y la importación guardan
  `_convoca_nombre` y la búsqueda incluye nombre, apellidos, correo, DNI y teléfono.

= 2.16.10 =

* **Corregido**

* **La paginación sobrevive a la página 2 (#126).** La consulta ya no desactiva el recuento: con 21
  fichas hay dos páginas y con 45, tres; la búsqueda y los filtros se conservan al navegar.

= 2.16.9 =

* **Corregido**

* **El listado refleja al instante las altas y ediciones (#127).** La caché se consulta antes de la
  consulta completa y se invalida al crear, editar, cambiar de estado o borrar una ficha.

= 2.16.8 =

* **Corregido**

* **La baja en lote ya se aplica (#125).** El manejador comprueba `_convoca_nonce`, el nonce que emite
  el formulario, en vez de `_wpnonce`; sigue comprobando `edit_post` ficha a ficha y deja historial.
* **Pruebas alineadas con el cifrado del core.** La suite inyecta la clave y los dobles siembran el
  índice ciego del DNI, como los datos reales.

= 2.16.7 =

* **Corregido**

* **Probar un webhook dice la verdad (#50).** Si la entrega falla, la pantalla avisa del fallo en vez de
  anunciar «Ping enviado»; con un 200 sigue confirmando el envío.

= 2.16.6 =

* **Corregido**

* **El alta rechaza nombre y DNI vacíos (#23).** `Process_Member::register()` devuelve `validation_error`
  con el campo que falta antes de crear la ficha; un DNI con letra inválida tampoco pasa.
* **El aviso de alta usa el identificador real (#D5).** El adaptador AJAX publica `id`, no `member_id`.
* **Sin pruebas incompletas en Members.** Las dos regresiones pendientes de #23 y #26 quedan activadas:
  el contador de importación solo suma filas creadas y el alta vacía se prueba en el motor.

= 2.16.5 =

* **Corregido**

* **La ficha familiar/juvenil guarda la clave del subplan cobrado (#115).** `_convoca_plan` deja de llevar la
  modalidad; renovación automática, objetivo de horas y filtro del listado resuelven el plan correcto.
* **«Cerrar sesión» invalida la sesión en el servidor (#116).** Nueva ruta `POST /me/logout`; el botón de Mi
  Área la llama y después recarga. Antes solo intentaba borrar una cookie distinta de la real.
* **Una ficha de baja ya no abre sesión de WordPress (#117).** El estado se comprueba antes de emitir la cookie.
* **La baja automática alcanza a los suspendidos (#118).** El cron de expiraciones incluye `suspendido`, no solo
  `activo`; la suspensión previa ya no detiene el ciclo.

= 2.16.4 =

* **Corregido**

* **El aviso del paso 1 se limpia al elegir un plan**
* El cambio de radio de plan oculta el aviso de validación anterior.

= 2.16.3 =

* **Seguridad**

* **`wp convoca-members migrar-opciones`** cifra el IBAN que siga en claro en
  `convoca_members_settings` y `convoca_gateway_settings`, con copia previa en
  `{prefijo}convoca_cifrado_previo`. `--dry-run` solo cuenta. Idempotente.

= 2.16.2 =

* **Seguridad**

* **Cifrado en reposo de DNI, direcciones y notas.** Las escrituras pasan por
  `Datos_Socio::guardar_meta()` y `guardar_meta_usuario()`: el valor se cifra con
  `Convoca\Core\Cifrado` y el DNI deja su índice ciego para buscar por igualdad sin descifrar la tabla.
  Las lecturas usan `leer_meta()` / `leer_meta_usuario()` o `dni()` con capability y auditoría.
* **Migración con copia previa.** `wp convoca-members migrar-cifrado [--dry-run] [--limit=N]` cifra lo
  que siga en claro, guarda las filas originales en `{prefijo}convoca_cifrado_previo` y es idempotente.
  Exige `CONVOCA_ENCRYPTION_KEY` válida; sin llave no toca nada.
* La búsqueda por DNI usa el índice ciego cuando hay llave y mantiene el meta en claro cuando no la hay.

= 2.16.1 =

* **Corregido**

* **#109 — la importación CSV pasa por la máquina de estados.** Se acabó el `update_post_meta`
  directo: `Estados::change()` deja el historial («Importación CSV») y dispara la bienvenida por el
  camino único.
* La casilla «Enviar email de bienvenida a cada socio» ya manda ese correo: antes solo avisaba a
  administración. Sin casilla no sale bienvenida, pero el aviso interno y el historial quedan.
* `Estados::registrar_nota()` para fichas que ya estaban activas: la importación queda auditada sin
  cambiar de estado.
* Filtro `convoca_members_enviar_bienvenida` para silenciar la bienvenida sin saltarse el estado.

= 2.16.0 =

* **Añadido**

* **#105 — cada intento de alta queda registrado**, también los que no llegan a socio: aceptado,
  rechazado por validación, bloqueado por el limitador, sin sello o detectado como bot. Va a la tabla
  `convoca_intentos` del core con el correo y la IP **hasheados** (HMAC), no en claro, y con el motivo
  cuando lo hay (el primer mensaje de error, recortado).
* **#106 — barrera anti-bot en el alta**: honeypot (`convoca_web`) y sello de tiempo firmado
  (`convoca_t`, 3 s mínimo, 24 h de vigencia) del core. Un bot recibe un error genérico, sin pistas sobre
  qué campo falló. Si el formulario llega sin sello —una página cacheada puede servirse sin él— **no se
  bloquea**, pero se anota como `sin_sello` para medirlo.

Requiere `convoca-core` 2.5.0 o superior.

= 2.15.2 =

* **Corregido**

* **#104 — el bloqueo del login responde 429, no 401.** Un 401 significa «credenciales mal» y mandaba a los
  clientes a «contraseña incorrecta» cuando lo que tocaba era esperar. Ahora el error `rate_limited` lleva
  `status 429` y `retry_after` (900 s), la respuesta incluye `retry_after` y la cabecera `Retry-After`.
  `Member_Auth::LOGIN_LOCKOUT_SECONDS` pasa a público porque es la política que necesita la API.

1 prueba nueva: el bloqueo del login devuelve 429 y 900 segundos.

= 2.15.1 =

* **Corregido**

* **la página de justificante puede no existir** y entonces el correo se quedaba sin enlace: `url()` la
  crea en el momento (`asegurar_pagina()`) y `pagina()` también reconoce una página con el shortcode en
  otro slug. Detectado al verificar #102 en la demo, donde la opción estaba vacía y no había página.

1 prueba nueva.

= 2.15.0 =

* **Corregido**

* **#101 — el correo de solicitud sale después del pedido de pago.** Antes se enviaba antes de crear el
  pedido, así que el «Concepto» de la transferencia caía al nombre de la persona porque
  `_convoca_pago_id` todavía era 0. Tesorería no podía casar el ingreso con la ficha; ahora el correo
  lleva el mismo código que la página de pago.
* **#102 — el correo de solicitud dice dónde subir el justificante.** El bloque de la transferencia
  incluía el enlace firmado de 3 días (`Justificante::url()`, sin sesión, caduca y lo dice) y el botón de
  respaldo de `solicitud_recibida` pasa de «Acceder a Mi Área» a «Subir el justificante»: a un socio
  recién inscrito Mi Área le está cerrada («las credenciales llegan al ser aprobado»).

3 pruebas nuevas en `CorreoSolicitudTest`.

= 2.14.1 =

* **Corregido**

* **#103 — la API ya no acepta el plan «voluntariado».** No es una cuota que el formulario ofrezca, pero
  entraba por la API y dejaba una ficha de 0 € en `pendiente_pago` para siempre, sin cobro que la sacara
  de ahí. Ahora se valida que el plan sea de una modalidad elegible (Numerario, Familiar o Juvenil), tanto
  en `validate()` como en `register()`.

1 prueba nueva: `test_el_plan_voluntariado_no_es_una_cuota`.

= 2.14.0 =

* **Corregido**

* **#107 — subir el justificante ya no da la condición de socio.** Se guarda, se marca como pendiente y
  se avisa a administración; la ficha sigue en `pendiente_pago` hasta que alguien comprueba el ingreso.
  Antes, subir cualquier fichero (una foto del gato servía) activaba la ficha sin verificación, mientras
  la página de pago prometía justo lo contrario.
* **#108 — el justificante tiene tipo y tope.** Solo PDF, JPG o PNG (extensión **y** tipo declarado), y
  como máximo 5 MB, comprobado antes de `media_handle_upload`; además se sube con `mimes` propios,
  nombre saneado (`justificante-<ficha>-<fecha>.<ext>`) y marca de privado. Antes entraba cualquier cosa
  del tamaño que permitiera el servidor en la biblioteca de medios, desde un enlace público.

La página de resultado dice ahora la verdad: «lo revisaremos y te avisaremos cuando esté comprobado».
Los errores de tipo y tamaño se explican en la propia página.

4 pruebas nuevas en `JustificanteTest`.

= 2.13.1 =

* **Corregido**

* **el campo marcado cuando falta el tutor era el equivocado.** «El nombre del tutor o tutora es
  obligatorio» casaba también con `nombre` y el formulario marcaba el nombre de la persona en vez del
  tutor. Ahora cada mensaje se queda con el primer campo que le corresponde.

= 2.13.0 =

* **Corregido**

* **#93 — un menor ya no se da de alta sin tutor.** El servidor exige nombre y DNI del tutor cuando la
  fecha de nacimiento da menos de 18 años, valida la letra del DNI y solo marca `tutor_autorizacion`
  cuando hay datos de verdad. Antes aceptaba la ficha con la autorización puesta y el tutor vacío.
* **#94 — el método de pago tiene que ser del plan.** Se rechaza lo que el plan no admite antes de crear
  la ficha, en vez de guardarlo y quedarse sin pedido de pago. `voluntariado` no es un cobro y se admite
  siempre.
* **#95 — el camino sin JavaScript pasa por el limitador.** El cupo vive ahora en el motor del alta, así
  que los tres accesos (REST, AJAX y formulario clásico) cuentan en el mismo sitio y no hay una puerta
  sin guarda.
* **#96 — un rechazo del servidor marca el campo y vuelve al paso.** La respuesta lleva `fields` (campo →
  mensaje), el formulario salta al paso que lo contiene, lo marca y le lleva el foco. Sin JavaScript, el
  aviso se pinta en la página (antes se quedaba en la URL) y el campo se marca con `aria-invalid`.
* **#97 — el navegador comprueba lo mismo que el servidor.** DNI/NIE con su letra y teléfono español, con
  el mismo algoritmo, antes de enviar.
* **#98 — el teléfono se normaliza.** `+34 600 111 222`, `600-111-222`, `600.111.222`, `(600) 111 222` y
  `0034…` son el mismo número; se guarda en nueve cifras.
* **#99 — un fallo de validación no gasta cupo.** El limitador se mira después de validar, sube a 6 altas
  válidas por correo y hora, y el aviso dice el correo afectado y a quién escribir.
* **#100 — el paso 1 se lee como un texto.** «Desde» solo aparece si hay más de una modalidad, y las horas
  van con coma decimal (22,5 h, no 22.5h).

* **Añadido**

* `Telefono` (normalización y validación) y `Formato` (precio y horas), con 8 pruebas nuevas.

= 2.12.3 =

* **Corregido**

* **el carnet y el certificado usan el color del sitio** (#92): `Estilos_PDF` gana `uva()` y
  `naranja()`, que leen `Site_Settings` y caen a la marca solo si no hay ajuste. La sustitución se hace
  al final del documento (`Estilos_PDF::aplicar()`), en un solo sitio, para no tocar los constructores
  de HTML.
* **las páginas se resuelven, no se escriben** (#92): nuevo `Paginas::url()` busca la página por slug y,
  si el sitio la ha renombrado, por su shortcode; si no hay ninguna, usa un respaldo que existe. Lo usan
  el QR del carnet (`verificar-socio`), el del certificado (`verificar-certificado`) y el enlace del
  correo al área del socio.

Tres pruebas nuevas para los colores y la resolución de páginas.

= 2.12.2 =

* **Cambiado**

* **el CSS deja de depender de la paleta del tema**: Las tres hojas (pública, área del socio y administración) usan tokens neutros en vez de **68 presets** y **34 colores** de la paleta de un cliente. Los plugins usan tokens `--conv-*` con valor
  neutro y el tema de Convoca los rellena con su paleta, así que su aspecto no cambia. Prueba nueva
  (`CssTokensTest`) que falla si vuelven los presets o un color de cliente.

= 2.12.1 =

* **Añadido**

* **el DNI se puede configurar** (#90): ajuste «DNI/NIE en los formularios» con obligatorio, opcional o no
  pedirlo, por defecto obligatorio. Se aplica al alta de socio y al voluntariado: con «no pedirlo» el campo
  no se pinta ni se guarda; con «opcional» se valida solo si viene relleno. El DNI del tutor de un menor
  sigue siendo obligatorio. Ocho pruebas nuevas.

* **Corregido**

* **una página opcional que falta es un aviso, no un error crítico** (#89): de las seis páginas con
  shortcode, solo «Alta de Socio» y «Área de Miembro» son imprescindibles; Voluntariado, Verificación,
  Renovar y Panel de Reservas salen como aviso. El panel ya separa las dos cuentas desde core 2.4.5.

= 2.8.41 =
* Accesibilidad: el botón de acceso del área de socio ya no depende de una variable de paleta que
  WordPress solo emite cuando los bloques de la página la usan. Sin ella, el respaldo dejaba blanco
  sobre naranja brillante (2.4:1), por debajo del mínimo exigible. Medido con axe.

= 2.8.40 =
* Desinstalación: se limpian todas las tareas programadas del plugin. Antes se
  quedaban puestas y seguían disparándose tras borrarlo (medido en un WordPress limpio).
* Prueba nueva: todo gancho que el plugin programa tiene que aparecer en su desinstalación.

= 2.8.26 =
* El precio de cada plan y el texto de horas del alta de socio no cumplian AA sobre blanco (2.41:1 y 3.54:1). Pasan a naranja-oscuro (5.07:1) y gris-texto (6.28:1).

= 2.8.25 =
* El correo de objetivo de voluntariado ya no se envía dos veces: el mismo aviso estaba registrado con el nombre vigente y con uno retirado, y el lanzador disparaba los dos.

= 2.8.19 =
* Base de estilos común de los documentos (`Estilos_PDF`): la tipografía y los colores de la marca en un solo sitio para el carnet, el acuerdo y el certificado, y escritas las trampas de Dompdf (no hay flexbox; `overflow: hidden` recorta los contenedores con flotantes; `box-sizing: border-box` no se respeta; `@media print` no existe; la tipografía no tiene emojis; no hay variables CSS) para que un documento nuevo no tropiece con ellas.
* La base se antepone a la hoja de cada documento, así que no cambia lo que ya se veía: comprobado antes y después, los tres documentos salen igual.

= 2.8.18 =
* El certificado de voluntariado sale con las horas en la convención del castellano: decía «18.5 horas» con punto fijo; ahora dice «18,5 horas» (y «1.234,5» si algún día hay muchas). No se sigue el formato del idioma del sitio porque, medido en la demo (locale es_ES y traducciones cargadas), WordPress devolvía el formato inglés —«1,234.5»—: el documento salía con las letras en castellano y las cifras en inglés. Hay un filtro (`convoca_documento_horas`) para quien quiera otra convención.
* La etiqueta del plan del certificado podía llevar emoji y se imprimía como «? Bronce» (la tipografía del PDF no tiene ese glifo): ahora se quita el emoji y se conserva el texto, igual que en el carnet.
* Las ayudas de texto de los PDF (emojis y formato de horas) viven en un solo sitio (`Texto_PDF`), en vez de repetirse en cada documento.

= 2.8.17 =
* La tarjeta del PDF ya no lleva dentro el botón «IMPRIMIR / GUARDAR PDF» y su página es la tarjeta (119x74 mm) en lugar de un folio A4 con la tarjeta flotando en medio.
* El carnet se imprimía recortado (solo dos líneas de texto): `overflow: hidden` en la cabecera y el pie hacía que Dompdf los calculase con altura cero y recortase su contenido. El logo, las insignias, la fecha y el QR no se pintaban aunque siguieran en la capa de texto. Las tres zonas se reparten además con posiciones absolutas (el carnet tenía un tercio vacío).
* Un nombre largo se cruzaba con el pie del carnet: ahora el nombre ajusta su tamaño por longitud (probado con 107 caracteres).
* La tarjeta salía en dos páginas: Dompdf le sumaba el padding y el borde a las medidas (450x280 se le iban a 510x340), no entiende flexbox (las tres zonas se apilaban y el QR se salía) y contaba los adornos que sobresalen del folio. En PDF se usan las medidas del contenido y las zonas se colocan con flotantes.
* Un emoji en la etiqueta del plan salía como «?» en el PDF (Helvetica no tiene ese glifo): ahora se quita el emoji y se conserva el texto.
* El acuerdo cabe en una página: el sello de aceptación se iba a la segunda.
* El marcador de la firma digital se reconocía solo con el nombre nuevo de la clase (`Signature`); las plantillas guardadas con el nombre antiguo (`BDV_Signature`) no se sustituían y el sello caía al final. Ahora se aceptan los dos.
* La tarjeta ya se puede generar fuera del escritorio: usaba `wp_tempnam()` (de `wp-admin`) y un correo de cron que la adjuntase moría con «Call to undefined function wp_tempnam()».

= 2.8.16 =
* El panel de socio pinta los enlaces que cada sitio declare con el filtro `convoca_mi_area_links` (en Ejemplo, /turnos/ y /mi-perfil/), en lugar de llevar rutas de un sitio concreto.
* Una entrada al filtro sin URL o sin texto se ignora en vez de romper el panel.

= 2.8.15 =
* La migración de plantillas vuelve a ejecutarse para recuperar los enlaces al panel escritos a mano.

= 2.8.14 =
* Los enlaces al área privada salen de la página real del sitio (Core los resuelve), no de la ruta `/mi-area/` escrita a mano; la migración recupera los que ya estaban guardados.

= 2.8.13 =
* La migración de plantillas repara los botones rotos que quedaron guardados: «http://link_pago» vuelve a ser «{link_pago}», así que el enlace se sustituye de verdad.

= 2.8.12 =
* El correo de confirmación de cambio de email y el de verificación de teléfono **no salían**: sus plantillas no estaban en la lista que edita el admin, y al guardar esa página se borraban de la opción. Ahora están en la lista y la migración repone las de fábrica que falten sin tocar las del sitio.
* Los botones de esos dos correos usan el botón común de Convoca, como el resto.

= 2.8.11 =
* El correo de bienvenida ya no repite el asunto en su primera línea: el asunto presenta («¡Bienvenido/a, {nombre}! Ya formas parte de…») y el cuerpo saluda sin el nombre del sitio. La migración de plantillas reescribe el saludo guardado solo si conserva el de fábrica.
* El correo de objetivo de voluntariado completado no se envía si el miembro no tiene horas acreditadas: felicitaba por «completar 0h» y ofrecía un certificado que no existe.

= 2.8.8 =
* El correo de solicitud recibida distingue **alta** de **renovación**: dice «tu solicitud de alta» cuando la ficha es nueva y «tu solicitud de renovación» cuando la persona vuelve (re-alta). Antes decía «tu solicitud» a secas.
* Nota: las plantillas guardadas en un sitio no se actualizan solas al subir el plugin; hay que migrar el texto de la plantilla (ver `docs/`).

= 2.8.7 =
* **La cuota del primer año se abona siempre.** El compromiso de voluntariado ya no exime de la cuota en el alta: la ficha queda pendiente de pago y solo pasa a activa cuando se cobra (o cuando la junta la activa a mano).
* **Renovación con dos vías a partir del segundo año:** pagar la cuota o acreditar las horas de voluntariado que exige el plan (25 h / 50 h en los planes por defecto). El mínimo sale del plan, no de un valor fijo.
* Si no se alcanzan las horas, el socio no pierde su condición de golpe: se le exige la cuota y se aplican los días de gracia de siempre.
* **Corregido:** en el formulario de alta, los métodos de pago no se mostraban nunca (quedaban ocultos), así que un usuario no podía completar el alta. Ahora se muestran siempre y el detalle del método (IBAN o pasarela) aparece al elegirlo.

= 2.8.6 =
* Los avisos de renovación y de pago resuelven la página real ([convoca_renovar] / la del Gateway) y, si no existe, enlazan al panel del socio: se acabaron los enlaces a /renovar/ y /pagar/ escritos a mano, que daban 404 si el sitio no tenía esas páginas.
* El diagnóstico de Salud comprueba la página de renovación.

= 2.8.5 =
* Ajustes → Salud: la comprobación de la página de alta buscaba el shortcode `[convoca_alta]`, que no existe, y daba error permanente. Ahora busca el real, `[convoca_alta_socio]`.

= 2.8.4 =
* Al generar el pago de la cuota se entrega el correo del socio, para que reciba el recibo y el aviso de caducidad del enlace. Se aplica al alta, la reactivación, la renovación, el recordatorio y el pago manual desde la ficha.

= 2.8.3 =
* Rendimiento: mi-area.css y mi-area.js solo se cargan en las páginas que pintan el área de socios (antes, en todo el front).
* Desinstalación: borra sus tablas, opciones y cron pendientes; respeta el ajuste de conservar datos.

= 2.7.2 =
* Security: CPT miembro ya no se expone vía REST por defecto (show_in_rest=false) — antes listaba nombres de socios en /wp/v2/miembro.
* Security: búsqueda /search exige sesión de socio para miembros (anónimos solo actividades) y no devuelve emails.
* Security: fix IDOR en descarga de documentos — propiedad resuelta desde la sesión de socio; huérfanos denegados a terceros.
* Security: verificación de duplicados en alta usa SELECT ... LIMIT 1 FOR UPDATE (COUNT(*) FOR UPDATE no bloquea en MySQL).
* Security: Estados::change usa lock atómico en BD en vez de transients no atómicos.
* Security: transiciones de horas de voluntariado atómicas (UPDATE condicional) — sin hooks duplicados en doble aprobación.
* Security: creación de miembro exige capability gestionar_miembros (antes edit_posts).

= 2.7.1 =
* Fix: el formulario de alta y el registro respetan el flag active de los planes — un plan desactivado ya no aparece ni puede contratarse.
* Fix: los selectores Familiar/Juvenil solo se muestran si hay sub-planes activos de esa modalidad (evita min() sobre array vacío).
* Fix: la validación de edad juvenil depende de la modalidad del plan, no del prefijo del slug (robusto al renombrar IDs cortos).

= 2.7.0 =
* New: Manual membership renewal (button in member panel + `[convoca_renovar]` shortcode)
* New: Member profile editing (address, phone, email, birthday)
* New: Email and phone verification via emailed confirmation links
* New: Configurable email provider (wp_mail / Mailgun)
* Fix: Member panel REST namespace (convoca-members/v1)
* Fix: Member sequence MAX(id) SQL error on paid signups

= 2.6.2 =
* Improvement: 92 unit tests, 250 assertions
* New: Membership state transition tests
* Fix: PDF certificate generation with real QR code

== Screenshots ==

1. Members list with filters
2. Member profile with history
3. Registration form (frontend)
4. PDF certificate example
5. Volunteer hours panel

== Frequently Asked Questions ==

= Does it require Convoca Core? =

Yes. Convoca Members requires Convoca Core to be active.

= Can I manage fees? =

Yes. You can create manual payments and track fee status per member. Integration with Convoca Gateway enables online payments.

= Are PDF certificates generated locally? =

Yes. Certificates are generated on your server with Dompdf. No external service is involved.

== Upgrade Notice ==

= 2.7.0 =
* Manual renewal, profile editing and email/phone verification. Recommended update.

= 2.6.2 =
* Compatibility and stability improvements. Recommended update.
