<?php

/**
 * Publishes the metadata of the SP.
 */

require_once('../../config.php');
require_once(__DIR__.'/functions.php');

use OneLogin\Saml2\Settings;

$PAGE->set_url('/auth/onelogin_saml/metadata.php');
$PAGE->set_context(context_system::instance());

try {
    $settings = new Settings(auth_onelogin_saml_get_settings(), true);
    $metadata = $settings->getSPMetadata();
    $reason = implode(', ', $settings->validateMetadata($metadata));
} catch (Throwable $e) {
    $reason = $e->getMessage();
}
if ($reason !== '') {
    auth_onelogin_saml_fail('errormetadata', $reason);
}

header('Content-Type: text/xml');
echo $metadata;
