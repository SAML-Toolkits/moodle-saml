<?php

/**
 * Class loader of the libraries bundled with the plugin (see thirdpartylibs.xml).
 *
 * Only the classes of these four namespaces are handled, and only when nothing else loaded them before.
 */

defined('MOODLE_INTERNAL') || die();

spl_autoload_register(function ($class) {
    static $prefixes = array(
        'OneLogin\\Saml2\\' => '/lib/Saml2/',
        'RobRichards\\XMLSecLibs\\' => '/xmlseclibs/src/',
        'phpseclib3\\' => '/phpseclib/src/',
        'ParagonIE\\ConstantTime\\' => '/constant_time_encoding/src/',
    );

    foreach ($prefixes as $prefix => $dir) {
        if (strncmp($class, $prefix, strlen($prefix)) === 0) {
            $file = __DIR__.$dir.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
            if (is_file($file)) {
                require_once($file);
            }
            return;
        }
    }
});
