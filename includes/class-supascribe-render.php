<?php
/**
 * Front-end rendering.
 *
 * Widgets render as empty placeholder elements that the Supascribe loader
 * script fills in. The loader is enqueued only on pages that contain a
 * widget, in the footer, with the async strategy: it never blocks rendering.
 *
 * @package Supascribe
 */

defined( 'ABSPATH' ) || exit;

/**
 * Widget markup, loader enqueueing and site-wide popup output.
 */
class Supascribe_Render {

	const TYPES = array( 'subscribe', 'feed', 'popup' );

	/**
	 * Popup widget ids to print once before </body>.
	 *
	 * @var string[]
	 */
	private static $footer_popups = array();

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'wp', array( __CLASS__, 'maybe_queue_sitewide_popup' ) );
		add_action( 'wp_footer', array( __CLASS__, 'print_footer_popups' ), 5 );
	}

	/**
	 * Sanitize a widget id (numeric gid or dashboard id).
	 *
	 * @param mixed $id Raw id.
	 * @return string
	 */
	public static function clean_id( $id ) {
		return substr( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $id ), 0, 64 );
	}

	/**
	 * Resolve a block or shortcode id to the loader's public id and type.
	 *
	 * @param string $id            Widget id as saved.
	 * @param string $expected_type Type the block expects, or empty for any.
	 * @return array{gid:string,type:string,widget:array|null}
	 */
	public static function resolve( $id, $expected_type = '' ) {
		$id     = self::clean_id( $id );
		$widget = Supascribe_API::find_widget( $id );
		$gid    = $widget && isset( $widget['gid'] ) ? (string) $widget['gid'] : $id;
		$type   = $widget && isset( $widget['type'] ) ? (string) $widget['type'] : $expected_type;
		return array(
			'gid'    => self::clean_id( $gid ),
			'type'   => in_array( $type, self::TYPES, true ) ? $type : '',
			'widget' => $widget,
		);
	}

	/**
	 * Enqueue the loader for the connected account. Safe to call repeatedly.
	 *
	 * @return bool Whether the loader is (now) enqueued.
	 */
	public static function enqueue_loader() {
		$user_id = Supascribe_Connection::user_id();
		if ( '' === $user_id ) {
			return false;
		}
		if ( ! wp_script_is( 'supascribe-loader', 'enqueued' ) ) {
			wp_enqueue_script(
				'supascribe-loader',
				Supascribe_Plugin::loader_base_url() . '/' . rawurlencode( $user_id ) . '.js',
				array(),
				SUPASCRIBE_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'async',
				)
			);
		}
		return true;
	}

	/**
	 * Placeholder element for an inline widget (subscribe form or feed).
	 *
	 * @param string $id            Widget id.
	 * @param string $expected_type subscribe|feed|popup or empty.
	 * @param string $wrapper_attrs Extra attributes from get_block_wrapper_attributes().
	 * @param string $align         left, center or right. Subscribe forms only.
	 * @return string HTML.
	 */
	public static function widget( $id, $expected_type = '', $wrapper_attrs = '', $align = '' ) {
		if ( ! Supascribe_Connection::is_connected() ) {
			return self::editor_note( __( 'Connect Supascribe to show this widget.', 'embeds-for-substack' ) );
		}
		$r = self::resolve( $id, $expected_type );
		if ( '' === $r['gid'] ) {
			return self::editor_note( __( 'Choose a Supascribe widget for this block.', 'embeds-for-substack' ) );
		}

		// Popups live before </body> so they overlay the whole page. The block
		// still leaves a hidden anchor: WordPress 6.9+ drops scripts enqueued by
		// a block whose output is empty, which would stop the popup loading.
		if ( 'popup' === $r['type'] ) {
			self::queue_popup( $r['gid'] );
			return '<span class="supascribe-popup-anchor" data-supascribe-popup-for="' . esc_attr( $r['gid'] ) . '" hidden></span>' . self::draft_note( $r['widget'] );
		}

		self::enqueue_loader();

		$attrs = sprintf(
			// data-supascribe-isolate: the widget guards its styles against the theme.
			'data-supascribe-embed-id="%s" data-supascribe-isolate%s',
			esc_attr( $r['gid'] ),
			$r['type'] ? ' data-supascribe-' . esc_attr( $r['type'] ) : ''
		);

		// The form is an inline box, so its container becomes a column that
		// lines it up. Inline so it also works for shortcodes in page builders.
		$align_css = array(
			'center' => 'center',
			'right'  => 'flex-end',
		);
		if ( 'subscribe' === $r['type'] && isset( $align_css[ $align ] ) ) {
			$attrs .= ' style="display:flex;flex-direction:column;align-items:' . $align_css[ $align ] . '"';
		}

		$class = 'supascribe-widget supascribe-widget--' . ( $r['type'] ? $r['type'] : 'generic' );
		if ( $wrapper_attrs ) {
			$html = sprintf( '<div %s><div class="%s" %s></div></div>', $wrapper_attrs, esc_attr( $class ), $attrs );
		} else {
			$html = sprintf( '<div class="%s" %s></div>', esc_attr( $class ), $attrs );
		}

		return $html . self::draft_note( $r['widget'] );
	}

	/**
	 * Button that opens a popup. The popup itself is printed in the footer.
	 *
	 * @param string $id            Popup widget id.
	 * @param string $text          Button label.
	 * @param string $button_attrs  Attributes for the <button> (already escaped).
	 * @param string $wrapper_attrs Attributes for the wrapper (already escaped).
	 * @return string HTML.
	 */
	public static function button( $id, $text, $button_attrs = '', $wrapper_attrs = '' ) {
		if ( ! Supascribe_Connection::is_connected() ) {
			return self::editor_note( __( 'Connect Supascribe to show this button.', 'embeds-for-substack' ) );
		}
		$r = self::resolve( $id, 'popup' );
		if ( '' === $r['gid'] ) {
			return self::editor_note( __( 'Choose the popup this button opens.', 'embeds-for-substack' ) );
		}
		self::queue_popup( $r['gid'] );

		$text = '' !== trim( wp_strip_all_tags( $text ) ) ? $text : __( 'Subscribe', 'embeds-for-substack' );
		$html = sprintf(
			'<button type="button" %s data-supascribe-popup-trigger="%s">%s</button>',
			$button_attrs ? $button_attrs : 'class="wp-element-button supascribe-button"',
			esc_attr( $r['gid'] ),
			wp_kses( $text, array( 'br' => array() ) )
		);
		$html = sprintf( '<div %s>%s</div>', $wrapper_attrs ? $wrapper_attrs : 'class="supascribe-button-wrap"', $html );

		$note = self::draft_note( $r['widget'] );
		if ( $r['widget'] && isset( $r['widget']['trigger'] ) && 'click' !== $r['widget']['trigger'] ) {
			$note .= self::editor_note( __( 'This popup opens on its own timer. Set its trigger to "On click" in Supascribe so this button opens it.', 'embeds-for-substack' ) );
		}
		return $html . $note;
	}

	/**
	 * Queue a popup container for the footer.
	 *
	 * @param string $gid Public widget id.
	 */
	public static function queue_popup( $gid ) {
		$gid = self::clean_id( $gid );
		if ( '' !== $gid && ! in_array( $gid, self::$footer_popups, true ) ) {
			self::$footer_popups[] = $gid;
		}
		self::enqueue_loader();
	}

	/**
	 * Decide whether the site-wide popup applies to this request.
	 */
	public static function maybe_queue_sitewide_popup() {
		if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$s = Supascribe_Settings::get();
		if ( empty( $s['popup_enabled'] ) || '' === $s['popup_widget'] || ! Supascribe_Connection::is_connected() ) {
			return;
		}
		if ( ! empty( $s['popup_hide_for_logged_in'] ) && is_user_logged_in() ) {
			return;
		}

		$excluded = wp_parse_id_list( $s['popup_exclude'] );
		if ( $excluded && is_singular() && in_array( get_queried_object_id(), $excluded, true ) ) {
			return;
		}

		switch ( $s['popup_show_on'] ) {
			case 'posts':
				$show = is_singular( 'post' );
				break;
			case 'pages':
				$show = is_page();
				break;
			case 'home':
				$show = is_front_page();
				break;
			default:
				$show = true;
		}

		/**
		 * Filters whether the site-wide Supascribe popup shows on this request.
		 *
		 * @param bool  $show     Whether to show the popup.
		 * @param array $settings Plugin settings.
		 */
		if ( apply_filters( 'supascribe_show_sitewide_popup', $show, $s ) ) {
			$r = self::resolve( $s['popup_widget'], 'popup' );
			self::queue_popup( $r['gid'] );
		}
	}

	/**
	 * Tags and attributes our widget, button and note markup uses.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		$common = array(
			'class'       => true,
			'id'          => true,
			'style'       => true,
			'hidden'      => true,
			'aria-label'  => true,
			'aria-hidden' => true,
			'data-*'      => true,
		);
		return array(
			'div'    => $common,
			'span'   => $common,
			'p'      => $common,
			'em'     => array(),
			'br'     => array(),
			'button' => array_merge( $common, array( 'type' => true ) ),
		);
	}

	/**
	 * Turn the CSS display property on or off for wp_kses() style attributes.
	 *
	 * The widget and button layout uses display, which WordPress before 7.0
	 * drops from inline styles. Block renders switch it on just around their
	 * wp_kses() call, then off again.
	 *
	 * @param bool $on Whether to allow it.
	 */
	public static function allow_layout_css( $on ) {
		if ( $on ) {
			add_filter( 'safe_style_css', array( __CLASS__, 'allow_display' ) );
		} else {
			remove_filter( 'safe_style_css', array( __CLASS__, 'allow_display' ) );
		}
	}

	/**
	 * Allow the display property while our markup is escaped.
	 *
	 * @param string[] $props Allowed CSS properties.
	 * @return string[]
	 */
	public static function allow_display( $props ) {
		$props[] = 'display';
		return $props;
	}

	/**
	 * Print queued popup containers.
	 */
	public static function print_footer_popups() {
		foreach ( self::$footer_popups as $gid ) {
			printf(
				'<div class="supascribe-popup" data-supascribe-embed-id="%s" data-supascribe-isolate data-supascribe-popup></div>' . "\n",
				esc_attr( $gid )
			);
		}
	}

	/**
	 * Small note visible only to people who can edit content.
	 *
	 * @param string $message Text.
	 * @return string
	 */
	public static function editor_note( $message ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}
		return sprintf(
			'<p class="supascribe-editor-note" style="font-size:13px;padding:8px 12px;border-left:4px solid #dba617;background:#fcf9e8;color:#1e1e1e;">%s <em>%s</em></p>',
			esc_html( $message ),
			esc_html__( '(Only editors see this.)', 'embeds-for-substack' )
		);
	}

	/**
	 * Note for editors when a widget is not published yet.
	 *
	 * @param array|null $widget Cached widget data.
	 * @return string
	 */
	private static function draft_note( $widget ) {
		if ( $widget && empty( $widget['live'] ) ) {
			return self::editor_note( __( 'This Supascribe widget is not published yet, so visitors do not see it. Publish it in Supascribe.', 'embeds-for-substack' ) );
		}
		return '';
	}
}
