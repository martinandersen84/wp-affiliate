=== WP Affiliate ===
Contributors: ideaalab
Tags: woocommerce, affiliate, comisiones, cupones, marketing
Requires at least: 5.9
Tested up to: 6.9
Requires PHP: 7.3
Stable tag: 0.7.1
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Marketing de afiliados para WooCommerce: seguimiento por enlace y cupón, comisiones, pagos y programas.

== Description ==

WP Affiliate gestiona un programa de afiliados sobre WooCommerce:

* **Afiliados.** Registro público con un formulario corto o alta manual desde el escritorio. Cada programa decide si los registros se aprueban solos o a mano.
* **Seguimiento por enlace y por cupón.** Cada afiliado tiene un código, que es a la vez su enlace y su cupón. El cupón cuenta siempre; el enlace, solo en la primera compra del cliente con ese afiliado.
* **Comisiones.** Se calculan automáticamente al pasar el pedido a un estado válido, con base configurable (con o sin envío e impuestos). Aprobación manual o automática, con días de espera para cubrir el plazo de devolución.
* **Programas.** Comisión fija, por porcentaje, por tramos o por reglas. Se crean y editan desde el escritorio, con su descuento para el comprador, productos excluidos y fechas de vigencia.
* **Pagos.** Registro de pagos manuales con ajuste del saldo y aviso al afiliado. El afiliado puede solicitar el pago por PayPal o pasar su saldo a WP Simple Wallet.
* **Código exclusivo.** Opcional: el código de afiliado no se combina con otros cupones ni descuentos.
* **Panel del afiliado** en la página «Mi cuenta» de WooCommerce, con saldo, actividad, pagos y cambio de código.

El panel de administración es PHP nativo e integrado en el escritorio de WordPress.

== Origen ==

Este plugin es un fork de Relay Affiliate (WPRelay Pro), publicado bajo GPL v3 y sin
mantenimiento desde 2025. Respecto al original:

* Se ha eliminado la validación de licencia contra un servidor remoto.
* Las actualizaciones llegan desde el repositorio de GitHub del proyecto.
* El panel de administración en Vue, distribuido solo como bundle compilado, se ha
  reescrito en PHP nativo, de modo que todo el plugin es modificable.
* Se han incorporado las funciones que faltaban: aprobar y rechazar comisiones (una a
  una o en lote), crear y editar comisiones a mano, registrar pagos manuales y borrar
  programas definitivamente.
* Tablas, opciones y metadatos usan prefijo propio, con un migrador incluido.

== Installation ==

1. Sube la carpeta `wp-affiliate` a `/wp-content/plugins/`.
2. Actívalo desde el menú Plugins.
3. Si vienes de Relay Affiliate / WPRelay Pro, ve a **WP Affiliate → Migrar datos** y
   ejecuta la migración. Haz antes una copia de seguridad y desactiva el plugin antiguo.
4. Revisa **WP Affiliate → Ajustes**, en particular la aprobación automática de comisiones.
5. Para abrir el registro, crea una página con `[wpaff_affiliate_go_registration_form]` y
   selecciónala en Ajustes. Hacen falta las claves de reCAPTCHA v3.

== Changelog ==

= 0.7.1 =
* Reglas: nuevo importe fijo por unidad vendida, además del importe por línea del pedido.
* El código de un afiliado se acepta también con un carrito en el que ningún producto tiene
  descuento, si el afiliado cobra comisión por ellos: no descuenta nada, pero la venta
  cuenta. Antes WooCommerce lo rechazaba y el afiliado perdía la comisión.
* El listado de programas indica las reglas que son solo para algunos afiliados.

= 0.7.0 =
* Programas: se pueden crear y editar por completo desde el escritorio. Comisión en
  porcentaje, fija, por reglas (según productos, categorías o afiliados) o sin comisión;
  descuento del comprador con sus productos y categorías; estado y fechas de vigencia.
* Al cambiar el descuento de un programa se actualizan los cupones de sus afiliados. Si no
  cambia, no se tocan. Las comisiones ya generadas no se recalculan.
* Al pasar un programa de reglas a otro tipo de comisión, sus reglas se desactivan para que
  no se sumen a la comisión nueva.
* Un afiliado se puede cambiar de programa desde su ficha, conservando su código.
* El listado de programas muestra la comisión y el descuento de cada uno.
* Las operaciones de base de datos del panel (altas, programas, comisiones y pagos) usan
  transacciones reales: si algo falla a medias, no queda nada guardado. En el plugin
  original las funciones estaban vacías.
