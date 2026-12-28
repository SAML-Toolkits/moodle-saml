<?php

defined('MOODLE_INTERNAL') || die();

/**
 * @param int $oldversion the version we are upgrading from
 * @return bool result
 */
function xmldb_auth_onelogin_saml_upgrade($oldversion) {
    global $DB;

    if ($oldversion < 2017042501) {
        $pluginconfig = get_config('auth/onelogin_saml');
        if (isset($pluginconfig->saml_username_map) && !empty($pluginconfig->saml_username_map)) {
            set_config('field_map_username', $pluginconfig->saml_username_map, 'auth/onelogin_saml');
        }
        if (isset($pluginconfig->saml_email_map) && !empty($pluginconfig->saml_email_map)) {
            set_config('field_map_email', $pluginconfig->saml_email_map, 'auth/onelogin_saml');
        }
        if (isset($pluginconfig->saml_firstname_map) && !empty($pluginconfig->saml_firstname_map)) {
            set_config('field_map_firstname', $pluginconfig->saml_firstname_map, 'auth/onelogin_saml');
        }
        if (isset($pluginconfig->saml_surname_map) && !empty($pluginconfig->saml_surname_map)) {
            set_config('field_map_lastname', $pluginconfig->saml_surname_map, 'auth/onelogin_saml');
        }
        if (isset($pluginconfig->saml_role_map) && !empty($pluginconfig->saml_role_map)) {
            set_config('field_map_role', $pluginconfig->saml_role_map, 'auth/onelogin_saml');
        }
        if (isset($pluginconfig->saml_idnumber_map) && !empty($pluginconfig->saml_idnumber_map)) {
            set_config('field_map_idnumber', $pluginconfig->saml_idnumber_map, 'auth/onelogin_saml');
        }
        upgrade_plugin_savepoint(true, 2017042501, 'auth', 'onelogin_saml');
    }
    if ($oldversion < 2018020601) {
        // The settings were stored with the plugin name auth/onelogin_saml.
        foreach ((array) get_config('auth/onelogin_saml') as $name => $value) {
            if (get_config('auth_onelogin_saml', $name) === false) {
                set_config($name, $value, 'auth_onelogin_saml');
            }
            unset_config($name, 'auth/onelogin_saml');
        }
        upgrade_plugin_savepoint(true, 2018020601, 'auth', 'onelogin_saml');
    }
    if ($oldversion < 2026122704) {
        $dbman = $DB->get_manager();
        $table = new xmldb_table('auth_onelogin_saml_used');
        if (!$dbman->table_exists($table)) {
            $dbman->install_one_table_from_xmldb_file(__DIR__.'/install.xml', 'auth_onelogin_saml_used');
        }

        require_once(__DIR__.'/upgradelib.php');
        auth_onelogin_saml_hide_private_key_in_logs();
        auth_onelogin_saml_add_sensible_setting();
        auth_onelogin_saml_create_request_key();

        upgrade_plugin_savepoint(true, 2026122704, 'auth', 'onelogin_saml');
    }

    return true;
}
