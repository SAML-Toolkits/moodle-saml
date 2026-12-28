<?php

global $CFG;

$string['auth_onelogin_samltitle'] = 'OneLogin SAML'; //SSO Authentication

$string['auth_onelogin_samldescription']   = 'Security Assertion Markup Language (SAML) is a standard for logging users into applications based on their session in another context. This has significant advantages over logging in using a username/password: no need to type in credentials, no need to remember and renew password, no weak passwords etc. Most companies already know the identity of users because they are logged into their Active Directory domain or intranet. It is natural to use this information to log users into other applications as well such as web-based application, and one of the more elegant ways of doing this by using SAML. SAML is very powerful and flexible, but the specification can be quite a handful. Now OneLogin is releasing this SAML toolkit for your Moodle application to enable you to integrate SAML in seconds instead of months. We\'ve filtered the signal from the noise and come up with a simple setup that will work for most applications out there.
<h4>Module Setup Notes</h4>
For the greatest convenience and security, be sure to perform the following steps...<br>
<ul><li>Go to your <a target="_blank" title="New Window" href=\'{$a}/admin/settings.php?section=manageauths\'>Manage Authentication</a> page and...<ul><li>Enable the OneLogin SAML authentication module by clicking on the eyeball so that the eye is open.</li><li>Click the UP arrow to prioritize the SAML authentication above all of the others.</li><li>Disable "Self-registration" (optional but recommended)</li><li>In the "Alternative login URL" textbox   <strong>&larr; /auth/onelogin_saml</strong></li></ul></li><li>Configure the options below from your company\'s OneLogin Moodle connector.</li></ul>
<h4>Login form of Moodle</h4>
Skip the SAML process and see the regular login box with this URL: <a href=\'{$a}/login/index.php?normal=1&amp;loginredirect=0\' title="Normal login mode">/login/index.php?normal=1&amp;loginredirect=0</a><br>Keep it: you need it to log in when the IdP does not work.';

$string['auth_onelogin_saml_idp_settings'] = "Identity Provider Settings";
$string['auth_onelogin_saml_idp_head'] = '<a href=\'{$a}/auth/onelogin_saml/metadata.php\'>Go to the metadata of this SP</a><br><br>Set here some info related to the IdP that will be connected with our Moodle. You can find this values at the Onelogin\'s platform in the Moodle App at the Single Sign-On tab';
$string['auth_onelogin_saml_idp_sso_issuer_url'] = 'IdP Entity Id';
$string['auth_onelogin_saml_idp_sso_issuer_url_description'] = 'Identifier of the IdP entity. ("Issuer URL")';
$string['auth_onelogin_saml_idp_sso_target_url'] = 'Single Sign On Service Url';
$string['auth_onelogin_saml_idp_sso_target_url_description'] = 'SSO endpoint info of the IdP. URL target of the IdP where the SP will send the Authentication Request. ("SAML 2.0 Endpoint (HTTP)")';
$string['auth_onelogin_saml_idp_slo_target_url'] = 'Single Log Out Service Url';
$string['auth_onelogin_saml_idp_slo_target_url_description'] = 'SLO endpoint info of the IdP. URL target of the IdP where the SP will send the SLO Request. ("SLO Endpoint (HTTP)")';
$string['auth_onelogin_saml_x509certificate'] = 'X.509 Certificate';
$string['auth_onelogin_saml_x509certificate_description'] = 'Public x509 certificate of the IdP. ("X.509 certificate")';

$string['auth_onelogin_saml_options'] = "Options";
$string['auth_onelogin_saml_options_head'] = "In this section the behavior of the plugin is set.";
$string['auth_onelogin_saml_auto_create_users'] = 'Create user if not exists';
$string['auth_onelogin_saml_auto_create_users_description'] = 'Auto-provisioning. If user not exists, Moodle will create a new user with the data provided by the IdP. Review the Mapping section.<br />By default, the accounts are created without a password, and the user must login via SAML identity verification.';
$string['auth_onelogin_saml_auto_update_users'] = 'Update user data';
$string['auth_onelogin_saml_auto_update_users_description'] = 'Auto-update. Moodle will update the account of the user with the data provided by the IdP. Review the Mapping section.';
$string['auth_onelogin_saml_saml_trigger_user_create_update_events'] = 'Trigger events';
$string['auth_onelogin_saml_saml_trigger_user_create_update_events_description'] = 'If enabled, user_created and user_updated events will be triggered when the extension create or update a user.';
$string['auth_onelogin_saml_slo'] = 'Single Log Out';
$string['auth_onelogin_saml_slo_description'] = 'Enable/disable Single Log Out. SLO is a complex functionality, the most common SLO implementation is based on front-channel (redirections), sometimes if the SLO workflow fails a user can be blocked in an unhandled view. If the admin does not controls the set of apps involved in the SLO process maybe is better to disable this functionality due could carry more problems than benefits.';
$string['auth_onelogin_saml_account_matcher'] = 'Match Moodle account by';
$string['auth_onelogin_saml_account_matcher_description'] = "Select what field will be used in order to find the user account. We recomment to use the 'username' becouse is an attribute that the user can't change. If you select the 'email' and the user change his value in Moodle, he will lost the access.";

