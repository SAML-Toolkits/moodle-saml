# Changelog

## 3.0.0 (2026-12-28)

Requires Moodle 4.5 or later (`$plugin->requires = 2024100700`) and supports the branches 4.5 to 5.3. Tested on Moodle 4.5
with PHP 8.3 and on Moodle 5.3 with PHP 8.4. Version 2.8.0 is the last one for older versions of Moodle. Upgrading is
recommended for every site.

### Libraries

- php-saml 4.6.0 (was 3.3.1) and xmlseclibs 4.0.2 (was 3.0.4), with phpseclib 3.0.60 and constant_time_encoding 3.1.5,
  which xmlseclibs 4 needs.

### Login

- Compatibility with Moodle 4.5 and 5.3, and with PHP 8.4. The accounts are updated with `core_user::update_user()` where
  Moodle has it (5.3), because `user_update_user()` is deprecated there.
- The errors are shown with the error page of Moodle.
- The accounts of the plugin log in only through the IdP. The login form of Moodle is for the accounts that have a
  password, and its URL is `/login/index.php?normal=1&loginredirect=0`: it works also when the alternate login URL is
  the plugin, and a wrong password shows the error in the form.
- Suspended and unconfirmed accounts and the guest user are rejected, and the attempt is written to the log of Moodle.
- The logins are rejected while the plugin is disabled in "Manage authentication".
- The username that the IdP sends has to be exactly the one of the account, also in the databases that ignore accents.
- Each assertion is accepted once (new table `auth_onelogin_saml_used`), and in strict mode it has to have an expiry
  time.
- On HTTPS sites, a response that answers a request has to answer a request of the same browser.
- A RelayState that is not a URL of the site is ignored.
- The data that the IdP sends is cleaned as Moodle cleans the profile fields.
- A new account needs a username and an email that no other account has, and an email of a domain that the site allows.
  An update does not change them to the ones of another account.
- The strict mode is on by default in new installations, and the settings page shows a warning while it is off. The
  upgrade does not change it.
- Behind a reverse proxy the addresses of the plugin come from `wwwroot`.
- The IdP entity ID can be a URN. A field, and the username, can be mapped to several attributes (`mail,email`).
- After too many redirections the session is no longer blocked. `user_created` is triggered once.

### Roles

- An empty value of the IdP never matches a role mapping.
- The role mappings accept several values separated by commas, and URIs.
- The roles of the existing accounts only change when "Update user data" is enabled.
- The last site administrator that can log in keeps the role.

### Single Log Out

- The LogoutRequest of Moodle carries the NameID and the SessionIndex of the user.
- Logging out of Moodle goes through the logout page of Moodle.
- The logout messages of the IdP are validated before the session is closed, and they are only processed when "Single
  Log Out" is enabled. A LogoutRequest without signature is only accepted for the user of the session, and one with an
  encrypted NameID has to be signed. "Reject Unsigned Messages" applies to them also without the strict mode.
- The logout messages of the IdP are rejected while the logout URL of the IdP is empty.

### New settings

The default values keep the behaviour of 2.8.0, except "Accept RSA-1.5 encryption".

- "Accept logins started at the IdP" (on).
- "Accept accounts of other authentication methods" (on). The settings page shows a warning while it is on and the site
  has self registration.
- "Remove the roles that the IdP does not send" (off).
- "Accept RSA-1.5 encryption" (off).
- "Accept AES-CBC encryption" (on). When it is off, only AES-GCM is accepted.
- "Encryption algorithm of the NameID" (AES-128-CBC), with the AES-GCM algorithms as options.
- "Require the Destination" (off): rejects the messages of the IdP that have no Destination.
- "Accept repeated attribute names" (off).

### Key and certificate of the Service Provider

- They can be stored in the `auth_onelogin_saml` folder of the Moodle data directory. `certs/warning.txt` has the
  instructions for the web servers that ignore `.htaccess`.
- The value of the private key setting is not written to the logs of Moodle nor to the presets of the site
  administration. The upgrade takes it out of the logs.
- The test page names the certificate and the key correctly.

### Upgrade

- The upgrades from versions older than 2018020601 work.

### Before upgrading

- Encrypted assertions: if the IdP encrypts the key with RSA-1.5, configure it to use RSA-OAEP or enable "Accept
  RSA-1.5 encryption". Otherwise the logins fail.
- Strict mode: the upgrade does not change it. Turn it on if it is off, and test a login.
- If the private key of the Service Provider was saved in the settings page, we recommend to replace it and its
  certificate.
- Single Log Out: with "Single Log Out" off, the logout messages of the IdP get an error page. A LogoutRequest without
  signature is only accepted for the user of the session.
- Sites that force users to log in (the default of the new sites of Moodle 5.3): with "Single Log Out" off, a user that
  logs out is sent to the IdP and logged in again. Enable "Single Log Out" or set "Logout Redirect URL": see the README.
- Test a login, and a logout if you use Single Log Out, after the upgrade.
