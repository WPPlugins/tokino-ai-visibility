<?php
/** Remove this plugin's saved business details when deleted in WordPress. */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $site_id ) {
		switch_to_blog( $site_id );
		delete_option( 'tokino_ai_visibility' );
		restore_current_blog();
	}
} else {
	delete_option( 'tokino_ai_visibility' );
}
