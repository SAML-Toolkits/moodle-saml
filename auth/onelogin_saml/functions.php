<?php
/* * * * * * * * * *  The OneLogin SAML authentication module for Moodle  * * * * * * * * *
 *
 * functions.php - contains the SAML wrapper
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

require_once(__DIR__.'/_toolkit_loader.php');

use OneLogin\Saml2\Auth;
use OneLogin\Saml2\LogoutRequest;
use OneLogin\Saml2\Response;
use OneLogin\Saml2\Utils;
use RobRichards\XMLSecLibs\XMLSecurityKey;

/** Cookie with the IDs of the AuthnRequests that this browser started */
define('AUTH_ONELOGIN_SAML_REQUEST_COOKIE', 'auth_onelogin_saml_requests');

/** Logins that a browser can have in progress at the same time (several tabs) */
define('AUTH_ONELOGIN_SAML_MAX_REQUESTS', 5);

/**
 * Returns the content of a certificate file of the SP: the one in the Moodle data directory or, if there is
 * none, the one in the 'certs' folder of the plugin.
 *
 * @param string $name sp.key or sp.crt
 * @return string
 */
function auth_onelogin_saml_read_cert_file($name) {
    global $CFG;

    foreach (array($CFG->dataroot.'/auth_onelogin_saml/', __DIR__.'/certs/') as $dir) {
        if (is_readable($dir.$name)) {
            return trim(file_get_contents($dir.$name));
        }
    }
    return '';
}

/**
 * This function returns the SAML settings
 *
 * @return array
 */
function auth_onelogin_saml_get_settings() {
    global $CFG;

    $pluginconfig = get_config('auth_onelogin_saml');

    // The endpoints are built from wwwroot, also behind a reverse proxy.
    Utils::setBaseURL($CFG->wwwroot.'/auth/onelogin_saml/');

    $settings = array (
        'strict' => !isset($pluginconfig->saml_strict_mode) || !empty($pluginconfig->saml_strict_mode),
        // The plugin shows the errors itself.
        'debug' => false,
        'idp' => array (
            'entityId' => isset($pluginconfig->idp_sso_issuer_url) ? $pluginconfig->idp_sso_issuer_url : '',
            'singleSignOnService' => array (
                'url' => isset($pluginconfig->idp_sso_target_url) ? $pluginconfig->idp_sso_target_url : '',
            ),
            'singleLogoutService' => array (
                'url' => isset($pluginconfig->idp_slo_target_url) ? $pluginconfig->idp_slo_target_url : '',
            ),
            'x509cert' => isset($pluginconfig->x509certificate) ? $pluginconfig->x509certificate : '',
        ),
        'sp' => array (
            'entityId' => (!empty($pluginconfig->sp_entity_id)? $pluginconfig->sp_entity_id : 'moodle-php-saml'),
            'assertionConsumerService' => array (
                'url' => $CFG->wwwroot.'/auth/onelogin_saml/index.php',
            ),
            'singleLogoutService' => array (
                'url' => $CFG->wwwroot.'/auth/onelogin_saml/index.php?logout=1',
            ),
            'NameIDFormat' => (!empty($pluginconfig->saml_nameid_format))? $pluginconfig->saml_nameid_format: 'urn:oasis:names:tc:SAML:1.1:nameid-format:emailAddress',
            'x509cert' => (!empty($pluginconfig->sp_x509cert))? $pluginconfig->sp_x509cert: auth_onelogin_saml_read_cert_file('sp.crt'),
            'privateKey' => (!empty($pluginconfig->sp_privatekey))? $pluginconfig->sp_privatekey: auth_onelogin_saml_read_cert_file('sp.key'),
        ),
        'security' => array (
            'signMetadata' => false,
            'nameIdEncrypted' => !empty($pluginconfig->saml_nameid_encrypted),
            'authnRequestsSigned' => !empty($pluginconfig->saml_authn_request_signed),
            'logoutRequestSigned' => !empty($pluginconfig->saml_logout_request_signed),
            'logoutResponseSigned' => !empty($pluginconfig->saml_logout_response_signed),
            'wantMessagesSigned' => !empty($pluginconfig->saml_want_message_signed),
            'wantAssertionsSigned' => !empty($pluginconfig->saml_want_assertion_signed),
            'wantAssertionsEncrypted' => !empty($pluginconfig->saml_want_assertion_encrypted),
            'allowRSA15KeyTransport' => !empty($pluginconfig->saml_allow_rsa15),
            // Accepted when the setting was never saved, as the toolkit does.
            'allowCBCEncryption' => !isset($pluginconfig->saml_allow_cbc) || !empty($pluginconfig->saml_allow_cbc),
            'encryption_algorithm' => auth_onelogin_saml_encryption_algorithm($pluginconfig->saml_encryption_algorithm ?? ''),
            'relaxDestinationValidation' => true,
            'requireDestination' => !empty($pluginconfig->saml_require_destination),
            'allowRepeatAttributeName' => !empty($pluginconfig->saml_allow_repeat_attribute_name),
        )
    );

    return $settings;
}

