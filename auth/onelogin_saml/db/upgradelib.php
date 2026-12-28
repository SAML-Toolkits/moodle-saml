<?php

defined('MOODLE_INTERNAL') || die();

/**
 * Creates the key that signs the cookie of the login requests.
 */
function auth_onelogin_saml_create_request_key() {
    if (empty(get_config('auth_onelogin_saml', 'requestkey'))) {
        set_config('requestkey', bin2hex(random_bytes(32)), 'auth_onelogin_saml');
    }
}

/**
 * Adds the private key to the settings that the site admin presets do not export by default.
 */
function auth_onelogin_saml_add_sensible_setting() {
    $setting = 'sp_privatekey@@auth_onelogin_saml';
    $list = get_config('adminpresets', 'sensiblesettings');
    if ($list !== false && strpos($list, $setting) === false) {
        set_config('sensiblesettings', trim($list, ', ').', '.$setting, 'adminpresets');
    }
}

/**
 * The logs of Moodle do not keep the value of the private key setting.
 */
function auth_onelogin_saml_hide_private_key_in_logs() {
    global $DB;

    $plugins = array('auth_onelogin_saml', 'auth/onelogin_saml');
    $DB->execute("UPDATE {config_log}
                     SET value = CASE WHEN value IS NULL OR ".$DB->sql_compare_text('value')." = '' THEN value ELSE '********' END,
                         oldvalue = CASE WHEN oldvalue IS NULL OR ".$DB->sql_compare_text('oldvalue')." = '' THEN oldvalue ELSE '********' END
                   WHERE plugin IN (?, ?) AND name = ?", array_merge($plugins, array('sp_privatekey')));

    if (!$DB->get_manager()->table_exists('logstore_standard_log')) {
        return;
    }
    $select = 'eventname = :event AND '.$DB->sql_like('other', ':setting');
    $params = array('event' => '\core\event\config_log_created', 'setting' => '%sp_privatekey%');
    $rows = $DB->get_recordset_select('logstore_standard_log', $select, $params, '', 'id, other');
    foreach ($rows as $row) {
        // The log store writes this field as JSON or, in old rows, serialized.
        $serialized = $row->other === 'N;' || preg_match('~^.:~', $row->other);
        $other = $serialized ? @unserialize($row->other, array('allowed_classes' => array('stdClass'))) : json_decode($row->other, true);
        if (!is_array($other) || ($other['name'] ?? '') !== 'sp_privatekey' || !in_array($other['plugin'] ?? '', $plugins, true)) {
            continue;
        }
        $changed = false;
        foreach (array('value', 'oldvalue') as $key) {
            if (isset($other[$key]) && $other[$key] !== '' && $other[$key] !== '********') {
                $other[$key] = '********';
                $changed = true;
            }
        }
        if ($changed) {
            $DB->set_field('logstore_standard_log', 'other', $serialized ? serialize($other) : json_encode($other), array('id' => $row->id));
        }
    }
    $rows->close();
}
