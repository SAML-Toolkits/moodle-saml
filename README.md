OneLogin SAML plugin for Moodle
===============================

`auth_onelogin_saml` is an authentication plugin that lets the users of a Moodle site log in through a SAML 2.0
Identity Provider (IdP) such as OneLogin, ADFS, Entra ID or SimpleSAMLphp. It supports Single Sign On started at Moodle
or at the IdP, Single Log Out, the creation and update of accounts with the data that the IdP sends, and role mappings.
It uses the [php-saml](https://github.com/SAML-Toolkits/php-saml) toolkit.

This repository continues [onelogin/moodle-saml](https://github.com/onelogin/moodle-saml), where the plugin was developed
until version 2.8.0 and which is now archived. It keeps the history and the versions of that repository.

## Requirements

| | |
|---|---|
| Moodle | 4.5 to 5.3 (`$plugin->requires = 2024100700`). Tested on Moodle 4.5 with PHP 8.3 and on Moodle 5.3 with PHP 8.4, with MySQL 8.4 and Apache, and with SimpleSAMLphp as IdP. Moodle 5.0, 5.1 and 5.2 have not been tested |
| PHP | 8.1 or later, in a version that your Moodle supports, with the `openssl`, `dom` and `zlib` extensions |
| Site | HTTPS |

Version 2.8.0 is the last one for older versions of Moodle.

## Installation

1. Copy the folder `auth/onelogin_saml` of this repository to the `auth` folder of Moodle (`public/auth` from Moodle 5.1).
2. Log in as administrator and open *Site administration > Notifications* to finish the installation.
3. Fill in the settings (*Site administration > Plugins > Authentication > OneLogin SAML*), as described below.
4. Enable the plugin in *Site administration > Plugins > Authentication > Manage authentication*.
5. Register Moodle in the IdP with the metadata that the plugin publishes at
   `https://your-moodle/auth/onelogin_saml/metadata.php`.

Addresses of the plugin:

| Use | Address |
|---|---|
| Metadata of the Service Provider | `/auth/onelogin_saml/metadata.php` |
| Start a login, and Assertion Consumer Service (HTTP-POST) | `/auth/onelogin_saml/index.php` |
| Single Logout Service (HTTP-Redirect) | `/auth/onelogin_saml/index.php?logout=1` |
| Login form of Moodle, for the accounts that have a password | `/login/index.php?normal=1&loginredirect=0` |

While the plugin is enabled, the login page of Moodle sends the visitors to the IdP. The login form of Moodle stays
available at the address of the table. Keep a local administrator account with a password, and check that it can log in
there before you enable the plugin.

New sites of Moodle 5.3 have *Force users to log in* enabled, so the home page sends the visitors to the IdP too, also
after a logout. If "Single Log Out" is off, the session of the IdP is still open and the user is logged in again. Enable
"Single Log Out", or set "Logout Redirect URL" to a page that does not need a login, such as the login form of the table.

## Settings

The default values are in brackets.

### Identity Provider

- **IdP Entity Id**, **Single Sign On Service Url**, **Single Log Out Service Url** and **X.509 Certificate**: the data
  of the IdP, from its metadata.

### Options

- **Create user if not exists** (off): create the Moodle account in the first login.
- **Update user data** (off): update the account, and its roles, with the data of the IdP in each login.
- **Trigger events** (off): trigger the Moodle events when an account is created or updated.
- **Single Log Out** (off): log out of the IdP when the user logs out of Moodle, and process the logout messages that the
  IdP sends.
- **Accept logins started at the IdP** (on): accept the responses that do not answer a request of Moodle, as when the
  user opens Moodle from the portal of the IdP.
- **Match Moodle account by** (username): the field that identifies the account, username or email.
- **Accept accounts of other authentication methods** (on): let the IdP log in users whose account has another method
  (manual, email...). When it is off, only the accounts with the OneLogin SAML method can log in through the IdP. Read
  the notes of the settings page before you change it.

### Attribute and role mapping

- The name of the SAML attribute for the username and for each profile field. A field can have several names separated
  by commas (`mail,email`): the first one that has a value is used.
- **Role**: the attribute that has the roles, and the values of that attribute for **Site administrators**, **Course
  creator** and **Manager**. Several values are separated by commas, and they can be URIs.
- **Remove the roles that the IdP does not send** (off): take away those roles in the next login of a user that no
  longer has them at the IdP. It needs "Update user data".

### Advanced

- **Debug Mode** (off): show the cause of the errors. Use it only while you configure the plugin.
- **Strict Mode** (on in new installations): reject the messages that are not valid for this site: expired, issued for
  another application, sent to another address, or without the signature or encryption that the settings require. It
  has to be on in production.
- **Service Provider Entity Id** (`moodle-php-saml`) and **NameID Format**.
- **Encrypt nameID**, **Sign AuthnRequest**, **Sign LogoutRequest** and **Sign LogoutResponse** (off): they need the
  key and the certificate of the Service Provider.
- **Reject Unsigned Messages**, **Reject Unsigned Assertions** and **Reject Unencrypted Assertions** (off).
- **Accept RSA-1.5 encryption** (off): accept encrypted assertions and NameIDs whose key was encrypted with RSA-1.5.
  Enable it only while the IdP can not use RSA-OAEP.
- **Accept AES-CBC encryption** (on): when it is off, only data encrypted with AES-GCM is accepted.
- **Encryption algorithm of the NameID** (AES-128-CBC): the algorithm of "Encrypt nameID". AES-GCM is preferred when the
  IdP supports it.
- **Require the Destination** (off): reject the messages of the IdP that have no Destination.
- **Accept repeated attribute names** (off): accept an assertion in which several attributes have the same name, and use
  the values of all of them.
- **Service Provider X.509 Certificate** and **Private Key**: see the next section.
- **Logout Redirect URL**: where the browser goes after the logout (the home page of the site if it is empty).

The page *Test settings* of *Manage authentication* checks the configuration.

## Key and certificate of the Service Provider

They are needed to sign the messages of Moodle and to receive encrypted assertions. Use one of these places:

1. The files `sp.key` and `sp.crt` in the folder `auth_onelogin_saml` of the Moodle data directory (recommended: the
   web server does not publish that directory).
2. The fields of the settings page. They have priority over the files.
3. The files `sp.key` and `sp.crt` in `auth/onelogin_saml/certs`. Read `certs/warning.txt` first: the web server must
   not serve that folder.

## Upgrading from 2.x

Read the section "Before upgrading" of the [changelog](CHANGELOG.md), copy the new folder over the old one and open
*Site administration > Notifications*. The upgrade keeps the settings.

## Libraries

php-saml 4.6.0, xmlseclibs 4.0.2, phpseclib 3.0.60 and constant_time_encoding 3.1.5 are included in the plugin, as they
were released.

## License

See [LICENSE](LICENSE).