/**
 * Algorithms that this site can use to encrypt the NameID that it sends to the IdP.
 *
 * @return string[] Names by URI. The first one is the default
 */
function auth_onelogin_saml_encryption_algorithms() {
    return array(
        XMLSecurityKey::AES128_CBC => 'AES-128-CBC',
        XMLSecurityKey::AES192_CBC => 'AES-192-CBC',
        XMLSecurityKey::AES256_CBC => 'AES-256-CBC',
        XMLSecurityKey::AES128_GCM => 'AES-128-GCM',
        XMLSecurityKey::AES192_GCM => 'AES-192-GCM',
        XMLSecurityKey::AES256_GCM => 'AES-256-GCM',
    );
}

/**
 * @param string $algorithm Value of the setting
 * @return string URI of the algorithm, the default one if the value is not known
 */
function auth_onelogin_saml_encryption_algorithm($algorithm) {
    $algorithms = auth_onelogin_saml_encryption_algorithms();
    return isset($algorithms[$algorithm]) ? $algorithm : key($algorithms);
}

/**
 * @return string URL of the login form of Moodle, also when the alternate login URL is this plugin
 */
function auth_onelogin_saml_local_login_url() {
    global $CFG;

    return $CFG->wwwroot.'/login/index.php?normal=1&loginredirect=0';
}

/**
 * Local URL to send the user to, or an empty string. A value that is not a URL of this site (an opaque RelayState of
 * the IdP, for example) is dropped.
 *
 * @param string $url
 * @return string
 */
function auth_onelogin_saml_local_url($url) {
    global $CFG;

    $url = is_string($url) ? clean_param($url, PARAM_LOCALURL) : '';
    if ($url !== '' && $url[0] !== '/' && $url !== $CFG->wwwroot && stripos($url, $CFG->wwwroot.'/') !== 0) {
        return '';
    }
    return $url;
}

/**
 * Stops with an error page. The technical cause is only shown when the debug mode of the plugin is active. The
 * message is plain text.
 *
 * @param string $code   String of the plugin with the message for the user
 * @param string $reason Technical cause
 * @param string $a      Data for the message
 */
function auth_onelogin_saml_fail($code, $reason = '', $a = '') {
    $detail = '';
    if ($reason !== '' && get_config('auth_onelogin_saml', 'saml_debug_mode')) {
        $detail = ' ['.html_entity_decode(trim($reason), ENT_QUOTES).']'; // The toolkit encodes some of them.
    }
    throw new moodle_exception(
        $code,
        'auth_onelogin_saml',
        auth_onelogin_saml_local_login_url(),
        (object) array('data' => $a, 'detail' => $detail)
    );
}

/**
 * Remembers in the browser the IDs of its AuthnRequests.
 *
 * It is a cookie of its own because the IdP answers with a cross-site POST, and the browsers do not send the
 * session cookie of Moodle (SameSite=Lax) with it.
 *
 * @param string[] $ids
 */
function auth_onelogin_saml_set_pending_requests(array $ids) {
    $options = array(
        'expires' => empty($ids) ? time() - DAYSECS : 0,
        'path' => '/', // Required by the __Host- prefix.
        'httponly' => true,
    );
    if (is_https()) {
        $options['secure'] = true;
        $options['samesite'] = 'None';
    }
    $values = array_map(function ($id) {
        return $id.':'.auth_onelogin_saml_sign_request_id($id);
    }, $ids);
    setcookie(auth_onelogin_saml_request_cookie_name(), implode('.', $values), $options);
}

/**
 * @return string
 */