$string['auth_onelogin_saml_attrmapping_head'] = "Sometimes the names of the attributes sent by the IdP not match the names used by Moodle for the user accounts. In this section we can set the mapping between IdP fields and Moodle fields.";
$string['auth_onelogin_saml_username_map'] = "Username";
$string['auth_onelogin_saml_email_map'] = "Email Address";
$string['auth_onelogin_saml_firstname_map'] = "First Name";
$string['auth_onelogin_saml_surname_map'] = "Surname";
$string['auth_onelogin_saml_idnumber_map'] = "IDnumber";
$string['auth_onelogin_saml_role_map'] = "Role";

$string['auth_onelogin_saml_rolemapping'] = "Role Mapping";
$string['auth_onelogin_saml_rolemapping_head'] = "The IdP can use it's own roles. Set in this section the mapping between IdP and Moodle roles. Accepts multiple valued comma separated. Example: admin,owner,superuser.";
$string['auth_onelogin_saml_role_siteadmin_map'] = "Site administrators";
$string['auth_onelogin_saml_role_coursecreator_map'] = "Course creator";
$string['auth_onelogin_saml_role_manager_map'] = "Manager";

$string['auth_onelogin_saml_advanced'] = "Advanced Settings";
$string['auth_onelogin_saml_advanced_head'] = "Handle some other parameters related to customizations and security issues.<br>If sign/encryption is enabled, then x509 cert and private key for the SP must be provided. There are 2 ways:<br>1. Store them as files named sp.key and sp.crt in the 'auth_onelogin_saml' folder of the Moodle data directory. (the 'certs' folder of the plugin also works, but be sure that it is protected and not exposed to internet)<br>2. Store them at the database, filling the corresponding textareas. (take care of security issues)";

$string['auth_onelogin_saml_debug_mode'] = "Debug Mode";
$string['auth_onelogin_saml_debug_mode_description'] = "Enable it when your are debugging the SAML workflow. Errors and Warnigs will be showed.";
$string['auth_onelogin_saml_strict_mode'] = "Strict Mode";
$string['auth_onelogin_saml_strict_mode_description'] = "If Strict mode is Enabled, then Moodle will reject unsigned or unencrypted messages if it expects them signed or encrypted. Also will reject the messages if not strictly follow the SAML standard: Destination, NameId, Conditions ... are validated too.";
$string['auth_onelogin_saml_sp_entity_id'] = "Service Provider Entity Id";
$string['auth_onelogin_saml_sp_entity_id_description'] = "Set the Entity ID for the Service Provider. If not provided, 'moodle-php-saml' will be used.<br>Set this value as a Valid Audience at the Onelogin Platform.";
$string['auth_onelogin_saml_nameid_format'] = "NameID Format";
$string['auth_onelogin_saml_nameid_format_description'] = "Specifies constraints on the name identifier to be used to represent the requested subject.";
$string['auth_onelogin_saml_nameid_encrypted'] = "Encrypt nameID";
$string['auth_onelogin_saml_nameid_encrypted_description'] = "The nameID sent by this SP will be encrypted.";
$string['auth_onelogin_saml_authn_request_signed'] = "Sign AuthnRequest";
$string['auth_onelogin_saml_authn_request_signed_description'] = "The samlp:AuthnRequest messages sent by this SP will be signed.";
$string['auth_onelogin_saml_logout_request_signed'] = "Sign LogoutRequest";
$string['auth_onelogin_saml_logout_request_signed_description'] = "The samlp:logoutRequest messages sent by this SP will be signed.";
$string['auth_onelogin_saml_logout_response_signed'] = "Sign LogoutResponse";
$string['auth_onelogin_saml_logout_response_signed_description'] = "The samlp:logoutResponse messages sent by this SP will be signed.";
$string['auth_onelogin_saml_want_message_signed'] = "Reject Unsigned Messages";
$string['auth_onelogin_saml_want_message_signed_description'] = "Reject unsigned samlp:Response, samlp:LogoutRequest and samlp:LogoutResponse received";
$string['auth_onelogin_saml_want_assertion_signed'] = "Reject Unsigned Assertions";
$string['auth_onelogin_saml_want_assertion_signed_description'] = "Reject unsigned saml:Assertion received";
$string['auth_onelogin_saml_want_assertion_encrypted'] = "Reject Unencrypted Assertions";
$string['auth_onelogin_saml_want_assertion_encrypted_description'] = "Reject unencrypted saml:Assertion received";
$string['auth_onelogin_saml_sp_x509cert'] = "Service Provider X.509 Certificate";
$string['auth_onelogin_saml_sp_x509cert_description'] = "Public x509 certificate of the SP. Leave this field empty to use the sp.crt file";
$string['auth_onelogin_saml_sp_privatekey'] = "Service Provider Private Key";
$string['auth_onelogin_saml_sp_privatekey_description'] = "Private Key of the SP. Leave this field empty to use the sp.key file";
$string['auth_onelogin_saml_logout_redirect_url'] = "Logout Redirect URL";
$string['auth_onelogin_saml_logout_redirect_url_description'] = "Forces user's browser to be redirected to the specified URL upon logout.";