* La fecha de alta de los afiliados nuevos se guarda en UTC: podía salir con una hora de
  más.

= 0.6.0 =
* Alta manual de afiliados: botón «Añadir afiliado» en WP Affiliate > Afiliados. Nombre,
  email y programa; el código es opcional (si se deja vacío se genera uno). El afiliado
  queda aprobado con su cupón. Puede crear también su cuenta en la tienda y enviarle el
  email de afiliado aprobado. Si ya tiene cuenta con ese email, queda vinculada.
* Solicitudes pendientes: se aprueban o rechazan desde la ficha del afiliado. En cada
  programa se puede activar o desactivar la aprobación automática de registros.
* Email de afiliado aprobado: incluye el código, el enlace, el texto del programa (qué
  ofrece el código) y el acceso al panel.
* Formulario de registro más corto: fuera dirección, ciudad, código postal y provincia;
  solo se pide el país. Las redes sociales pasan de siete campos a uno, con «Añadir».
* Formulario de registro en español, con los errores junto a cada campo en lugar de
  ventanas emergentes.
* El botón del formulario usa el color principal de Ajustes: con algunos temas salía en
  blanco sobre gris claro.
* La ficha del afiliado muestra su país y sus redes.
* Los nombres con apóstrofo (O'Neil) ya no se guardan con una barra.
* El CSS del formulario ya no afecta a otros campos de la misma página.

= 0.5.1 =
* Actualizaciones: el comprobador de actualizaciones arranca en todas las peticiones, no
  solo en el escritorio. WordPress ve las versiones nuevas desde su cron y las instala
  con las actualizaciones automáticas, sin que nadie tenga que entrar en el escritorio.
* Autor: Martin Andersen (https://martinandersen.es).

= 0.5.0 =
* Seguridad: el panel Recompensas identifica al afiliado por su usuario de WordPress
  (wp_customer_id), no por el email de la cuenta, que WooCommerce deja cambiar sin
  verificar. Sin usuario vinculado, el email solo vale si es con el que se creó la
  cuenta; al coincidir queda vinculado. Al actualizar, los usuarios existentes toman su
  email actual como inicial.
* Seguridad: cambiarse el email al de un afiliado ya no le cambia el email al afiliado.
* «Pasar a mi wallet»: bloqueo atómico de MySQL y saldo recalculado dentro del bloqueo y
  de la transacción. No se puede con un pago por PayPal solicitado (y el botón no se
  muestra), para no cobrar dos veces el mismo saldo.
* Sin comisión por las compras del propio afiliado: mismo usuario o mismo email (de
  facturación o de la cuenta), sin distinguir mayúsculas ni espacios, con enlace o cupón.
* La aprobación automática solo aprueba comisiones pendientes: ya no pisa las rechazadas.
* Seguridad: consultas SQL con placeholders en la API heredada y fuera las rutas del
  antiguo panel Vue (auth-api), que ya no usaba nada.
* Los ajustes del panel del cliente (nombre, dirección, código personalizado y cobro en
  el wallet) se respetan; antes se ignoraban. /recompensas/ redirige a la dirección
  configurada.
* Registro de afiliados: respeta «Registro abierto», comprueba el nonce y, en Pro, solo
  admite programas abiertos a registro.
* El rol «affiliate» queda solo con lectura (tenía edit_posts y upload_files).
* Un código retirado por un afiliado no lo puede reutilizar otro.
* Saneado de las peticiones: el filtro XSS va antes de sanitize_text_field.

= 0.4.2 =
* Seguridad: quitada la ruta AJAX pública «update_affiliate» heredada de WPRelay, que
  permitía a cualquiera, sin sesión, cambiar el email de cobro y los datos de un afiliado.
* Seguridad: la API del antiguo panel (aprobar comisiones, registrar pagos, ajustes…)
  exige ahora el permiso manage_woocommerce. Antes bastaba con tener sesión iniciada.
* Quitadas las rutas «store_front_update_affiliate» y «playground», sin uso.

= 0.4.1 =
* La comisión por reglas se calcula sobre el precio de cada producto antes del cupón
  (subtotal de línea), no sobre el precio ya descontado.
* «Base comisionable» corregida: productos antes de cupones, sin cuotas de pago (recargo
  de PayPal) y sin restar dos veces el IVA del envío.

= 0.4.0 =
* Cobro en el wallet: botón «Pasar a mi wallet» en Recompensas > Datos de cobro.
  Abona al momento el saldo (moneda base de la tienda) en WP Simple Wallet y lo
  registra como pago con método «Wallet». Pago y abono van en la misma transacción.
  Si el afiliado no tenía wallet, se activa sin saldo negativo. Ajuste para
  desactivarlo en Ajustes > Panel del cliente.
* «Solicitar pago» pasa a «Solicitar pago por PayPal» (también en el email a la tienda).
* El email de PayPal se muestra como etiqueta; para cambiarlo hay que pulsar
  «Cambiar email de PayPal».

= 0.3.0 =
* Botón «Solicitar pago» en Recompensas > Datos de cobro (y acceso desde el saldo):
  avisa a la tienda por email con el afiliado, su email de cobro y el saldo pendiente.
  Email nuevo «Solicitud de pago de afiliado» en WooCommerce > Ajustes > Emails
  (activar, destinatarios, asunto). Una solicitud abierta hasta el siguiente pago o 72 h.
* Nota para el afiliado en cada comisión, visible en su panel. Se rellena sola al
  anularse (pedido cancelado, reembolsado, pago fallido o anulada por la tienda), se
  puede editar a mano y se borra si la comisión vuelve a aprobarse. Las comisiones ya
  anuladas reciben la nota con el motivo. El antiguo «Motivo» pasa a «Nota interna».
* Ajustes: los estados de pedido que generan o anulan la comisión se eligen en un
  desplegable con etiquetas (el selector de WooCommerce).
* Quitado el ajuste de token de GitHub: las actualizaciones se leen del repositorio
  público.
* Migración: la tabla muestra «Vacía» cuando no hay datos y los números se alinean con
  sus encabezados en todas las tablas.
* Las columnas nuevas de la base de datos se crean en la primera petición tras actualizar.

= 0.2.0 =
* Nueva pestaña «Recompensas» en Mi cuenta, nativa de WooCommerce: hereda el estilo
  del tema, sin Font Awesome ni el CSS de Relay. Panel con saldo, código y enlace con
  botón de copiar, actividad, pagos y datos de cobro. Nombre y dirección configurables
  en Ajustes; el enlace antiguo /wp-affiliate/ redirige al nuevo. Plantillas
  sobrescribibles desde el tema en wp-affiliate/rewards/.
* Escritorio de administración renovado: cola «Para revisar» para aprobar o rechazar en
  un clic, pagos pendientes con registro directo, ventas de 30 días y pagado del año.
* Importes en la divisa real de cada comisión (el conmutador de divisas ya no cambia
  USD por €) y selector de divisa en escritorio, afiliados y pagos.
* Fechas guardadas en UTC y mostradas en la hora del sitio; el total del pedido ya no se
  sobrescribe con la base comisionable. Reparación automática de los datos existentes.
* Corregidos los filtros de los listados (comisiones, afiliados, pedidos, pagos) y la
  lista de programas, que salían vacíos.
* Actualizaciones desde github.com/martinandersen84/wp-affiliate.
* El afiliado puede elegir su propio código desde el panel (activable en Ajustes, un
  cambio cada 24 h, con confirmación). El enlace cambia con él y el código y el enlace
  anteriores dejan de funcionar.
* Código de afiliado exclusivo (activable en Ajustes): no se combina con otros cupones,
  con otro código de afiliado, con el descuento por productos registrados ni con las
  reglas de Discount Rules.
* Programas: se puede editar el nombre y el texto que ven sus afiliados en el panel.
* Los enlaces antiguos de Mi cuenta de WPRelay (/relay-affiliate-marketing/) redirigen a Recompensas.
* Código y enlace como etiquetas con botón de copiar con icono; icono de regalo en el
  menú de Mi cuenta cuando el tema usa iconos en el menú.
* Atribución: un pedido con el cupón del afiliado cuenta siempre, también si el cliente
  ya había comprado antes con él. Sin cupón, solo cuenta la primera compra que llega por
  enlace; se elimina la atribución automática de compras «recurrentes».

= 0.1.1 =
* El token de GitHub para las actualizaciones se puede configurar desde Ajustes, sin
  tocar wp-config.php. Nueva sección «Actualizaciones» con la versión instalada y un
  aviso si falta el token estando el repositorio privado.

= 0.1.0 =
* Primera versión de pruebas. Fork de Relay Affiliate 1.0.5.6 con panel de administración
  PHP nativo, gestión completa de comisiones y pagos, actualizaciones desde GitHub y
  migrador de datos. Sin desplegar todavía en producción.