function auth_onelogin_saml_request_cookie_name() {
    return (is_https() ? '__Host-' : '').AUTH_ONELOGIN_SAML_REQUEST_COOKIE;
}

/**
 * @param string $id ID of an AuthnRequest
 * @return string
 */
function auth_onelogin_saml_sign_request_id($id) {
    global $DB;

    $key = get_config('auth_onelogin_saml', 'requestkey');
    if (empty($key)) {
        // It is created when the plugin is installed or upgraded. Several requests can get here at the same time.
        try {
            $DB->insert_record('config_plugins', (object) array('plugin' => 'auth_onelogin_saml', 'name' => 'requestkey', 'value' => bin2hex(random_bytes(32))));
        } catch (dml_write_exception $e) {
            debugging('auth_onelogin_saml: the key was created by another request', DEBUG_DEVELOPER);
        }
        cache_helper::invalidate_by_definition('core', 'config', array(), 'auth_onelogin_saml');
        $key = $DB->get_field('config_plugins', 'value', array('plugin' => 'auth_onelogin_saml', 'name' => 'requestkey'), MUST_EXIST);
    }
    return hash_hmac('sha256', $id, $key);
}

/**
 * @return string[] IDs of the AuthnRequests that this browser started
 */
function auth_onelogin_saml_get_pending_requests() {
    $value = $_COOKIE[auth_onelogin_saml_request_cookie_name()] ?? '';
    if (!is_string($value) || !preg_match('/^[A-Za-z0-9_:.-]+$/', $value)) {
        return array();
    }
    $ids = array();
    foreach (array_slice(explode('.', $value), -AUTH_ONELOGIN_SAML_MAX_REQUESTS) as $item) {
        $parts = explode(':', $item);
        if (count($parts) == 2 && hash_equals(auth_onelogin_saml_sign_request_id($parts[0]), $parts[1])) {
            $ids[] = $parts[0];
        }
    }
    return $ids;
}

/**
 * Lowercase version of a username or an email.
 *
 * @param string $value
 * @return string|null null when a letter that is not ASCII becomes an ASCII one
 */
function auth_onelogin_saml_lowercase($value) {
    $lower = core_text::strtolower(trim($value));
    $nonascii = '/[^\x00-\x7F]/';
    return (preg_match($nonascii, trim($value)) && !preg_match($nonascii, $lower)) ? null : $lower;
}

/**
 * Sends the user to the IdP.
 *
 * @param string $wantsurl Local URL to open after the login. It travels as RelayState
 */
function auth_onelogin_saml_start_login($wantsurl) {
    try {
        $auth = new Auth(auth_onelogin_saml_get_settings());
        $url = $auth->login($wantsurl, array(), false, false, true);
    } catch (Throwable $e) {
        auth_onelogin_saml_fail('errorsettings', $e->getMessage());
    }

    $pending = auth_onelogin_saml_get_pending_requests();
    $pending[] = $auth->getLastRequestID();
    auth_onelogin_saml_set_pending_requests(array_slice($pending, -AUTH_ONELOGIN_SAML_MAX_REQUESTS));

    redirect($url);
}

/**
 * Validates the SAMLResponse of the request.
 *
 * @return Auth
 */
