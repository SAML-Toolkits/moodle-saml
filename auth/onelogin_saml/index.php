<?php
/* * * * * * * * * *  The OneLogin SAML authentication module for Moodle  * * * * * * * * *
 *
 * index.php - landing page for auth/onelogin_saml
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

// do the normal Moodle bootstraping so we have access to all config and the DB
require_once('../../config.php');
require_once($CFG->libdir.'/authlib.php');
require_once(__DIR__.'/functions.php');

define('AUTH_ONELOGIN_SAML_RETRIES', 100);

$PAGE->set_url('/auth/onelogin_saml/index.php');
$PAGE->set_context(context_system::instance());

$normalurl = auth_onelogin_saml_local_login_url();

// Normal form failed
$errorcode = optional_param('errorcode', 0, PARAM_INT);
if ($errorcode && $errorcode != 4) {
    if (empty($SESSION->loginerrormsg)) {
        $SESSION->loginerrormsg = get_string('invalidlogin');
    }
    redirect($normalurl);
}

if (!is_enabled_auth('onelogin_saml')) {
    auth_onelogin_saml_fail('errordisabled');
}

$pluginconfig = get_config('auth_onelogin_saml');

if (optional_param('logout', 0, PARAM_BOOL)) {
    $location = !empty($pluginconfig->saml_logout_redirect_url) ? $pluginconfig->saml_logout_redirect_url : $CFG->wwwroot.'/';

    if (isset($_GET['SAMLRequest']) || isset($_GET['SAMLResponse'])) {
        $idpurl = auth_onelogin_saml_process_slo();
        redirect($idpurl ? $idpurl : $location);
    }
    if (isloggedin() && !isguestuser()) {
        // The logout page of Moodle validates the sesskey, or asks for confirmation, and calls logoutpage_hook().
        redirect(new moodle_url('/login/logout.php'));
    }
    redirect($location);
}

if (isset($_GET['normal'])) {
    redirect($normalurl);
}

if (!isset($_POST['SAMLResponse'])) {
    // Stops a loop of redirections between Moodle and the IdP.
    $retry = isset($SESSION->saml_retry_count) ? $SESSION->saml_retry_count : 0;
    if ($retry >= AUTH_ONELOGIN_SAML_RETRIES) {
        unset($SESSION->saml_retry_count);
        throw new moodle_exception('retriesexceeded', 'auth_onelogin_saml', $normalurl);
    }
    $SESSION->saml_retry_count = $retry + 1;

    $wantsurl = auth_onelogin_saml_local_url(optional_param('wantsurl', '', PARAM_RAW));
    if ($wantsurl === '' && !empty($SESSION->wantsurl)) {
        $wantsurl = auth_onelogin_saml_local_url($SESSION->wantsurl);
    }
    auth_onelogin_saml_start_login($wantsurl !== '' ? $wantsurl : $CFG->wwwroot.'/');
}

$auth = auth_onelogin_saml_process_response();

$authplugin = get_auth_plugin('onelogin_saml');
$authplugin->set_saml_data($auth->getAttributes(), $auth->getNameId());
$samluser = $authplugin->get_userinfo();
if ($samluser === false) {
    auth_onelogin_saml_fail('auth_onelogin_saml_username_email_error');
}

$user = auth_onelogin_saml_authenticate_user_login(
    empty($pluginconfig->saml_account_matcher) ? 'username' : $pluginconfig->saml_account_matcher,
    $samluser,
    !empty($pluginconfig->saml_auto_create_users),
    !empty($pluginconfig->saml_auto_update_users),
    !empty($pluginconfig->saml_trigger_user_create_update_events)
);

// RelayState has the page that the user wanted.
$urltogo = auth_onelogin_saml_local_url(optional_param('RelayState', '', PARAM_RAW));
if (($urltogo === '' || strpos($urltogo, '/auth/onelogin_saml/') !== false) && !empty($SESSION->wantsurl)) {
    $urltogo = auth_onelogin_saml_local_url($SESSION->wantsurl);
}
if ($urltogo === '' || strpos($urltogo, '/auth/onelogin_saml/') !== false) {
    $urltogo = $CFG->wwwroot.'/';
}

complete_user_login(get_complete_user_data('id', $user->id));
\core\session\manager::apply_concurrent_login_limit($user->id, session_id());

// flag this as a SAML based login, with the data that the Single Log Out needs
$SESSION->isSAMLSessionControlled = true;
$SESSION->onelogin_saml_nameID = $auth->getNameId();
$SESSION->onelogin_saml_nameid_format = $auth->getNameIdFormat();
$SESSION->onelogin_saml_session_index = $auth->getSessionIndex();
unset($SESSION->wantsurl, $SESSION->saml_retry_count);

redirect($urltogo);
