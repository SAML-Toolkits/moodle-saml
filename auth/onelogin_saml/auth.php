<?php

/* * * * * * * * * *  The OneLogin SAML Authentication module for Moodle  * * * * * * * * *
 * 
 * auth.php - extends the Moodle core to embrace SAML
 * 
 * @originalauthor OneLogin, Inc
 * @author Harrison Horowitz, Sixto Martin
 * @version 3.0.0
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License
 * @package auth_onelogin_saml
 * @requires XMLSecLibs v4.0.2
 * @requires php-saml v4.6.0
 * @copyright 2011-2019 OneLogin.com
 * 
 * @description 
 * Connects to Moodle, builds the configuration, discovers SAML status, and handles the login process accordingly.
 * 
 * Security Assertion Markup Language (SAML) is a standard for logging users into applications based 
 * on their session in another context. This has significant advantages over logging in using a 
 * username/password: no need to type in credentials, no need to remember and renew password, no weak 
 * passwords etc.
 * 
 * Most companies already know the identity of users because they are logged into their Active Directory 
 * domain or intranet. It is natural to use this information to log users into other applications as well 
 * such as web-based application, and one of the more elegant ways of doing this by using SAML.
 * 
 * SAML is very powerful and flexible, but the specification can be quite a handful. Now OneLogin is 
 * releasing this SAML toolkit for your Moodle application to enable you to integrate SAML in seconds 
 * instead of months. We’ve filtered the signal from the noise and come up with a simple setup that will 
 * work for most applications out there.
 * 
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir.'/authlib.php');
require_once(__DIR__.'/_toolkit_loader.php');

use OneLogin\Saml2\Auth;
use OneLogin\Saml2\Settings;

/**
 * OneLogin SAML for Moodle - base definition
**/
class auth_plugin_onelogin_saml extends auth_plugin_base {

    /** @var array|null Attributes of the validated assertion, only during the request that processes it */
    private static $samlattributes = null;

    /** @var string|null NameID of the validated assertion */
    private static $samlnameid = null;

    /**
    * Constructor.
    */
    public function __construct() {
        $this->authtype = 'onelogin_saml';
        $config = get_config('auth_onelogin_saml');
        $legacyconfig = get_config('auth/onelogin_saml');
        $this->config = (object)array_merge((array)$legacyconfig, (array)$config);
    }

    /**
    * The users of this plugin have no password in Moodle: index.php processes the logins of the IdP.
    *
    * @param string $username The username
    * @param string $password The password
    * @return bool Authentication success or failure.
    */
    public function user_login($username, $password) {
        return false;
    }

    /**
    * Sets the data of the assertion that is being processed.
    *
    * @param array  $attributes
    * @param string $nameid
    */
    public function set_saml_data(array $attributes, $nameid) {
        self::$samlattributes = $attributes;
        self::$samlnameid = $nameid;
    }

    /**
    * Returns the user information for 'external' users. In this case the
    * attributes provided by Identity Provider
    *
    * @return array|bool Associative array of user data, false if there is no data to identify the user
    */
    public function get_userinfo($username = null) {
        if (self::$samlattributes === null) {
            return false;
        }

        $user = array();
        if (empty(self::$samlattributes)) {
            $user['username'] = self::$samlnameid;
            $user['email'] = $user['username'];
        } else {
            foreach ($this->get_attributes() as $key => $names) {
                // Several names can be set, separated by commas: the first one with a value is used.
                foreach (is_array($names) ? $names : explode(',', $names) as $name) {
                    $value = self::$samlattributes[trim($name)][0] ?? '';
                    if (!empty($value)) {
                        $user[$key] = $value;
                        break;
                    }
                }
            }
        }

        // Clean the fields as Moodle does. The username is used as it was received.
        foreach ($user as $key => $value) {
            if (strpos($key, 'profile_field_') === 0) {
                $user[$key] = clean_param($value, PARAM_TEXT);
            } else if ($key != 'username') {
                $user[$key] = core_user::clean_field($value, $key);
            }
        }

        if (isset($user['email']) && !validate_email($user['email'])) {
            unset($user['email']);
        }

        $matcher = empty($this->config->saml_account_matcher) ? 'username' : $this->config->saml_account_matcher;
        if (empty($user[$matcher])) {
            return false;
        }
        return $user;
    }