function auth_onelogin_saml_process_response() {
    $samlresponse = $_POST['SAMLResponse'] ?? null;
    if (!is_string($samlresponse) || $samlresponse === '') {
        auth_onelogin_saml_fail('errorinvalidresponse', 'No SAMLResponse found');
    }

    try {
        $auth = new Auth(auth_onelogin_saml_get_settings());

        $response = new Response($auth->getSettings(), $samlresponse);
        $inresponseto = $response->document->documentElement->getAttribute('InResponseTo');

        $auth->processResponse($inresponseto !== '' ? $inresponseto : null);
        $errors = $auth->getErrors();
        $reason = implode(', ', $errors).' '.$auth->getLastErrorReason();
    } catch (Throwable $e) {
        $errors = array('exception');
        $reason = $e->getMessage();
    }
    if (!empty($errors) || !$auth->isAuthenticated()) {
        auth_onelogin_saml_fail('errorinvalidresponse', $reason);
    }

    // Match the response with the requests of this browser.
    $requests = $inresponseto !== '' ? array($inresponseto) : array();
    $document = Utils::loadXML(new DOMDocument(), $auth->getLastResponseXML()); // With the assertion decrypted.
    $assertionrequests = array();
    // InResponseTo of the assertion.
    $query = '/samlp:Response/saml:Assertion/saml:Subject/saml:SubjectConfirmation/saml:SubjectConfirmationData/@InResponseTo';
    foreach (Utils::query($document, $query) as $attribute) {
        $assertionrequests[] = $attribute->value;
    }
    $requests = array_unique(array_merge($requests, $assertionrequests));
    $pending = auth_onelogin_saml_get_pending_requests();
    if (empty($assertionrequests)) {
        // Login started at the IdP.
        $allowed = get_config('auth_onelogin_saml', 'saml_allow_idp_initiated');
        if ($allowed !== false && !$allowed) { // false: the setting was never saved.
            auth_onelogin_saml_fail('erroridpinitiated');
        }
    }
    if (!empty($requests) && is_https() && (count($requests) > 1 || !in_array(reset($requests), $pending, true))) {
        // Without HTTPS the browsers do not send the cookie in the POST of the IdP, so it can not be checked.
        auth_onelogin_saml_fail('errorunknownrequest', 'InResponseTo: '.implode(', ', $requests));
    }
    auth_onelogin_saml_set_pending_requests(array_values(array_diff($pending, $requests)));

    if ($auth->getSettings()->isStrict() && !$auth->getLastAssertionNotOnOrAfter()) {
        auth_onelogin_saml_fail('errorinvalidresponse', 'The assertion has no NotOnOrAfter');
    }
    if (!auth_onelogin_saml_use_assertion($auth)) {
        auth_onelogin_saml_fail('erroralreadyused', 'Assertion ID: '.$auth->getLastAssertionId());
    }

    return $auth;
}

/**
 * Marks an assertion as used.
 *
 * @param Auth $auth
 * @return bool false if it was used before
 */
function auth_onelogin_saml_use_assertion(Auth $auth) {
    global $DB;

    $DB->delete_records_select('auth_onelogin_saml_used', 'timeexpires < ?', array(time()));

    $record = new stdClass();
    $record->assertionhash = hash('sha256', get_config('auth_onelogin_saml', 'idp_sso_issuer_url').'|'.$auth->getLastAssertionId());
    $record->timeexpires = max((int) $auth->getLastAssertionNotOnOrAfter(), time()) + ($auth->getSettings()->isStrict() ? DAYSECS : YEARSECS);

    if ($DB->record_exists('auth_onelogin_saml_used', array('assertionhash' => $record->assertionhash))) {
        return false;
    }
    try {
        $DB->insert_record('auth_onelogin_saml_used', $record);
    } catch (dml_write_exception $e) {
        // Two requests with the same assertion at the same time: the index is unique.
        return false;
    }
    return true;
}

/**
 * Finds the account of the user that the IdP identified, or creates it, and applies the settings of the plugin.
 *
 * It does what authenticate_user_login() of Moodle does for the rest of the logins. That function is not used
 * because the account can have another authentication method.
 *
 * @param string  $saml_account_matcher Field used to find the user account: username or email
 * @param array   $user_saml            User's info
 * @param boolean $saml_create          Auto-provision user
 * @param boolean $saml_update          Auto-update user
 * @param boolean $trigger_events       Trigger the user_updated event (Moodle always triggers user_created)
 * @return stdClass user
 */
