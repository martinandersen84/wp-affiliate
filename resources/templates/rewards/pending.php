<?php
/**
 * Afiliado registrado pero aún sin aprobar.
 *
 * @var object $affiliate
 * @var string $label
 */

defined('ABSPATH') or exit;
?>
<div class="woocommerce-info woocommerce-message woocommerce-message--info">
    <?php echo esc_html(sprintf(__('Tu solicitud para %s está en revisión. Te avisaremos por email cuando esté aprobada.', 'wp-affiliate'), $label)); ?>
</div>