    /*
    * Returns array containg attribute mappings between Moodle and Identity Provider.
    */
    public function get_attributes() {

        $moodleattributes = array();
        // If we have custom fields then merge them with user fields.
        $customfields = $this->get_custom_user_profile_fields();
        if (!empty($customfields) && !empty($this->userfields)) {
            $userfields = array_merge($this->userfields, $customfields);
        } else {
            $userfields = $this->userfields;
        }

        foreach ($userfields as $field) {
            if (!empty($this->config->{"field_map_$field"})) {
                $moodleattributes[$field] = trim($this->config->{"field_map_$field"});
                if (preg_match('/,/', $moodleattributes[$field])) {
                    $moodleattributes[$field] = explode(',', $moodleattributes[$field]);
                }
            }
        }

        $moodleattributes['username'] = trim($this->config->field_map_username ?? '');
        return $moodleattributes;
    }

    /**
     * Get and map roles from the saml assertion
     */
    public function obtain_roles() {
        $name = trim($this->config->field_map_role ?? '');
        $samlroles = $name === '' ? array() : (self::$samlattributes[$name] ?? array());

        $roles = array();
        foreach (array('siteadmin', 'coursecreator', 'manager') as $role) {
            $mapping = array_filter(array_map('trim', explode(',', $this->config->{'saml_role_'.$role.'_map'} ?? '')), 'strlen');
            foreach ($samlroles as $samlrole) {
                if (in_array(trim($samlrole), $mapping, true)) {
                    $roles[] = $role;
                    break;
                }
            }
        }
        return $roles;
    }

    /**
    * Gives the user the roles sent by the IdP and, if the setting is on, takes away the ones that it does not send.
    * Only the roles that have a mapping are removed.
    *
    * @param $user object user object (without system magic quotes)
    */
    public function sync_roles($user) {
        global $CFG, $DB;

        $newroles = $this->obtain_roles();
        $removable = array();
        if (!empty($this->config->saml_remove_roles) && trim($this->config->field_map_role ?? '') !== '') {
            foreach (array('siteadmin', 'coursecreator', 'manager') as $role) {
                if (trim($this->config->{'saml_role_'.$role.'_map'} ?? '', ' ,') !== '' && !in_array($role, $newroles)) {
                    $removable[] = $role;
                }
            }
        }

        // Process siteadmin (special, they are stored at mdl_config). The list may have changed during this request,
        // and two logins at the same time must not overwrite the change of each other.
        $lock = \core\lock\lock_config::get_lock_factory('auth_onelogin_saml')->get_lock('siteadmins', 10);
        try {
            $siteadmins = $oldadmins = array_filter(explode(',', $DB->get_field('config', 'value', array('name' => 'siteadmins'))));
            if (in_array('siteadmin', $newroles) && !in_array($user->id, $siteadmins)) {
                $siteadmins[] = $user->id;
            } else if (in_array('siteadmin', $removable)) {
                // The last administrator that can log in is never removed: nobody could manage the site.
                $others = array_diff($siteadmins, array($user->id));
                if ($others && $DB->record_exists_select('user', "deleted = 0 AND suspended = 0 AND confirmed = 1 AND auth <> 'nologin' AND id IN (".implode(',', array_map('intval', $others)).')')) {
                    $siteadmins = $others;
                }
            }
            if (count($siteadmins) != count($oldadmins)) {
                set_config('siteadmins', implode(',', $siteadmins));
                add_to_config_log('siteadmins', implode(',', $oldadmins), implode(',', $siteadmins), 'core');
            }
        } finally {
            if ($lock) {
                $lock->release();
            }
        }

        // Process coursecreator and manager
        $contextid = context_system::instance()->id;
        foreach (array('coursecreator', 'manager') as $shortname) {
            // The administrator may have deleted or renamed the role.
            if (!$roleid = $DB->get_field('role', 'id', array('shortname' => $shortname))) {
                continue;
            }
            if (in_array($shortname, $newroles)) {
                role_assign($roleid, $user->id, $contextid);
            } else if (in_array($shortname, $removable)) {
                role_unassign($roleid, $user->id, $contextid);
            }
        }
    }

