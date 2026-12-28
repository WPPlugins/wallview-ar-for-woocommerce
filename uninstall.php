<?php
/**
 * Uninstall: removes every WallView option and every WallView product / variation setting.
 * Products, pictures and orders are never touched.
 *
 * @package WallView
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the WallView data of the current site.
 */
function wallview_uninstall_site() {
	$options = array(
		'wallview_scope',
		'wallview_position',
		'wallview_button_text',
		'wallview_button_bg',
		'wallview_button_fg',
		'wallview_show_size',
		'wallview_default_type',
		'wallview_default_frame',
		'wallview_default_mat',
		'wallview_frame_width',
		'wallview_mat_width',
		'wallview_shopper_choice',
		'wallview_units',
		'wallview_use_dimensions',
		'wallview_ios_mode',
	);
	foreach ( $options as $option ) {
		delete_option( $option );
	}
	$meta_keys = array(
		'_wallview_visibility',
		'_wallview_type',
		'_wallview_width',
		'_wallview_height',
		'_wallview_unit',
		'_wallview_size_outer',
		'_wallview_frame',
		'_wallview_mat',
		'_wallview_image_id',
		'_wallview_size',
	);
	foreach ( $meta_keys as $key ) {
		delete_post_meta_by_key( $key );
	}
}

if ( is_multisite() ) {
	$wallview_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $wallview_sites as $wallview_site_id ) {
		switch_to_blog( $wallview_site_id );
		wallview_uninstall_site();
		restore_current_blog();
	}
} else {
	wallview_uninstall_site();
}
