<?php
if (!defined('__MONETBIL__')) {
    require_once 'monetbil-php-master/monetbil.php';
}

// Set Monetbil service credentials
Monetbil::setServiceKey('hKMd3ojNz9UDWccrUoVjEUNfWzkGQ7et');
Monetbil::setServiceSecret('Yq5TVpMxH4jO6HtfrTDDidb27nTxM0we3WNFwsTCxrpzHaizD7f3fxMtfBpp9mma');

// Force production mode
define('MONETBIL_WIDGET_URL', 'https://www.monetbil.com/widget/');
Monetbil::setWidgetVersion('v2.1');

// Verify configuration
if (Monetbil::getServiceKey() === null) {
    die('Failed to load Monetbil configuration');
}
