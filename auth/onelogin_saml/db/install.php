<?php

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__.'/upgradelib.php');

function xmldb_auth_onelogin_saml_install() {
    auth_onelogin_saml_hide_private_key_in_logs(); // Of a previous installation.
    auth_onelogin_saml_add_sensible_setting();
    auth_onelogin_saml_create_request_key();
}