function auth_onelogin_saml_authenticate_user_login($saml_account_matcher, $user_saml, $saml_create = false, $saml_update = false, $trigger_events = false) {
    global $CFG, $DB;

    $authplugin = get_auth_plugin('onelogin_saml');
    $identifier = trim($user_saml[$saml_account_matcher]);

    $user = get_complete_user_data($saml_account_matcher, $identifier);

    // Some databases compare the usernames without accents.
    $normalized = auth_onelogin_saml_lowercase($identifier);
    if ($normalized === null || ($user && core_text::strtolower($user->{$saml_account_matcher}) !== $normalized)) {
        $user = false;
        $saml_create = false;
    }

    if ($user) {
        $auth = empty($user->auth) ? 'manual' : $user->auth;  // use manual if auth not set
        if (!empty($user->suspended) || $auth == 'nologin' || !is_enabled_auth($auth) || empty($user->confirmed) || isguestuser($user)) {
            auth_onelogin_saml_login_failed($identifier, AUTH_LOGIN_SUSPENDED, $user->id);
            auth_onelogin_saml_fail('errornotallowed', '', $identifier);
        }
        $otherauth = get_config('auth_onelogin_saml', 'saml_allow_other_auth');
        if ($user->auth != 'onelogin_saml' && $otherauth !== false && !$otherauth) { // false: the setting was never saved.
            auth_onelogin_saml_login_failed($identifier, AUTH_LOGIN_UNAUTHORISED, $user->id);
            auth_onelogin_saml_fail('errorotherauth', '', $identifier);
        }
        if (empty($user->auth)) {
            $DB->set_field('user', 'auth', 'onelogin_saml', array('id' => $user->id));
            $user->auth = 'onelogin_saml';
        }
        if ($saml_update) {
            $user = auth_onelogin_saml_update_user_data($user, $user_saml, $saml_account_matcher);
            if ($trigger_events) {
                \core\event\user_updated::create_from_userid($user->id)->trigger();
            }
            $authplugin->sync_roles($user);
        }
    } else {
        if (!$saml_create || !empty($CFG->authpreventaccountcreation)) {
            auth_onelogin_saml_login_failed($identifier, AUTH_LOGIN_NOUSER);
            auth_onelogin_saml_fail('errornouser', '', $identifier);
        }
        $username = (string) auth_onelogin_saml_lowercase($user_saml['username'] ?? '');
        if ($username === '' || $username !== core_user::clean_field($username, 'username')) {
            auth_onelogin_saml_login_failed($identifier, AUTH_LOGIN_FAILED);
            auth_onelogin_saml_fail('errorusername', '', $username);
        }
        // The username and the email have to be free.
        if ($DB->record_exists('user', array('username' => $username, 'mnethostid' => $CFG->mnet_localhost_id)) ||
                (!empty($user_saml['email']) && ($saml_account_matcher == 'email' || empty($CFG->allowaccountssameemail)) &&
                auth_onelogin_saml_email_in_use($user_saml['email']))) {
            auth_onelogin_saml_login_failed($identifier, AUTH_LOGIN_FAILED);
            auth_onelogin_saml_fail('errorconflict', '', $identifier);
        }
        if (!empty($user_saml['email']) && email_is_not_allowed($user_saml['email'])) {
            auth_onelogin_saml_login_failed($identifier, AUTH_LOGIN_UNAUTHORISED);
            auth_onelogin_saml_fail('errornotallowed', '', $identifier);
        }
        // It takes the data of the user from get_userinfo() of the plugin and triggers the user_created event.
        $user = create_user_record($username, random_string(32), 'onelogin_saml');
        $authplugin->sync_roles($user);
    }

    foreach (get_enabled_auth_plugins() as $hau) {
        get_auth_plugin($hau)->user_authenticated_hook($user, $user->username, '');
    }
    login_attempt_valid($user);

    return $user;
}

/**
 * Writes a failed login to the Moodle log.
 */
function auth_onelogin_saml_login_failed($username, $reason, $userid = 0) {
    $data = array('other' => array('username' => $username, 'reason' => $reason));
    if ($userid) {
        $data['userid'] = $userid;
    }
    \core\event\user_login_failed::create($data)->trigger();
}

/**
 * @return bool true if an account other than $userid has the email
 */
function auth_onelogin_saml_email_in_use($email, $userid = 0) {
    global $CFG, $DB;

    return $DB->record_exists_select(
        'user',
        $DB->sql_equal('email', ':email', false).' AND mnethostid = :mnethostid AND deleted = 0 AND id <> :userid',
        array('email' => $email, 'mnethostid' => $CFG->mnet_localhost_id, 'userid' => $userid)
    );
}

