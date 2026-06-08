<?php
/**
 * Gutenberg block registration.
 *
 * @package PartnerDirectory
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Partner Directory block and frontend assets.
 */
class Partner_Block {

	/**
	 * Register block type and editor script.
	 */
	public function register(): void {
		register_block_type(
			PARTNER_DIRECTORY_PATH . 'blocks/partner-directory',
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);

		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_data' ) );
	}

	/**
	 * Pass category options to the block editor script.
	 */
	public function enqueue_editor_data(): void {
		$categories = array_map(
			static function ( WP_Term $term ): array {
				return array(
					'name' => $term->name,
					'slug' => $term->slug,
				);
			},
			Partner_Helpers::get_categories()
		);

		wp_localize_script(
			'partner-directory-partners-editor-script',
			'partnerDirectoryBlockData',
			array(
				'categories' => $categories,
			)
		);
	}

	/**
	 * Server-side render for the partner directory block.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 */
	public function render_block( array $attributes ): string {
		$category = isset( $attributes['categoryFilter'] ) ? (string) $attributes['categoryFilter'] : '';
		$columns  = isset( $attributes['columns'] ) ? max( 1, min( 6, (int) $attributes['columns'] ) ) : 3;

		$posts = Partner_Helpers::get_partners( $category );

		if ( empty( $posts ) ) {
			return '<p class="partner-directory-empty">' . esc_html__( 'No partners found.', 'partner-directory' ) . '</p>';
		}

		ob_start();
		?>
		<div class="partner-directory" style="--partner-directory-columns: <?php echo esc_attr( (string) $columns ); ?>;">
			<ul class="partner-directory__grid">
				<?php foreach ( $posts as $post ) : ?>
					<?php
					$partner = Partner_Helpers::format_partner( $post );
					?>
					<li class="partner-directory__item">
						<?php if ( $partner['logo_url'] ) : ?>
							<div class="partner-directory__logo">
								<img src="<?php echo esc_url( $partner['logo_url'] ); ?>" alt="<?php echo esc_attr( $partner['name'] ); ?>" loading="lazy" />
							</div>
						<?php endif; ?>

						<div class="partner-directory__content">
							<?php if ( $partner['website_url'] ) : ?>
								<a class="partner-directory__name" href="<?php echo esc_url( $partner['website_url'] ); ?>" target="_blank" rel="noopener noreferrer">
									<?php echo esc_html( $partner['name'] ); ?>
								</a>
							<?php else : ?>
								<span class="partner-directory__name"><?php echo esc_html( $partner['name'] ); ?></span>
							<?php endif; ?>

							<?php if ( $partner['category'] ) : ?>
								<span class="partner-directory__category"><?php echo esc_html( $partner['category'] ); ?></span>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
