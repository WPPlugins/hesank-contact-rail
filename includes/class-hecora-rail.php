<?php
/**
 * Side rail renderer.
 *
 * Deliberately standalone: no dependency on the live chat plugin, no shared
 * options, no shared assets. The only contact between the two is the public
 * #chatdesk link and window.Chatdesk.open().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HECORA_Rail {

	const OPTION = 'hecora_rail_config';

	/**
	 * Register hooks. A guard constant keeps a second copy (for example a future
	 * module inside the chat plugin) from printing the rail twice.
	 */
	public static function init() {
		if ( defined( 'HECORA_RAIL_LOADED' ) ) {
			return;
		}
		define( 'HECORA_RAIL_LOADED', true );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		// Must run before wp_print_footer_scripts (priority 20), otherwise the
		// markup is printed after rail.js and the script finds nothing to bind.
		add_action( 'wp_footer', array( __CLASS__, 'render' ), 5 );

		foreach ( array( 'litespeed_optimize_js_excludes', 'litespeed_optm_js_defer_exc', 'litespeed_optm_gm_js_exc' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'ls_js' ) );
		}
		add_filter( 'litespeed_optimize_css_excludes', array( __CLASS__, 'ls_css' ) );

		if ( is_admin() ) {
			require_once HECORA_PATH . 'includes/class-hecora-admin.php';
			HECORA_Admin::init();
		}
	}

	/**
	 * Factory defaults. The settings page stores its own copy in the option, so
	 * this array stays as the starting point and as the reset target.
	 */
	public static function defaults() {
		return array(
			'position'    => 'right',
			'offset_x'    => 24,
			'anchor'      => 'center',
			'offset_y'    => 24,
			'width'       => 78,
			'style'       => 'line',
			'lang'        => 'auto',
			'mobile'      => 'bubble',
			'collapsible' => true,
			'collapse_icon'  => 'chevron',
			'collapse_image' => '',
			'collapse_svg'   => '',
			'collapse_style' => 'light',
			'collapse_shape' => 'circle',
			'collapse_color' => '#1972F5',
			'items'       => array(
				array(
					'on'         => true,
					'type'       => 'chat',
					'icon'       => 'chat',
					'label'      => array( 'zh' => '在线沟通', 'en' => 'Live chat' ),
					'url'        => '',
					'new_tab'    => false,
					'qr'         => '',
					'color'      => '#1972F5',
					'sep_before' => false,
				),
				array(
					'on'         => true,
					'type'       => 'link',
					'icon'       => 'quote',
					'label'      => array( 'zh' => '获取报价', 'en' => 'Get quote' ),
					'url'        => '/quote/',
					'new_tab'    => false,
					'qr'         => '',
					'color'      => '#2B7DE9',
					'sep_before' => false,
				),
				array(
					'on'         => true,
					'type'       => 'link',
					'icon'       => 'wa',
					'label'      => array( 'zh' => 'WhatsApp', 'en' => 'WhatsApp' ),
					'url'        => 'https://wa.me/8613800000000',
					'new_tab'    => true,
					'qr'         => '',
					'color'      => '#25D366',
					'sep_before' => true,
				),
				array(
					'on'         => true,
					'type'       => 'link',
					'icon'       => 'mail',
					'label'      => array( 'zh' => '邮件', 'en' => 'Email' ),
					'url'        => 'mailto:sales@hesank.com',
					'new_tab'    => false,
					'qr'         => '',
					'color'      => '#F0435F',
					'sep_before' => false,
				),
				array(
					'on'         => true,
					'type'       => 'qr',
					'icon'       => 'wechat',
					'label'      => array( 'zh' => '微信', 'en' => 'WeChat' ),
					'url'        => '',
					'new_tab'    => false,
					'qr'         => '',
					'color'      => '#07C160',
					'sep_before' => false,
				),
			),
		);
	}

	/**
	 * Saved option wins over the defaults, so the settings page is authoritative.
	 */
	public static function config() {
		$defaults = self::defaults();
		$saved    = get_option( self::OPTION, array() );
		$config   = is_array( $saved ) ? array_merge( $defaults, $saved ) : $defaults;

		if ( empty( $config['items'] ) || ! is_array( $config['items'] ) ) {
			$config['items'] = $defaults['items'];
		}

		return apply_filters( 'hecora_config', $config );
	}

	public static function icons_list() {
		return array(
			'chat'   => 'Chat bubble',
			'quote'  => 'Document / quote',
			'wa'     => 'WhatsApp',
			'mail'   => 'Envelope',
			'wechat' => 'WeChat',
			'phone'  => 'Phone',
			'link'   => 'Chain link',
		);
	}

	/**
	 * Presets for the collapsed button. Kept separate from icons_list(): these
	 * have to read well at 20px on a filled circle, which the rail icons do not.
	 */
	public static function collapse_icons() {
		$stroke = 'fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"';

		return array(
			'chevron' => array(
				'label' => '向上箭头',
				'svg'   => '<svg viewBox="0 0 24 24" ' . $stroke . ' aria-hidden="true" focusable="false"><path d="m6.5 14.5 5.5-5.5 5.5 5.5"/></svg>',
			),
			'bubble' => array(
				'label' => '实心气泡',
				'svg'   => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5.4 4.6h13.2a2.6 2.6 0 0 1 2.6 2.6v7a2.6 2.6 0 0 1-2.6 2.6h-6.5l-4.4 3.4v-3.4H5.4a2.6 2.6 0 0 1-2.6-2.6v-7a2.6 2.6 0 0 1 2.6-2.6Z" fill="currentColor"/></svg>',
			),
			'lines'  => array(
				'label' => '气泡加横线',
				'svg'   => '<svg viewBox="0 0 24 24" ' . $stroke . ' aria-hidden="true" focusable="false"><path d="M4.8 4.8h14.4a1.9 1.9 0 0 1 1.9 1.9v8.1a1.9 1.9 0 0 1-1.9 1.9h-7.9L6.4 20.3v-3.6H4.8a1.9 1.9 0 0 1-1.9-1.9V6.7a1.9 1.9 0 0 1 1.9-1.9Z"/><path d="M8.2 9.4h7.6M8.2 12.1h7.6M8.2 14.8h4.6"/></svg>',
			),
			'dots'   => array(
				'label' => '气泡加三点',
				'svg'   => '<svg viewBox="0 0 24 24" ' . $stroke . ' aria-hidden="true" focusable="false"><path d="M4.8 4.8h14.4a1.9 1.9 0 0 1 1.9 1.9v8.1a1.9 1.9 0 0 1-1.9 1.9h-7.9L6.4 20.3v-3.6H4.8a1.9 1.9 0 0 1-1.9-1.9V6.7a1.9 1.9 0 0 1 1.9-1.9Z"/><circle cx="8.6" cy="10.8" r=".95" fill="currentColor" stroke="none"/><circle cx="12" cy="10.8" r=".95" fill="currentColor" stroke="none"/><circle cx="15.4" cy="10.8" r=".95" fill="currentColor" stroke="none"/></svg>',
			),
			'headset' => array(
				'label' => '客服耳机',
				'svg'   => '<svg viewBox="0 0 24 24" ' . $stroke . ' aria-hidden="true" focusable="false"><path d="M4.6 14.4v-2.6a7.4 7.4 0 0 1 14.8 0v2.6"/><rect x="2.9" y="13.2" width="3.9" height="6" rx="1.9" fill="currentColor" stroke="none"/><rect x="17.2" y="13.2" width="3.9" height="6" rx="1.9" fill="currentColor" stroke="none"/><path d="M19.1 19.2v.5a2.3 2.3 0 0 1-2.3 2.3h-3.1"/></svg>',
			),
			'whatsapp' => array(
				'label' => 'WhatsApp',
				'svg'   => '<svg viewBox="0 0 24 24" ' . $stroke . ' aria-hidden="true" focusable="false"><path d="M12 3.3a8.7 8.7 0 0 0-7.4 13.2L3.3 20.7l4.4-1.2A8.7 8.7 0 1 0 12 3.3Z"/><path d="M8.9 8.4c.2-.4.4-.5.7-.5h.5c.2 0 .3.1.4.4l.6 1.4c.1.3 0 .5-.1.6l-.4.5c-.2.2-.2.3 0 .6.4.7 1.1 1.3 1.8 1.7.3.1.4.1.6-.1l.5-.5c.2-.2.3-.2.5-.1l1.4.6c.3.1.4.3.4.5 0 .8-.4 1.5-1.1 1.8-1.4.5-3.4-.3-4.8-1.7-1.2-1.2-1.9-2.7-1.8-3.9 0-.4.1-.7.3-1Z"/></svg>',
			),
			'wechat' => array(
				'label' => '微信',
				'svg'   => '<svg viewBox="0 0 24 24" ' . $stroke . ' aria-hidden="true" focusable="false"><path d="M9.9 4.9c-3.3 0-6 2.1-6 4.6 0 1.4.8 2.7 2 3.6l-.5 1.8 2.1-.9c.7.2 1.5.3 2.4.3"/><path d="M15.7 9.6c2.5.2 4.3 1.9 4.3 3.9 0 1.2-.6 2.3-1.7 3l.5 1.6-1.8-.8c-.5.1-1.1.2-1.6.2-2.3 0-4.2-1.3-4.6-3"/><circle cx="7.8" cy="8.8" r=".85" fill="currentColor" stroke="none"/><circle cx="12" cy="8.8" r=".85" fill="currentColor" stroke="none"/></svg>',
			),
			'mail'   => array(
				'label' => '信封',
				'svg'   => '<svg viewBox="0 0 24 24" ' . $stroke . ' aria-hidden="true" focusable="false"><rect x="2.8" y="5.6" width="18.4" height="12.8" rx="2.2"/><path d="m3.8 7.2 8.2 5.9 8.2-5.9"/></svg>',
			),
			'phone'  => array(
				'label' => '电话',
				'svg'   => '<svg viewBox="0 0 24 24" ' . $stroke . ' aria-hidden="true" focusable="false"><path d="M6.4 3.6h3l1.5 3.8-2 1.4a12 12 0 0 0 6.3 6.3l1.4-2 3.8 1.5v3a2 2 0 0 1-2.2 2A16.6 16.6 0 0 1 4.4 5.8a2 2 0 0 1 2-2.2Z"/></svg>',
			),
			'image'  => array(
				'label' => '自定义图片',
				'svg'   => '',
			),
		);
	}

	public static function assets() {
		if ( is_admin() ) {
			return;
		}
		$config = self::config();
		if ( empty( $config['items'] ) ) {
			return;
		}

		wp_enqueue_style( 'hecora-rail', HECORA_URL . 'assets/rail.css', array(), HECORA_VERSION );
		wp_enqueue_script( 'hecora-rail', HECORA_URL . 'assets/rail.js', array(), HECORA_VERSION, true );
	}

	public static function ls_js( $list ) {
		if ( ! is_array( $list ) ) {
			return $list;
		}
		$list[] = 'rail.js';
		return $list;
	}

	public static function ls_css( $list ) {
		if ( ! is_array( $list ) ) {
			return $list;
		}
		$list[] = 'rail.css';
		return $list;
	}

	private static function lang( $mode ) {
		if ( 'zh' === $mode || 'en' === $mode ) {
			return $mode;
		}
		$locale = function_exists( 'get_locale' ) ? get_locale() : 'en_US';
		return 0 === strpos( $locale, 'zh' ) ? 'zh' : 'en';
	}

	private static function label( $item, $lang ) {
		if ( isset( $item['label'][ $lang ] ) && '' !== $item['label'][ $lang ] ) {
			return $item['label'][ $lang ];
		}
		if ( isset( $item['label']['en'] ) ) {
			return $item['label']['en'];
		}
		return '';
	}

	/**
	 * Allowlist sanitiser for pasted SVG.
	 *
	 * The markup is parsed with DOMDocument and rebuilt node by node: only
	 * known drawing elements and attributes survive, everything else is
	 * removed. Parsing (rather than regex stripping) is what closes the
	 * obfuscation holes of the previous version — an event handler written
	 * as <svg /onload=alert(1)> or with stray whitespace is either a parse
	 * error (rejected outright) or a plain attribute node named "onload",
	 * which the allowlist drops like any other unknown attribute.
	 *
	 * Specifically removed:
	 * - any element outside the allowlist (script, foreignObject, iframe,
	 *   image, animate/set and friends lose their whole subtree; harmless
	 *   unknown wrappers are unwrapped so their drawing children survive)
	 * - every on* event attribute, in any spelling or case
	 * - href / xlink:href values that are not internal "#id" references,
	 *   which kills javascript: and data: URIs and external references
	 * - url(...) paint references that are not internal "#id" references
	 * - the style attribute (can smuggle url()/expression() payloads)
	 *
	 * Fails closed: unparseable input, a DOCTYPE/ENTITY (XXE), a missing
	 * DOM extension, or a document whose root is not <svg> all return ''.
	 */
	public static function clean_svg( $svg ) {
		$svg = trim( (string) $svg );
		if ( '' === $svg || false === stripos( $svg, '<svg' ) ) {
			return '';
		}

		if ( ! class_exists( 'DOMDocument' ) ) {
			return '';
		}

		// Only the outermost <svg>...</svg> is considered; anything pasted
		// around it is discarded, and DTD constructs are refused (XXE).
		$start = stripos( $svg, '<svg' );
		$end   = strripos( $svg, '</svg>' );
		if ( false === $start || false === $end || $end < $start ) {
			return '';
		}
		$svg = substr( $svg, $start, $end + 6 - $start );
		if ( preg_match( '/<!\s*(?:DOCTYPE|ENTITY)/i', $svg ) ) {
			return '';
		}

		$previous = libxml_use_internal_errors( true );
		$doc      = new DOMDocument();
		$loaded   = $doc->loadXML( $svg, LIBXML_NONET | LIBXML_COMPACT );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		if ( ! $loaded || ! $doc->documentElement || 'svg' !== strtolower( $doc->documentElement->nodeName ) ) {
			return '';
		}

		self::sanitize_svg_node( $doc->documentElement );

		$out = $doc->saveXML( $doc->documentElement );
		return is_string( $out ) ? trim( $out ) : '';
	}

	/**
	 * Elements allowed in a pasted SVG. Anything else is removed.
	 */
	private static function svg_allowed_elements() {
		return array(
			'svg'            => true,
			'g'              => true,
			'defs'           => true,
			'symbol'         => true,
			'path'           => true,
			'circle'         => true,
			'ellipse'        => true,
			'rect'           => true,
			'line'           => true,
			'polyline'       => true,
			'polygon'        => true,
			'title'          => true,
			'desc'           => true,
			'use'            => true,
			'clippath'       => true,
			'lineargradient' => true,
			'radialgradient' => true,
			'stop'           => true,
		);
	}

	/**
	 * Disallowed elements whose subtree must go with them: unwrapping these
	 * would keep active content (scripts, embedded HTML, SMIL animation with
	 * event triggers, external images) alive.
	 */
	private static function svg_drop_subtree_elements() {
		return array(
			'script'        => true,
			'style'         => true,
			'foreignobject' => true,
			'iframe'        => true,
			'object'        => true,
			'embed'         => true,
			'image'         => true,
			'audio'         => true,
			'video'         => true,
			'animate'       => true,
			'animatetransform' => true,
			'animatemotion' => true,
			'set'           => true,
			'handler'       => true,
		);
	}

	/**
	 * Attributes allowed on any kept element (geometry/presentation only).
	 * Per-element additions live in svg_allowed_attributes().
	 */
	private static function svg_common_attributes() {
		return array(
			'id'                => true,
			'class'             => true,
			'transform'         => true,
			'opacity'           => true,
			'fill'              => true,
			'fill-opacity'      => true,
			'fill-rule'         => true,
			'stroke'            => true,
			'stroke-width'      => true,
			'stroke-opacity'    => true,
			'stroke-linecap'    => true,
			'stroke-linejoin'   => true,
			'stroke-dasharray'  => true,
			'stroke-dashoffset' => true,
			'stroke-miterlimit' => true,
			'color'             => true,
			'visibility'        => true,
			'clip-rule'         => true,
			'clip-path'         => true,
			'aria-hidden'       => true,
			'focusable'         => true,
		);
	}

	private static function svg_allowed_attributes( $element ) {
		$map = array(
			'svg'            => array( 'viewbox', 'width', 'height', 'preserveaspectratio', 'xmlns', 'xmlns:xlink', 'version' ),
			'path'           => array( 'd', 'pathlength' ),
			'circle'         => array( 'cx', 'cy', 'r' ),
			'ellipse'        => array( 'cx', 'cy', 'rx', 'ry' ),
			'rect'           => array( 'x', 'y', 'width', 'height', 'rx', 'ry' ),
			'line'           => array( 'x1', 'y1', 'x2', 'y2' ),
			'polyline'       => array( 'points' ),
			'polygon'        => array( 'points' ),
			'use'            => array( 'x', 'y', 'width', 'height', 'href', 'xlink:href' ),
			'clippath'       => array( 'clippathunits' ),
			'lineargradient' => array( 'x1', 'y1', 'x2', 'y2', 'gradientunits', 'gradienttransform', 'spreadmethod', 'href', 'xlink:href' ),
			'radialgradient' => array( 'cx', 'cy', 'r', 'fx', 'fy', 'fr', 'gradientunits', 'gradienttransform', 'spreadmethod', 'href', 'xlink:href' ),
			'stop'           => array( 'offset', 'stop-color', 'stop-opacity' ),
			'symbol'         => array( 'viewbox', 'preserveaspectratio' ),
		);
		return isset( $map[ $element ] ) ? $map[ $element ] : array();
	}

	/**
	 * Recursively rebuild one node: filter its attributes, then walk its
	 * children, removing or unwrapping disallowed elements.
	 */
	private static function sanitize_svg_node( DOMElement $node ) {
		$allowed_elements = self::svg_allowed_elements();
		$drop_subtree     = self::svg_drop_subtree_elements();

		self::sanitize_svg_attributes( $node );

		$child = $node->firstChild;
		while ( $child ) {
			$next = $child->nextSibling;

			if ( XML_ELEMENT_NODE === $child->nodeType ) {
				$name = strtolower( $child->nodeName );
				if ( ! isset( $allowed_elements[ $name ] ) ) {
					if ( isset( $drop_subtree[ $name ] ) ) {
						$node->removeChild( $child );
					} else {
						// Harmless unknown wrapper (switch, metadata, a, ...):
						// sanitise and keep its children, drop the wrapper —
						// the same net effect strip_tags() used to have.
						self::sanitize_svg_node( $child );
						while ( $child->firstChild ) {
							$node->insertBefore( $child->firstChild, $child );
						}
						$node->removeChild( $child );
					}
					$child = $next;
					continue;
				}
				self::sanitize_svg_node( $child );
			} elseif ( XML_TEXT_NODE !== $child->nodeType && XML_CDATA_SECTION_NODE !== $child->nodeType ) {
				// Comments, processing instructions and anything else goes.
				$node->removeChild( $child );
			}

			$child = $next;
		}
	}

	private static function sanitize_svg_attributes( DOMElement $node ) {
		$element = strtolower( $node->nodeName );
		$allowed = self::svg_common_attributes();
		foreach ( self::svg_allowed_attributes( $element ) as $attr ) {
			$allowed[ $attr ] = true;
		}

		$remove = array();
		foreach ( $node->attributes as $attr ) {
			$name  = strtolower( $attr->nodeName );
			$value = trim( $attr->nodeValue );

			// Event handlers are never on the allowlist, but name them
			// explicitly so no spelling of one can slip through.
			if ( 0 === strpos( $name, 'on' ) || ! isset( $allowed[ $name ] ) ) {
				$remove[] = $attr->nodeName;
				continue;
			}

			// References: only internal "#id" fragments, for both plain
			// href-style attributes and url(...) paint/clip references.
			if ( 'href' === $name || 'xlink:href' === $name ) {
				if ( ! preg_match( '/^#[A-Za-z][A-Za-z0-9_:\-.]*$/', $value ) ) {
					$remove[] = $attr->nodeName;
				}
				continue;
			}
			if ( false !== stripos( $value, 'url(' ) && ! preg_match( '/^url\(\s*#[A-Za-z][A-Za-z0-9_:\-.]*\s*\)$/i', $value ) ) {
				$remove[] = $attr->nodeName;
				continue;
			}

			// Belt and braces: no scriptable or external URI schemes in any
			// surviving attribute value, however obfuscated.
			$squashed = strtolower( preg_replace( '/[\s\x00-\x20]+/', '', $value ) );
			if ( false !== strpos( $squashed, 'javascript:' )
				|| false !== strpos( $squashed, 'data:' )
				|| false !== strpos( $squashed, 'vbscript:' )
				|| false !== strpos( $squashed, 'expression(' ) ) {
				$remove[] = $attr->nodeName;
			}
		}

		foreach ( $remove as $name ) {
			$node->removeAttribute( $name );
		}
	}

	private static function icons() {
		return array(
			'chat'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4.4 5.4h15.2a1.6 1.6 0 0 1 1.6 1.6v7.6a1.6 1.6 0 0 1-1.6 1.6h-7.4l-4 3.2v-3.2H4.4a1.6 1.6 0 0 1-1.6-1.6V7a1.6 1.6 0 0 1 1.6-1.6Z"/><circle cx="8.6" cy="10.8" r=".95" fill="currentColor" stroke="none"/><circle cx="12" cy="10.8" r=".95" fill="currentColor" stroke="none"/><circle cx="15.4" cy="10.8" r=".95" fill="currentColor" stroke="none"/></svg>',
			'quote'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6.2 2.8h7.6l4.4 4.4V20a1.2 1.2 0 0 1-1.2 1.2H6.2A1.2 1.2 0 0 1 5 20V4a1.2 1.2 0 0 1 1.2-1.2Z"/><path d="M13.6 2.9V7.4h4.5"/><path d="M8.6 11.6h6.6M8.6 14.8h6.6M8.6 18h4.2"/></svg>',
			'wa'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3.2a8.8 8.8 0 0 0-7.5 13.4L3.2 20.8l4.3-1.2A8.8 8.8 0 1 0 12 3.2Z"/><path d="M8.9 8.3c.2-.4.4-.5.7-.5h.5c.2 0 .3.1.4.4l.6 1.4c.1.3 0 .5-.1.6l-.4.5c-.2.2-.2.3 0 .6.4.7 1.1 1.3 1.8 1.7.3.1.4.1.6-.1l.5-.5c.2-.2.3-.2.5-.1l1.4.6c.3.1.4.3.4.5 0 .8-.4 1.5-1.1 1.8-1.4.5-3.4-.3-4.8-1.7-1.2-1.2-1.9-2.7-1.8-3.9 0-.4.1-.7.3-1Z"/></svg>',
			'mail'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2.6" y="5.2" width="18.8" height="13.6" rx="2.2"/><path d="m3.6 6.8 8.4 6.1 8.4-6.1"/></svg>',
			'wechat' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9.8 4.6c-3.5 0-6.3 2.2-6.3 4.9 0 1.5.8 2.9 2.1 3.8l-.5 1.9 2.2-1c.8.2 1.6.3 2.5.3"/><path d="M9.8 4.6c3.4 0 6.2 2.2 6.2 4.9s-2.8 4.9-6.2 4.9"/><path d="M15.9 9.6c2.6.2 4.5 2 4.5 4.1 0 1.3-.7 2.5-1.8 3.2l.5 1.6-1.9-.9c-.6.1-1.1.2-1.7.2-2.4 0-4.4-1.4-4.8-3.2"/><circle cx="7.6" cy="8.9" r=".9" fill="currentColor" stroke="none"/><circle cx="12" cy="8.9" r=".9" fill="currentColor" stroke="none"/></svg>',
			'phone'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6.4 3.6h3l1.5 3.8-2 1.4a12 12 0 0 0 6.3 6.3l1.4-2 3.8 1.5v3a2 2 0 0 1-2.2 2A16.6 16.6 0 0 1 4.4 5.8a2 2 0 0 1 2-2.2Z"/></svg>',
			'link'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10.5 13.5a3.6 3.6 0 0 0 5.1 0l2.6-2.6a3.6 3.6 0 0 0-5.1-5.1L11.7 7.2"/><path d="M13.5 10.5a3.6 3.6 0 0 0-5.1 0l-2.6 2.6a3.6 3.6 0 0 0 5.1 5.1l1.4-1.4"/></svg>',
			'down'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m7 10 5 5 5-5"/></svg>',
			'up'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m7 14 5-5 5 5"/></svg>',
		);
	}

	private static function item_html( $item, $lang, $icons ) {
		if ( empty( $item['on'] ) ) {
			return '';
		}

		$label = self::label( $item, $lang );
		if ( '' === $label ) {
			return '';
		}

		$type  = isset( $item['type'] ) ? $item['type'] : 'link';
		$icon  = ( isset( $item['icon'] ) && isset( $icons[ $item['icon'] ] ) ) ? $icons[ $item['icon'] ] : $icons['link'];
		$color = ( isset( $item['color'] ) && is_scalar( $item['color'] ) ) ? sanitize_hex_color( $item['color'] ) : '';
		if ( ! $color ) {
			$color = '#2C2C2A';
		}
		$inner = '<span class="hecora-ic">' . $icon . '</span><span class="hecora-tx">' . esc_html( $label ) . '</span>';
		$style = ' style="--c:' . esc_attr( $color ) . '"';

		if ( 'chat' === $type ) {
			return '<button type="button" class="hecora-item" data-act="chat"' . $style
				. ' aria-label="' . esc_attr( $label ) . '">' . $inner . '</button>';
		}

		if ( 'qr' === $type ) {
			if ( empty( $item['qr'] ) ) {
				return '';
			}
			return '<button type="button" class="hecora-item" data-act="qr" data-qr="' . esc_url( $item['qr'] ) . '"' . $style
				. ' aria-label="' . esc_attr( $label ) . '">' . $inner . '</button>';
		}

		if ( empty( $item['url'] ) ) {
			return '';
		}

		$target = ! empty( $item['new_tab'] ) ? ' target="_blank" rel="noopener noreferrer"' : '';
		return '<a class="hecora-item" href="' . esc_url( $item['url'] ) . '"' . $style . $target
			. ' aria-label="' . esc_attr( $label ) . '">' . $inner . '</a>';
	}

	public static function render() {
		if ( is_admin() ) {
			return;
		}

		$config = self::config();
		if ( empty( $config['items'] ) ) {
			return;
		}

		$lang  = self::lang( $config['lang'] );
		$icons = self::icons();
		$out   = '';

		foreach ( $config['items'] as $item ) {
			$one = self::item_html( $item, $lang, $icons );
			if ( '' === $one ) {
				continue;
			}
			if ( '' !== $out && ! empty( $item['sep_before'] ) ) {
				$out .= '<div class="hecora-sep" aria-hidden="true"></div>';
			}
			$out .= $one;
		}

		if ( '' === $out ) {
			return;
		}

		if ( ! empty( $config['collapsible'] ) ) {
			$out .= '<div class="hecora-sep" aria-hidden="true"></div>'
				.  '<button type="button" class="hecora-item hecora-toggle" data-act="toggle" style="--c:#8A8984" aria-label="'
				.  esc_attr( 'zh' === $lang ? '收起' : 'Hide' ) . '"><span class="hecora-ic">' . $icons['down']
				.  '</span><span class="hecora-tx">' . esc_html( 'zh' === $lang ? '收起' : 'Hide' ) . '</span></button>';
		}

		$collapse_icon  = isset( $config['collapse_icon'] ) ? $config['collapse_icon'] : 'chevron';
		$collapse_image = isset( $config['collapse_image'] ) ? $config['collapse_image'] : '';
		$collapse_svg   = isset( $config['collapse_svg'] ) ? self::clean_svg( $config['collapse_svg'] ) : '';
		$presets        = self::collapse_icons();

		if ( 'image' === $collapse_icon && $collapse_image ) {
			$mini = '<img src="' . esc_url( $collapse_image ) . '" alt="" aria-hidden="true">';
		} elseif ( 'svg' === $collapse_icon && '' !== $collapse_svg ) {
			$mini = $collapse_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $collapse_svg has just been passed through the allowlist sanitiser self::clean_svg() above: only allowlisted SVG elements/attributes survive, all event handlers and non-fragment hrefs are stripped.
		} elseif ( isset( $presets[ $collapse_icon ] ) && '' !== $presets[ $collapse_icon ]['svg'] ) {
			$mini = $presets[ $collapse_icon ]['svg'];
		} else {
			$mini = $icons['up'];
		}

		$out .= '<button type="button" class="hecora-mini" data-act="toggle" aria-label="'
			. esc_attr( 'zh' === $lang ? '展开' : 'Show' ) . '">' . $mini . '</button>';

		$classes = array( 'hecora-rail', 'hecora-style-' . sanitize_html_class( $config['style'] ) );
		$collapse_style_class = isset( $config['collapse_style'] ) ? $config['collapse_style'] : 'light';
		$collapse_shape       = isset( $config['collapse_shape'] ) ? $config['collapse_shape'] : 'circle';
		$classes[]            = 'hecora-mini-' . sanitize_html_class( $collapse_style_class );
		$classes[]            = 'hecora-shape-' . sanitize_html_class( $collapse_shape );
		if ( 'left' === $config['position'] ) {
			$classes[] = 'hecora-left';
		}
		if ( 'bottom' === $config['anchor'] ) {
			$classes[] = 'hecora-bottom';
		}

		$collapse_color = isset( $config['collapse_color'] ) ? sanitize_hex_color( $config['collapse_color'] ) : '';
		if ( ! $collapse_color ) {
			$collapse_color = '#1972F5';
		}

		$vars = sprintf(
			'--hecora-x:%dpx;--hecora-y:%dpx;--hecora-w:%dpx;--hecora-c:%s',
			(int) $config['offset_x'],
			(int) $config['offset_y'],
			(int) $config['width'],
			$collapse_color
		);

		printf(
			'<div id="hecora-rail" class="%1$s" data-mobile="%2$s" style="%3$s" role="complementary" aria-label="%4$s">%5$s</div>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( $config['mobile'] ),
			esc_attr( $vars ),
			esc_attr( 'zh' === $lang ? '联系方式' : 'Contact' ),
			$out // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $out is assembled by self::item_html() and the toggle button below: every dynamic field is escaped per field (esc_html() for labels, esc_url() for URLs, esc_attr() for attributes, hex-validated colours) and any SVG in it is either a hard-coded plugin literal or passed through the allowlist sanitiser self::clean_svg().
		);

		printf(
			'<div id="hecora-qrbox" class="hecora-qrbox" role="dialog" aria-modal="true" aria-hidden="true" hidden><div class="hecora-qr-card"><button type="button" class="hecora-qr-close" data-act="qrclose" aria-label="%1$s">&times;</button><img alt="" src=""></div></div>',
			esc_attr( 'zh' === $lang ? '关闭' : 'Close' )
		);
	}
}