function auth_onelogin_saml_update_user_data($user, $user_saml, $saml_account_matcher) {
    global $CFG, $DB;

    require_once($CFG->dirroot.'/user/lib.php');
    require_once($CFG->dirroot.'/user/profile/lib.php');

    if (empty($user->firstaccess)) {
        //prevent firstaccess from remaining 0 for manual account that never required confirmation
        $DB->set_field('user', 'firstaccess', $user->timemodified, array('id' => $user->id));
        $user->firstaccess = $user->timemodified;
    }

    $changes = new stdClass();
    $custom_fields = array();
    foreach (truncate_userinfo($user_saml) as $ukey => $uval) {
        if (strpos($ukey, 'profile_field_') === 0) {
            $custom_fields[substr($ukey, strlen('profile_field_'))] = $uval;
            continue;
        }
        if ($ukey == $saml_account_matcher || !property_exists($user, $ukey)) {
            continue;
        }
        if ($ukey == 'username') {
            $uval = (string) auth_onelogin_saml_lowercase($uval);
            if ($uval === '' || $uval !== core_user::clean_field($uval, 'username') ||
                    $DB->record_exists_select('user', 'username = ? AND mnethostid = ? AND id <> ?', array($uval, $CFG->mnet_localhost_id, $user->id))) {
                continue;
            }
        } else if ($ukey == 'email') {
            if (!validate_email($uval) || email_is_not_allowed($uval) ||
                    (empty($CFG->allowaccountssameemail) && auth_onelogin_saml_email_in_use($uval, $user->id))) {
                continue;
            }
        }
        if (!empty($uval) && (string) $user->{$ukey} !== (string) $uval) {
            $changes->{$ukey} = $user->{$ukey} = $uval;
        }
    }
    if ((array) $changes) {
        $changes->id = $user->id;
        // The caller triggers the event, if the settings of the plugin say so.
        if (method_exists('core_user', 'update_user')) { // Moodle 5.3 and later.
            core_user::update_user($changes, false, false);
        } else {
            user_update_user($changes, false, false);
        }
    }

    if (!empty($custom_fields)) {
        profile_save_custom_fields($user->id, $custom_fields);
        $user->profile = array_merge((array) ($user->profile ?? array()), $custom_fields);
    }
    return $user;
}

/**
 * Processes the LogoutRequest or the LogoutResponse of the IdP.
 *
 * @return string|null URL of the IdP that waits for the LogoutResponse
 */
function auth_onelogin_saml_process_slo() {
    global $SESSION;

    $nameid = $SESSION->onelogin_saml_nameID ?? null;
    $pluginconfig = get_config('auth_onelogin_saml');
    if (empty($pluginconfig->saml_slo)) {
        auth_onelogin_saml_fail('errorlogout', 'Single Log Out is disabled');
    }
    if (empty($pluginconfig->idp_slo_target_url)) {
        auth_onelogin_saml_fail('errorlogout', 'The Single Log Out Service Url of the IdP is not set');
    }
    try {
        $auth = new Auth(auth_onelogin_saml_get_settings());
        if (!isset($_GET['Signature'])) {
            // The toolkit only applies this setting in strict mode.
            if (!empty($pluginconfig->saml_want_message_signed)) {
                throw new Exception('The logout message is not signed');
            }
            // A LogoutRequest with an encrypted NameID has to be signed.
            if (isset($_GET['SAMLRequest'])) {
                $request = new LogoutRequest($auth->getSettings(), $_GET['SAMLRequest']);
                $document = Utils::loadXML(new DOMDocument(), $request->getXML());
                if (!$document || Utils::query($document, '//saml:EncryptedID')->length) {
                    throw new Exception('A LogoutRequest with an encrypted NameID has to be signed');
                }
            }
        }
        $url = $auth->processSLO(false, null, false, function () use ($auth, $nameid) {
            if (isset($_GET['SAMLResponse']) || !isloggedin()) {
                // The session was closed before the LogoutRequest was sent to the IdP: there is nothing to close.
                return;
            }
            // The LogoutRequest names the user of the session.
            $security = $auth->getSettings()->getSecurityData();
            $requested = LogoutRequest::getNameId(
                $auth->getLastRequestXML(),
                $auth->getSettings()->getSPkey(),
                $security['allowRSA15KeyTransport'],
                $security['allowCBCEncryption']
            );
            if ($nameid === null || $requested !== $nameid) {
                throw new Exception('The NameID of the LogoutRequest is not the one of the session');
            }
            require_logout();
        }, true);
        $errors = $auth->getErrors();
        $reason = implode(', ', $errors).' '.$auth->getLastErrorReason();
    } catch (Throwable $e) {
        $errors = array('exception');
        $reason = $e->getMessage();
    }
    // The session of Moodle is already closed when the IdP reports that other applications kept theirs.
    if (!empty($errors) && $errors !== array('logout_not_success')) {
        auth_onelogin_saml_fail('errorlogout', $reason);
    }
    return $url;
}
