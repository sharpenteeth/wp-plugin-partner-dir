<?php
/**
 * Partner meta boxes and save handlers.
 *
 * @package PartnerDirectory
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI for partner logo and website URL fields.
 */
class Partner_Meta {

	public const META_LOGO_ID   = '_partner_logo_id';
	public const META_WEBSITE   = '_partner_website_url';
	public const NONCE_ACTION   = 'partner_directory_save_meta';
	public const NONCE_NAME     = 'partner_directory_meta_nonce';

	/**
	 * Register meta box and admin assets.
	 */
	public function register(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_partner', array( $this, 'save_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		register_post_meta(
			Partner_CPT::POST_TYPE,
			self::META_LOGO_ID,
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => array( $this, 'can_edit_partner_meta' ),
			)
		);

		register_post_meta(
			Partner_CPT::POST_TYPE,
			self::META_WEBSITE,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'esc_url_raw',
				'auth_callback'     => array( $this, 'can_edit_partner_meta' ),
			)
		);
	}

	/**
	 * Check whether the current user may edit partner meta.
	 *
	 * @param bool   $allowed Current allowed state.
	 * @param string $meta_key Meta key being edited.
	 * @param int    $post_id Post ID.
	 */
	public function can_edit_partner_meta( bool $allowed, string $meta_key, int $post_id ): bool {
		unset( $allowed, $meta_key );

		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Register the partner details meta box.
	 */
	public function add_meta_boxes(): void {
		add_meta_box(
			'partner_directory_details',
			__( 'Partner Details', 'partner-directory' ),
			array( $this, 'render_meta_box' ),
			Partner_CPT::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Enqueue media uploader script on partner edit screens.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || Partner_CPT::POST_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style(
			'partner-directory-admin',
			PARTNER_DIRECTORY_URL . 'assets/css/admin.css',
			array(),
			PARTNER_DIRECTORY_VERSION
		);
		wp_enqueue_script(
			'partner-directory-admin',
			PARTNER_DIRECTORY_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			PARTNER_DIRECTORY_VERSION,
			true
		);
	}

	/**
	 * Render logo and website URL fields.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public function render_meta_box( WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$logo_id      = (int) get_post_meta( $post->ID, self::META_LOGO_ID, true );
		$website_url  = (string) get_post_meta( $post->ID, self::META_WEBSITE, true );
		$logo_url     = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
		?>
		<div class="partner-directory-meta">
			<p>
				<label for="partner_website_url"><strong><?php esc_html_e( 'Website URL', 'partner-directory' ); ?></strong></label><br />
				<input
					type="url"
					id="partner_website_url"
					name="partner_website_url"
					value="<?php echo esc_url( $website_url ); ?>"
					class="widefat"
					placeholder="https://example.org"
				/>
			</p>

			<p>
				<strong><?php esc_html_e( 'Logo', 'partner-directory' ); ?></strong>
			</p>
			<div class="partner-directory-logo-preview">
				<?php if ( $logo_url ) : ?>
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="" />
				<?php endif; ?>
			</div>
			<input type="hidden" id="partner_logo_id" name="partner_logo_id" value="<?php echo esc_attr( (string) $logo_id ); ?>" />
			<p>
				<button type="button" class="button" id="partner_logo_upload">
					<?php esc_html_e( 'Select Logo', 'partner-directory' ); ?>
				</button>
				<button type="button" class="button" id="partner_logo_remove" <?php disabled( ! $logo_id ); ?>>
					<?php esc_html_e( 'Remove Logo', 'partner-directory' ); ?>
				</button>
			</p>
			<p class="description">
				<?php esc_html_e( 'Assign a category using the Partner Categories box on the right.', 'partner-directory' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Validate and persist partner meta on save.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post Post object.
	 */
	public function save_meta( int $post_id, WP_Post $post ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ),
			self::NONCE_ACTION
		) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( Partner_CPT::POST_TYPE !== $post->post_type ) {
			return;
		}

		$logo_id = isset( $_POST['partner_logo_id'] ) ? absint( wp_unslash( $_POST['partner_logo_id'] ) ) : 0;
		if ( $logo_id > 0 && 'attachment' !== get_post_type( $logo_id ) ) {
			$logo_id = 0;
		}

		$website_url = isset( $_POST['partner_website_url'] )
			? esc_url_raw( wp_unslash( $_POST['partner_website_url'] ) )
			: '';

		update_post_meta( $post_id, self::META_LOGO_ID, $logo_id );
		update_post_meta( $post_id, self::META_WEBSITE, $website_url );
	}
}
