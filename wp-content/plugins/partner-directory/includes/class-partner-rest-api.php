<?php
/**
 * Custom REST API endpoint for partner data.
 *
 * @package PartnerDirectory
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exposes GET /wp-json/custom/v1/partners with caching and rate limiting.
 */
class Partner_REST_API {

	public const NAMESPACE     = 'custom/v1';
	public const ROUTE         = '/partners';
	public const CACHE_KEY     = 'partner_directory_api_partners';
	public const CACHE_TTL     = 300;
	public const RATE_LIMIT     = 60;
	public const RATE_WINDOW    = 60;

	/**
	 * Register REST routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_partners' ),
				'permission_callback' => array( $this, 'check_permissions' ),
				'args'                => array(
					'category' => array(
						'description'       => __( 'Filter partners by category slug.', 'partner-directory' ),
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_title',
						'default'           => '',
					),
				),
			)
		);
	}

	/**
	 * Allow public read access when rate limit is not exceeded.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 */
	public function check_permissions( WP_REST_Request $request ): bool|WP_Error {
		unset( $request );

		if ( $this->is_rate_limited() ) {
			return new WP_Error(
				'partner_directory_rate_limited',
				__( 'Too many requests. Please try again later.', 'partner-directory' ),
				array( 'status' => 429 )
			);
		}

		return true;
	}

	/**
	 * Return structured partner data, using transient cache when available.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 */
	public function get_partners( WP_REST_Request $request ): WP_REST_Response {
		$category = (string) $request->get_param( 'category' );
		$cache_key = self::CACHE_KEY . ( $category ? '_' . $category : '' );

		$cached = get_transient( $cache_key );
		if ( false !== $cached && is_array( $cached ) ) {
			$response = rest_ensure_response( $cached );
			$response->header( 'X-Partner-Directory-Cache', 'HIT' );
			return $response;
		}

		$posts    = Partner_Helpers::get_partners( $category );
		$partners = array_map( array( Partner_Helpers::class, 'format_partner' ), $posts );

		$payload = array(
			'partners' => $partners,
			'total'    => count( $partners ),
		);

		set_transient( $cache_key, $payload, self::CACHE_TTL );

		$response = rest_ensure_response( $payload );
		$response->header( 'X-Partner-Directory-Cache', 'MISS' );

		return $response;
	}

	/**
	 * Flush all partner API caches when a partner is saved.
	 *
	 * @param int $post_id Saved post ID.
	 */
	public function flush_cache( int $post_id ): void {
		if ( Partner_CPT::POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		$this->delete_all_caches();
	}

	/**
	 * Flush caches when a partner post is deleted.
	 *
	 * @param int $post_id Deleted post ID.
	 */
	public function maybe_flush_cache_on_delete( int $post_id ): void {
		if ( Partner_CPT::POST_TYPE === get_post_type( $post_id ) ) {
			$this->delete_all_caches();
		}
	}

	/**
	 * Delete base and category-specific transient keys.
	 */
	private function delete_all_caches(): void {
		delete_transient( self::CACHE_KEY );

		$terms = Partner_Helpers::get_categories();
		foreach ( $terms as $term ) {
			delete_transient( self::CACHE_KEY . '_' . $term->slug );
		}
	}

	/**
	 * Simple IP-based rate limiting using transients.
	 */
	private function is_rate_limited(): bool {
		$ip = $this->get_client_ip();
		if ( '' === $ip ) {
			return false;
		}

		$key   = 'partner_directory_rate_' . md5( $ip );
		$count = (int) get_transient( $key );

		if ( $count >= self::RATE_LIMIT ) {
			return true;
		}

		set_transient( $key, $count + 1, self::RATE_WINDOW );

		return false;
	}

	/**
	 * Resolve client IP for rate limiting.
	 */
	private function get_client_ip(): string {
		$ip = '';

		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}
}