$string['auth_onelogin_saml_form_has_errors'] = "The SAML settings form has errors";
$string['auth_onelogin_saml_create_or_update_warning'] = "When auto-provisioning or auto-update is enable,";
$string['auth_onelogin_saml_empty_required_value'] = "is a required attribute, provide a valid value";

$string['auth_onelogin_saml_metadatalink'] = 'Go to the metadata of this SP';
$string['auth_onelogin_saml_validatelink'] = 'Once configured, validate here your OneLogin SSO/SAML Settings';

$string['retriesexceeded'] = 'Maximum number of SAML connection retries exceeded  - there must be a problem with the Identity Service. Please try again in a few minutes.';
$string['pluginauthfailed'] = 'The OneLogin SAML authentication plugin failed - user $a disallowed (no user auto-creation?) or dual login disabled.';
$string['pluginauthfailedusername'] = 'The OneLogin SAML authentication plugin failed - user $a disallowed due to invalid username format.';
$string['auth_onelogin_saml_username_email_error'] = 'The identity provider returned a set of data that does not contain the SAML username/email mapping field. One of these fields is required to login. Please check your Username/Email Address Attribute Mapping configuration.';

$string['allowidpinitiated'] = 'Accept logins started at the IdP';
$string['allowidpinitiated_description'] = 'Accept the SAML responses that do not answer a request of Moodle, as when the user opens Moodle from the portal of the IdP. Disable it if your users always start at Moodle: without a request, Moodle can not know if the user wanted to log in.';
$string['allowotherauth'] = 'Accept accounts of other authentication methods';
$string['allowotherauth_description'] = 'Let the IdP log in users whose Moodle account has another authentication method (manual, email...), local administrators included, when the username or the email matches.<div class="alert alert-warning mt-2"><strong>Before you change this value:</strong><ul><li>If you disable it, only the accounts with the OneLogin SAML method can log in through the IdP. The users with another method lose that access from their next login: change the method of their accounts first.</li><li>While it is enabled, whoever controls a username or email at the IdP can enter the Moodle account that has the same one, also if it is an administrator.</li><li>If this site lets visitors create their own accounts (self registration), a visitor can register the username or email that a user of the IdP will have. That user would then enter the account of the visitor, who keeps its password, and with "Update user data" the account gets the roles that the IdP sends. Disable this setting or the self registration.</li></ul></div>';
$string['allowotherauth_selfregistration'] = '<div class="alert alert-danger mt-2"><strong>This site has self registration enabled and this setting is on.</strong> A visitor can register the username or the email of a user of the IdP before that user logs in for the first time, and both would then use the same account. Disable this setting or the self registration, unless you need both.</div>';
$string['allowcbc'] = 'Accept AES-CBC encryption';
$string['allowcbc_description'] = 'Accept encrypted assertions and NameIDs whose data was encrypted with AES-CBC. AES-CBC does not protect the data from being modified, so AES-GCM is preferred when the IdP supports it.<div class="alert alert-warning mt-2"><strong>Before you disable it:</strong> only AES-GCM is accepted then. Configure the IdP to encrypt with AES-GCM first and test a login: otherwise the logins with encrypted assertions fail.</div>';
$string['requiredestination'] = 'Require the Destination';
$string['requiredestination_description'] = 'Reject the login responses and the logout messages of the IdP that have no Destination. While it is disabled, a message with no Destination is accepted, and only the messages that have one are compared with the address of this site. It is applied when the strict mode is enabled.<div class="alert alert-warning mt-2"><strong>Before you enable it:</strong> check that your IdP sends the Destination in its login responses and in its logout messages, and test a login and a logout: otherwise they are rejected.</div>';
$string['allowrepeatattributename'] = 'Accept repeated attribute names';
$string['allowrepeatattributename_description'] = 'Accept an assertion in which several attributes have the same name, and use the values of all of them. While it is disabled, such a login is rejected.<div class="alert alert-warning mt-2"><strong>Before you enable it:</strong> enable it only if your IdP sends an attribute more than once. All the values count, also for the role mappings.</div>';
$string['encryptionalgorithm'] = 'Encryption algorithm of the NameID';
$string['encryptionalgorithm_description'] = 'Algorithm that this site uses to encrypt the NameID that it sends to the IdP in the logout requests, when "Encrypt nameID" is enabled. AES-GCM is preferred, but the IdP has to support it: test a logout after changing it.';
$string['allowrsa15'] = 'Accept RSA-1.5 encryption';
$string['allowrsa15_description'] = 'Accept encrypted assertions and NameIDs whose key was encrypted with the old RSA-1.5 algorithm. It is weak: enable it only while the IdP can not be configured to use RSA-OAEP.';
$string['errorconflict'] = 'The account "{$a->data}" can not be created: there is another account with that username or email. Contact the admin.{$a->detail}';
$string['errordisabled'] = 'The SAML authentication is disabled in this site.{$a->detail}';
$string['erroridpinitiated'] = 'The login has to be started at this site. Open the login page and try again.{$a->detail}';
$string['errorinvalidresponse'] = 'An invalid SAML response was received from the Identity Provider. Contact the admin.{$a->detail}';
$string['errorlogout'] = 'An invalid SAML logout message was received from the Identity Provider. If you want to log out, use the menu of this site.{$a->detail}';
$string['errormetadata'] = 'The metadata of this site can not be generated: review the SAML settings.{$a->detail}';
$string['errornotallowed'] = 'The user "{$a->data}" is not allowed to log in. Contact the admin.{$a->detail}';
$string['errornouser'] = 'The user "{$a->data}" provided by the Identity Provider does not exist in this site. Contact the admin.{$a->detail}';
$string['errorotherauth'] = 'The account "{$a->data}" exists in this site with another authentication method, so it can not log in through the Identity Provider. Contact the admin.{$a->detail}';
$string['erroralreadyused'] = 'This SAML response was already used. Open the login page and try again.{$a->detail}';
$string['errorunknownrequest'] = 'This SAML response does not answer a login started in this browser. Open the login page and try again.{$a->detail}';
$string['errorsettings'] = 'The SAML login can not be started: review the SAML settings. Contact the admin.{$a->detail}';
$string['errorusername'] = 'The Identity Provider sent "{$a->data}", which is not a valid username in this site. Contact the admin.{$a->detail}';
$string['removeroles'] = 'Remove the roles that the IdP does not send';
$string['removeroles_description'] = 'When a user logs in through the IdP, take away the roles of this section that the IdP does not send. It only works if "Update user data" is enabled: otherwise the roles of the existing users are never changed.<div class="alert alert-warning mt-2"><strong>Before you enable it:</strong><ul><li>It also takes away the roles that were assigned by hand in Moodle, site administrator included.</li><li>If the IdP stops sending the role attribute, or its name or values change, each user loses the mapped roles in the next login.</li><li>Check that you can log in with a local administrator account that does not use the IdP.</li><li>Only the roles with a value in this section are removed, and never the last site administrator. Disabling this setting later does not give the roles back.</li></ul></div>';
$string['strictwarning'] = 'The strict mode is off: Moodle accepts expired SAML responses and the ones that the IdP created for other applications, so any of those applications can log in as your users. Turn it on.';

$string['pluginname'] = 'OneLogin SAML SSO Authentication';
