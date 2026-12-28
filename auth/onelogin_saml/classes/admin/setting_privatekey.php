<?php

namespace auth_onelogin_saml\admin;

defined('MOODLE_INTERNAL') || die();

/**
 * Textarea for a private key: its value is never written to the configuration log.
 */
class setting_privatekey extends \admin_setting_configtextarea {

    protected function add_to_config_log($name, $oldvalue, $value) {
        $hide = function ($text) {
            return ($text === '' || $text === null) ? $text : '********';
        };
        parent::add_to_config_log($name, $hide($oldvalue), $hide($value));
    }
}