    /**
    * Returns true if this authentication plugin is 'internal'.
    *
    * @return bool
    */
    public function is_internal() {
        return false;
    }


    public function prevent_local_passwords() {
        return true;
    }

    /**
    * Returns true if this authentication plugin can change the user's
    * password.
    *
    * @return bool
    */
    public function can_change_password() {
        return false;
    }

    public function loginpage_hook() {
        global $CFG, $SESSION;
        // Prevent username from being shown on login page after logout
        $CFG->nolastloggedin = true;

        if (!empty($SESSION->loginerrormsg) || !optional_param('loginredirect', 1, PARAM_BOOL)) {
            // The form shows the error of the previous attempt.
            return;
        }

        if (!isset($_GET['normal']) && (empty($_POST['username']) && empty($_POST['password']))) {
            $init_sso_url = $CFG->wwwroot.'/auth/onelogin_saml/index.php';
            redirect($init_sso_url);
        }
    }

    /**
    * Called by the logout page of Moodle, after the validation of the sesskey and before it closes the session.
    */
    public function logoutpage_hook() {
        global $SESSION, $redirect;

        set_moodle_cookie('nobody');

        if (!empty($this->config->saml_logout_redirect_url)) {
            $redirect = $this->config->saml_logout_redirect_url;
        }

        if (!empty($SESSION->isSAMLSessionControlled) && !empty($this->config->saml_slo) && !empty($this->config->idp_slo_target_url)) {
            require_once(__DIR__.'/functions.php');
            try {
                $auth = new Auth(auth_onelogin_saml_get_settings());
                $redirect = $auth->logout(
                    $redirect,
                    array(),
                    $SESSION->onelogin_saml_nameID ?? null,
                    $SESSION->onelogin_saml_session_index ?? null,
                    true,
                    $SESSION->onelogin_saml_nameid_format ?? null
                );
            } catch (\Throwable $e) {
                // The session of Moodle is closed anyway.
                debugging('auth_onelogin_saml: '.$e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }

    /**
    * Test if settings are ok, print info to output.
    */
    public function test_settings() {
        global $CFG, $OUTPUT;

        require_once(__DIR__.'/functions.php');

        $pluginconfig = get_config('auth_onelogin_saml');

        $settings = auth_onelogin_saml_get_settings();

        echo $OUTPUT->notification('Debug mode '. (!empty($pluginconfig->saml_debug_mode)?'<strong>on</strong>. '."In production turn it off":'<strong>off</strong>'), 'userinfobox notifysuccess');
        if ($settings['strict']) {
            echo $OUTPUT->notification('Strict mode <strong>on</strong>', 'userinfobox notifysuccess');
        } else {
            echo $OUTPUT->notification('Strict mode <strong>off</strong>. '.get_string('strictwarning', 'auth_onelogin_saml'), 'userinfobox notifyproblem');
        }

        $spPrivatekey = $pluginconfig->sp_privatekey ?? '';
        $spCert = $pluginconfig->sp_x509cert ?? '';

        try {
            $samlSettings = new Settings($settings);
            echo $OUTPUT->notification('SAML settings are <strong>ok</strong>', 'userinfobox notifysuccess');
        } catch (\Exception $e) {
            echo $OUTPUT->notification('Found errors while validating SAML settings info.<br>'.htmlentities($e->getMessage()), 'userinfobox notifyproblem');
        }

        if ($pluginconfig->saml_slo) {
            echo $OUTPUT->notification("Single Log Out is enabled. If the SLO process fail, close your browser to be sure that session of the apps are closed.", 'userinfobox notifysuccess');
        } else {
            echo $OUTPUT->notification("Single Log Out is disabled. If you log out from Moodle your session at the IdP keeps alive.", 'userinfobox notifysuccess');
        }

        $fileSystemKeyExists = file_exists($CFG->dirroot.'/auth/onelogin_saml/certs/sp.key');
        $fileSystemCertExists = file_exists($CFG->dirroot.'/auth/onelogin_saml/certs/sp.crt');
        if ($fileSystemKeyExists) {
            $privatekey_url = $CFG->wwwroot . '/auth/onelogin_saml/certs/sp.key';
            echo $OUTPUT->notification("There is a private key stored at the filesystem. Protect the 'certs' path. Nobody should be allowed to access:".'<br>'.$privatekey_url.'<br>', 'userinfobox');
        }

        if ($spPrivatekey && !empty($spPrivatekey)) {
            echo $OUTPUT->notification("There is a private key stored at the database. (An attacker could own your database and get it. Take care)", 'userinfobox');
        }

        if (($spPrivatekey && !empty($spPrivatekey) && $fileSystemKeyExists) ||
            ($spCert && !empty($spCert) && $fileSystemCertExists)) {
            echo $OUTPUT->notification("Private key/certs stored on database have priority over the private key/cert stored at filesystem", 'userinfobox');
        }

        if ($pluginconfig->saml_auto_create_users) {
            echo $OUTPUT->notification("User will be created if not exists, based on the data sent by the IdP.", 'userinfobox notifysuccess');
        } else {
            echo $OUTPUT->notification("If the user not exists, access is prevented.", 'userinfobox notifysuccess');
        }

        if ($pluginconfig->saml_auto_update_users) {
            echo $OUTPUT->notification("User account will be updated with the data sent by the IdP.", 'userinfobox notifysuccess');
        }

        if ($pluginconfig->saml_auto_create_users || $pluginconfig->saml_auto_update_users) {
            echo $OUTPUT->notification("Is important to set the attribute and the role mapping when auto-provisioning or account update are active.", 'userinfobox');
        }

        $attr_mappings = array (
            'field_map_username' => get_string("auth_onelogin_saml_username_map", "auth_onelogin_saml"),
            'field_map_email' => get_string("auth_onelogin_saml_email_map", "auth_onelogin_saml"),
            'field_map_firstname' => get_string("auth_onelogin_saml_firstname_map", "auth_onelogin_saml"),
            'field_map_lastname' => get_string("auth_onelogin_saml_surname_map", "auth_onelogin_saml"),
            'field_map_idnumber' => get_string("auth_onelogin_saml_idnumber_map", "auth_onelogin_saml"),
            'field_map_role' => get_string("auth_onelogin_saml_role_map", "auth_onelogin_saml"),
        );

        $saml_account_matcher = $pluginconfig->saml_account_matcher;
        if (empty($saml_account_matcher)) {
            $saml_account_matcher = 'username';
        }

        $lacked_attr_mappings = array();
        foreach ($attr_mappings as $field => $name) {
            $value = $pluginconfig->{"$field"};
            if (empty($value)) {
                if ($saml_account_matcher == 'username' && $field == 'field_map_username') {
                    echo $OUTPUT->notification("Username mapping is required in order to enable the SAML Single Sign On", 'userinfobox notifyproblem');
                }
                if ($saml_account_matcher == 'email' && $field == 'field_map_email') {
                    echo $OUTPUT->notification("Email Address mapping is required in order to enable the SAML Single Sign On", 'userinfobox notifyproblem');
                }
                $lacked_attr_mappings[] = $name;
            }
        }

        if (!empty($lacked_attr_mappings)) {
            echo $OUTPUT->notification("Notice that there are attributes without mapping:<br>".implode('<br>', $lacked_attr_mappings), 'userinfobox');
        }

        $role_mappings = array (
            'saml_role_siteadmin_map' => get_string("auth_onelogin_saml_rolemapping_head", "auth_onelogin_saml"),
            'saml_role_coursecreator_map' => get_string("auth_onelogin_saml_role_coursecreator_map", "auth_onelogin_saml"),
            'saml_role_manager_map' => get_string("auth_onelogin_saml_role_manager_map", "auth_onelogin_saml"),
        );

        $lacked_role_mappings = array();
        foreach ($role_mappings as $field => $name) {
            $value = $pluginconfig->{"$field"};
            if (empty($value)) {
                $lacked_role_mappings[] = $name;
            }
        }

        if (!empty($lacked_role_mappings)) {
            echo $OUTPUT->notification("Notice that there are roles without mapping:<br>".implode('<br>', $lacked_role_mappings), 'userinfobox');
        }
    }
}
