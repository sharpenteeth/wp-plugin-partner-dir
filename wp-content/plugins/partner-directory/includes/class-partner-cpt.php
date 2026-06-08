<?php
/**
 * Partner custom post type and taxonomy registration.
 *
 * @package PartnerDirectory
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the partner CPT and partner_category taxonomy.
 */
class Partner_CPT {

	public const POST_TYPE = 'partner';
	public const TAXONOMY  = 'partner_category';

	/**
	 * Register post type and taxonomy.
	 */
	public function register(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Partners', 'partner-directory' ),
					'singular_name'      => __( 'Partner', 'partner-directory' ),
					'add_new'            => __( 'Add New Partner', 'partner-directory' ),
					'add_new_item'       => __( 'Add New Partner', 'partner-directory' ),
					'edit_item'          => __( 'Edit Partner', 'partner-directory' ),
					'new_item'           => __( 'New Partner', 'partner-directory' ),
					'view_item'          => __( 'View Partner', 'partner-directory' ),
					'search_items'       => __( 'Search Partners', 'partner-directory' ),
					'not_found'          => __( 'No partners found.', 'partner-directory' ),
					'not_found_in_trash' => __( 'No partners found in Trash.', 'partner-directory' ),
					'menu_name'          => __( 'Partners', 'partner-directory' ),
				),
				'public'              => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => true,
				'menu_icon'           => 'dashicons-groups',
				'supports'            => array( 'title', 'thumbnail' ),
				'has_archive'         => false,
				'rewrite'             => array( 'slug' => 'partners' ),
				'capability_type'     => array( 'partner', 'partners' ),
				'map_meta_cap'        => true,
			)
		);

		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Partner Categories', 'partner-directory' ),
					'singular_name' => __( 'Partner Category', 'partner-directory' ),
				),
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'hierarchical'      => false,
				'rewrite'           => array( 'slug' => 'partner-category' ),
			)
		);
	}

	/**
	 * Create default category terms if they do not exist.
	 */
	public function seed_default_categories(): void {
		$defaults = array(
			'education' => __( 'Education', 'partner-directory' ),
			'nonprofit' => __( 'Nonprofit', 'partner-directory' ),
			'corporate' => __( 'Corporate', 'partner-directory' ),
		);

		foreach ( $defaults as $slug => $name ) {
			if ( ! term_exists( $slug, self::TAXONOMY ) ) {
				wp_insert_term( $name, self::TAXONOMY, array( 'slug' => $slug ) );
			}
		}
	}
}
