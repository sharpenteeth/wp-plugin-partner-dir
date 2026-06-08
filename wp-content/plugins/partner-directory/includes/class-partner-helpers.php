<?php
/**
 * Shared helper functions for partner data retrieval and formatting.
 *
 * @package PartnerDirectory
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Utility methods for querying and formatting partners.
 */
class Partner_Helpers {

	/**
	 * Fetch published partners, optionally filtered by category slug.
	 *
	 * @param string $category_slug Optional category slug filter.
	 * @return WP_Post[]
	 */
	public static function get_partners( string $category_slug = '' ): array {
		$args = array(
			'post_type'      => Partner_CPT::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		);

		if ( '' !== $category_slug ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => Partner_CPT::TAXONOMY,
					'field'    => 'slug',
					'terms'    => sanitize_title( $category_slug ),
				),
			);
		}

		$query = new WP_Query( $args );

		return $query->posts;
	}

	/**
	 * Format a partner post into a structured array.
	 *
	 * @param WP_Post $post Partner post object.
	 * @return array<string, mixed>
	 */
	public static function format_partner( WP_Post $post ): array {
		$logo_id     = (int) get_post_meta( $post->ID, Partner_Meta::META_LOGO_ID, true );
		$website_url = (string) get_post_meta( $post->ID, Partner_Meta::META_WEBSITE, true );
		$terms       = get_the_terms( $post->ID, Partner_CPT::TAXONOMY );

		$category_name = '';
		$category_slug = '';

		if ( $terms && ! is_wp_error( $terms ) ) {
			$term          = $terms[0];
			$category_name = $term->name;
			$category_slug = $term->slug;
		}

		$logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';

		return array(
			'id'            => $post->ID,
			'name'          => get_the_title( $post ),
			'logo_url'      => $logo_url ? $logo_url : '',
			'website_url'   => $website_url,
			'category'      => $category_name,
			'category_slug' => $category_slug,
		);
	}

	/**
	 * Get all partner category terms for select controls.
	 *
	 * @return WP_Term[]
	 */
	public static function get_categories(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => Partner_CPT::TAXONOMY,
				'hide_empty' => false,
			)
		);

		return is_wp_error( $terms ) ? array() : $terms;
	}
}
