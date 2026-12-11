<?php
/**
 * DEPRECATED: temporary Inpatient Care placement.
 *
 * Comms (Dani, Dec 2026) confirmed bed vacancies belong on the two HCP pages:
 *   - Refer an adult for inpatient care
 *   - Refer an adolescent for inpatient care
 *
 * This wrapper accepts the old key and runs the HCP placement script instead.
 *
 * HTTP:
 *   /wp-content/themes/matrix-starter/scripts/fix-inpatient-care-beds-html.php?key=fix-beds-html
 */
if (! defined('ABSPATH')) {
    $_GET['key'] = 'fix-beds-hcp';
}

require __DIR__ . '/fix-bed-vacancies-hcp-refer-pages.php';
