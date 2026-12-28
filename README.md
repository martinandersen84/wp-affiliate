# WP Affiliate

Programa de afiliados para WooCommerce: seguimiento por enlace y cupón, comisiones, pagos y panel del afiliado en «Mi cuenta».

[**Descargar la última versión**](https://github.com/martinandersen84/wp-affiliate/releases/latest) · [Historial de cambios](readme.txt)

| Requisito | Versión |
| --- | --- |
| WordPress | 5.9 o superior |
| WooCommerce | 7.0 o superior |
| PHP | 7.3 o superior |

## Qué hace

### Afiliados

- **Registro público** con un formulario corto, o **alta manual** desde el escritorio, con opción de crear también la cuenta en la tienda.
- Cada programa decide si los registros se aprueban solos o quedan pendientes. Los pendientes se aprueban o rechazan en la ficha del afiliado.
- Al aprobarlo, el afiliado tiene su código (que es también su cupón) y su enlace, y los recibe por email si ese aviso está activado.

### Ventas y comisiones

- La venta se atribuye por el **cupón** del afiliado, siempre que se use, o por su **enlace** (cookie), solo en la primera compra del cliente con ese afiliado.
- Las comisiones se calculan al llegar el pedido a un estado válido, con o sin envío e impuestos. Pueden ser fijas, por porcentaje o por reglas.
- Aprobación manual, en lote o automática, con días de espera para cubrir las devoluciones. Si el pedido se cancela o se reembolsa, la comisión se anula.
- No hay comisión por las compras del propio afiliado.
- **Código exclusivo** (opcional): no se combina con otros cupones, ni con el descuento por productos registrados, ni con Discount Rules.

### Programas

- Cada programa reúne la **comisión del afiliado**, el **descuento del comprador** y el texto que ve el afiliado.
- Con reglas, la comisión puede depender de los productos, las categorías o los afiliados, y ser un porcentaje, un importe por unidad o un importe por línea del pedido. Si un producto cumple varias, se suman.
- Se pueden dejar productos sin descuento. El código se acepta igual si el afiliado cobra comisión por ellos.
- Al cambiar el descuento se actualizan los cupones de sus afiliados. Las comisiones ya generadas no se recalculan.
- Un afiliado se puede pasar a otro programa sin perder su código.

### Pagos

- Registro de pagos manuales, con ajuste del saldo y aviso al afiliado.
- El afiliado puede **solicitar el pago por PayPal** (avisa a la tienda por email; el pago se hace a mano) o **pasar su saldo al wallet** si está activo WP Simple Wallet.

### Panel del afiliado

En «Mi cuenta» de WooCommerce, con el nombre y la dirección que elijas (por defecto, «Recompensas»): saldo, código, enlace, actividad, pagos y datos de cobro. El afiliado puede cambiar su propio código, si lo permites.

## Instalación

1. Descarga `wp-affiliate-vX.Y.Z.zip` de la [última release](https://github.com/martinandersen84/wp-affiliate/releases/latest) y súbelo en **Plugins → Añadir plugin → Subir plugin**.
2. Actívalo y revisa **WP Affiliate → Ajustes**: estados que generan comisión, aprobación automática y programa por defecto.
3. Para abrir el registro, crea una página con este shortcode y selecciónala en Ajustes:

   ```
   [wpaff_affiliate_go_registration_form]
   ```

   El formulario necesita las claves de **reCAPTCHA v3** en Ajustes; sin ellas no se muestra.

Las versiones nuevas llegan como una actualización más de WordPress, desde las releases de este repositorio.

### Si vienes de Relay Affiliate / WPRelay Pro

Haz una copia de seguridad, desactiva el plugin antiguo y ejecuta **WP Affiliate → Migrar datos**. Copia tablas, opciones y metadatos sin borrar los originales. Cambia también los shortcodes antiguos (`rwpa_…`) por el de arriba.

## Limitaciones

- La comisión **por tramos** solo se conserva en los programas que ya la tenían: no se puede crear ni editar.
- El descuento y el gasto mínimo son números enteros.
- Un programa inactivo o fuera de sus fechas no genera comisiones, pero sus códigos siguen dando descuento.

## Personalización

Copia la plantilla en tu tema para sobrescribirla:

| Plantilla del plugin | Copia en el tema |
| --- | --- |
| `resources/templates/rewards/*.php` (panel) | `wp-affiliate/rewards/` |
| `resources/pages/registration.php` (registro) | `wp-affiliate/` |

Los avisos que se envían se eligen en **WP Affiliate → Ajustes**; el asunto de cada uno, en los emails de los ajustes de WooCommerce.

## Publicar una versión

1. Sube el número en `wp-affiliate.php` (cabecera y `WPAFF_VERSION`) y en `readme.txt` (`Stable tag` y cambios).
2. Fusiona en `main` y crea la etiqueta `vX.Y.Z`. Debe coincidir con la cabecera.
3. La Action genera el ZIP y la release. Las webs con actualizaciones automáticas la instalan solas.

`readme.txt` sigue el formato de WordPress, que no es Markdown: de ahí salen los cambios que muestra el actualizador.

## Origen y licencia

Fork de Relay Affiliate (WPRelay Pro), sin mantenimiento desde 2025. Se quitó la validación de licencia remota y se reescribió en PHP el panel de administración, que solo se distribuía compilado.

[GPL v3 o posterior](LICENSE) · [Martin Andersen](https://martinandersen.es)
