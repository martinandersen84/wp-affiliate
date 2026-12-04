<?php

namespace WPAffiliate\Core\Controllers\Api;

defined("ABSPATH") or exit;

class PageController
{
    /*
     *
     * instead of return just use echo when returning page in word-press plugin
     */

    public static function localData() {}

    public static function addAffiliateRole()
    {
        // Solo lectura, como un cliente: con edit_posts y upload_files un
        // afiliado entraba en wp-admin, creaba entradas y subia archivos. El
        // rol ya creado se corrige en la actualizacion a 0.5.0 (Setup).
        $capabilities = array(
            'read' => true,
        );

        // Add role
        add_role(
            'affiliate',  // Role slug
            'Affiliate',  // Role display name
            $capabilities  // Capabilities
        );
    }
}
