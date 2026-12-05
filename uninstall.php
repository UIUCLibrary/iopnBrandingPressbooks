<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @package IopnBrandingPressbooks
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_site_option( 'iopn_branding_pressbooks' );
delete_site_transient( 'iopn_branding_pressbooks_campus_footer' );
