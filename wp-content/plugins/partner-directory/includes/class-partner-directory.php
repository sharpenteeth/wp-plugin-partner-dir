<?php
/**
 * Main plugin bootstrap.
 *
 * @package PartnerDirectory
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once PARTNER_DIRECTORY_PATH . 'includes/class-partner-cpt.php';
require_once PARTNER_DIRECTORY_PATH . 'includes/class-partner-meta.php';
require_once PARTNER_DIRECTORY_PATH . 'includes/class-partner-rest-api.php';
require_once PARTNER_DIRECTORY_PATH . 'includes/class-partner-block.php';
require_once PARTNER_DIRECTORY_PATH . 'includes/class-partner-helpers.php';

/**
 * Coordinates plugin components.
 */
class Partner_Directory {

	private Partner_CPT $cpt;
	private Partner_Meta $meta;
	private Partner_REST_API $rest_api;
	private Partner_Block $block;

	public function __construct() {
		$this->cpt      = new Partner_CPT();
		$this->meta       = new Partner_Meta();
		$this->rest_api   = new Partner_REST_API();
		$this->block      = new Partner_Block();
	}

	/**
	 * Register hooks for all components.
	 */
	public function init(): void {
		add_action( 'init', array( $this->cpt, 'register' ) );
		add_action( 'init', array( $this->meta, 'register' ) );
		add_action( 'rest_api_init', array( $this->rest_api, 'register_routes' ) );
		add_action( 'init', array( $this->block, 'register' ) );

		add_action( 'save_post_partner', array( $this->rest_api, 'flush_cache' ), 10, 1 );
		add_action( 'deleted_post', array( $this->rest_api, 'maybe_flush_cache_on_delete' ), 10, 1 );
	}

	/**
	 * Seed default categories and flush rewrite rules on activation.
	 */
	public function activate(): void {
		$this->cpt->register();
		$this->cpt->seed_default_categories();
		flush_rewrite_rules();
	}

	/**
	 * Flush rewrite rules on deactivation.
	 */
	public function deactivate(): void {
		flush_rewrite_rules();
	}
}
