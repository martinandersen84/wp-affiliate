=== WP Affiliate ===
Contributors: ideaalab
Tags: woocommerce, affiliate, comisiones, cupones, marketing
Requires at least: 5.9
Tested up to: 6.9
Requires PHP: 7.3
Stable tag: 0.1.1
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Marketing de afiliados para WooCommerce: seguimiento por enlace y cupón, comisiones, pagos y programas.

== Description ==

WP Affiliate gestiona un programa de afiliados sobre WooCommerce:

* **Seguimiento por enlace y por cupón.** Cada afiliado tiene su código de referido y sus cupones; las ventas se atribuyen por cookie o por el cupón aplicado en el pedido.
* **Comisiones.** Se calculan automáticamente al pasar el pedido a un estado válido, con base configurable (con o sin envío e impuestos). Aprobación manual o automática, con días de espera para cubrir el plazo de devolución.
* **Pagos.** Registro de pagos manuales con ajuste del saldo y aviso al afiliado.
* **Programas.** Varios programas con distintas reglas de comisión: importe fijo, porcentaje, por tramos o por reglas.
* **Panel del afiliado** en la página «Mi cuenta» de WooCommerce.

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

== Changelog ==

= 0.1.1 =
* El token de GitHub para las actualizaciones se puede configurar desde Ajustes, sin
  tocar wp-config.php. Nueva sección «Actualizaciones» con la versión instalada y un
  aviso si falta el token estando el repositorio privado.

= 0.1.0 =
* Primera versión de pruebas. Fork de Relay Affiliate 1.0.5.6 con panel de administración
  PHP nativo, gestión completa de comisiones y pagos, actualizaciones desde GitHub y
  migrador de datos. Sin desplegar todavía en producción.
