<?php
/**
 * Block registration.
 *
 * Every block is dynamic (render.php) so markup always reflects the current
 * connection, and so changes on Supascribe never require re-saving posts.
 *
 * @package Supascribe
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Supascribe blocks and block pattern.
 */
class Supascribe_Blocks {

	const BLOCKS = array( 'subscribe', 'feed', 'popup', 'button' );

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_blocks' ) );
		add_action( 'init', array( __CLASS__, 'register_patterns' ) );
		add_filter( 'block_categories_all', array( __CLASS__, 'category' ) );
	}

	/**
	 * A "Supascribe" section in the block inserter.
	 *
	 * @param array[] $categories Block categories.
	 * @return array[]
	 */
	public static function category( $categories ) {
		array_unshift(
			$categories,
			array(
				'slug'  => 'supascribe',
				'title' => __( 'Supascribe', 'embeds-for-substack' ),
				'icon'  => null,
			)
		);
		return $categories;
	}

	/**
	 * Register blocks from their compiled block.json.
	 */
	public static function register_blocks() {
		foreach ( self::BLOCKS as $name ) {
			$dir = SUPASCRIBE_DIR . 'build/blocks/' . $name;
			if ( ! file_exists( $dir . '/block.json' ) ) {
				continue;
			}
			$block = register_block_type( $dir );
			if ( $block && ! empty( $block->editor_script_handles ) ) {
				foreach ( $block->editor_script_handles as $handle ) {
					wp_set_script_translations( $handle, 'embeds-for-substack', SUPASCRIBE_DIR . 'languages' );
				}
			}
		}
	}

	/**
	 * A ready-made "newsletter signup" section people can drop in.
	 */
	public static function register_patterns() {
		if ( ! function_exists( 'register_block_pattern' ) ) {
			return;
		}
		register_block_pattern_category(
			'supascribe',
			array( 'label' => __( 'Supascribe', 'embeds-for-substack' ) )
		);
		register_block_pattern(
			'supascribe/newsletter-signup',
			array(
				'title'       => __( 'Newsletter signup', 'embeds-for-substack' ),
				'description' => __( 'A heading, a short pitch and a Supascribe subscribe form.', 'embeds-for-substack' ),
				'categories'  => array( 'supascribe', 'call-to-action' ),
				'keywords'    => array( 'newsletter', 'substack', 'subscribe', 'email' ),
				'content'     => '<!-- wp:group {"layout":{"type":"constrained","contentSize":"560px"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}}} -->'
					. '<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">'
					. '<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">' . esc_html__( 'Get the newsletter', 'embeds-for-substack' ) . '</h2><!-- /wp:heading -->'
					. '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">' . esc_html__( 'New posts straight to your inbox. No spam, unsubscribe any time.', 'embeds-for-substack' ) . '</p><!-- /wp:paragraph -->'
					. '<!-- wp:supascribe/subscribe /-->'
					. '</div><!-- /wp:group -->',
			)
		);
	}
}
