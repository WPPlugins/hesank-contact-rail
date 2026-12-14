<?php
/**
 * Settings screen. One page, no AJAX, no framework: every action is a normal
 * POST that writes the option and redirects, so a half-saved state is not
 * possible and the back button behaves.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HECORA_Admin {

	const SLUG = 'hesank-contact-rail';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_hecora_export', array( __CLASS__, 'export' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( HECORA_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'hecora-admin', HECORA_URL . 'assets/admin.css', array(), HECORA_VERSION );
		wp_enqueue_script( 'hecora-admin', HECORA_URL . 'assets/admin.js', array(), HECORA_VERSION, true );
	}

	/**
	 * Top-level menu on purpose: buried under Settings it was hard to find.
	 */
	public static function menu() {
		add_menu_page(
			'Hesank Contact Rail',
			'Contact Rail',
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'page' ),
			'dashicons-align-pull-right',
			58
		);
	}

	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( self::url() ) . '">设置</a>'
		);
		return $links;
	}

	private static function url( $args = array() ) {
		return add_query_arg(
			array_merge( array( 'page' => self::SLUG ), $args ),
			admin_url( 'admin.php' )
		);
	}

	private static function redirect( $args = array() ) {
		wp_safe_redirect( self::url( $args ) );
		exit;
	}

	/**
	 * Pulls a whole config out of any array shaped like the POST body, so the
	 * importer and the form share one sanitiser.
	 */
	private static function read_input( $src ) {
		// Every leaf value is pulled through a scalar guard first, then the
		// most restrictive sanitiser for its type, before anything is stored.
		$text = static function ( $arr, $key ) {
			return isset( $arr[ $key ] ) && is_scalar( $arr[ $key ] ) ? sanitize_text_field( (string) $arr[ $key ] ) : '';
		};
		$url = static function ( $arr, $key ) {
			return isset( $arr[ $key ] ) && is_scalar( $arr[ $key ] ) ? esc_url_raw( trim( (string) $arr[ $key ] ) ) : '';
		};
		$num = static function ( $arr, $key, $fallback ) {
			return isset( $arr[ $key ] ) && is_scalar( $arr[ $key ] ) ? absint( $arr[ $key ] ) : $fallback;
		};

		$pick = static function ( $key, $allowed, $fallback ) use ( $src, $text ) {
			$value = $text( $src, $key );
			return in_array( $value, $allowed, true ) ? $value : $fallback;
		};

		$collapse_color = isset( $src['collapse_color'] ) && is_scalar( $src['collapse_color'] ) ? sanitize_hex_color( $src['collapse_color'] ) : '';
		if ( ! $collapse_color ) {
			$collapse_color = '#1972F5';
		}

		$collapse_keys = array_keys( HECORA_Rail::collapse_icons() );

		$config = array(
			'position'       => $pick( 'position', array( 'right', 'left' ), 'right' ),
			'offset_x'       => min( 300, $num( $src, 'offset_x', 24 ) ),
			'anchor'         => $pick( 'anchor', array( 'center', 'bottom' ), 'center' ),
			'offset_y'       => min( 300, $num( $src, 'offset_y', 24 ) ),
			'width'          => max( 56, min( 120, $num( $src, 'width', 78 ) ) ),
			'style'          => $pick( 'style', array( 'line', 'bare', 'solid', 'tint' ), 'line' ),
			'lang'           => $pick( 'lang', array( 'auto', 'zh', 'en' ), 'auto' ),
			'mobile'         => $pick( 'mobile', array( 'bubble', 'hide', 'show' ), 'bubble' ),
			'collapsible'    => ! empty( $src['collapsible'] ),
			'collapse_icon'  => $pick( 'collapse_icon', $collapse_keys, 'chevron' ),
			'collapse_image' => $url( $src, 'collapse_image' ),
			'collapse_svg'   => isset( $src['collapse_svg'] ) && is_scalar( $src['collapse_svg'] ) ? HECORA_Rail::clean_svg( (string) $src['collapse_svg'] ) : '',
			'collapse_style' => $pick( 'collapse_style', array( 'light', 'brand' ), 'light' ),
			'collapse_shape' => $pick( 'collapse_shape', array( 'circle', 'rounded' ), 'circle' ),
			'collapse_color' => $collapse_color,
			'items'          => array(),
		);

		$icons = HECORA_Rail::icons_list();
		$raw   = isset( $src['items'] ) && is_array( $src['items'] ) ? $src['items'] : array();

		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$type = $text( $row, 'type' );
			$type = in_array( $type, array( 'chat', 'link', 'qr' ), true ) ? $type : 'link';
			$icon = $text( $row, 'icon' );
			$icon = isset( $icons[ $icon ] ) ? $icon : 'link';
			$color = isset( $row['color'] ) && is_scalar( $row['color'] ) ? sanitize_hex_color( $row['color'] ) : '';
			if ( ! $color ) {
				$color = '#2C2C2A';
			}

			$config['items'][] = array(
				'on'         => ! empty( $row['on'] ),
				'type'       => $type,
				'icon'       => $icon,
				'label'      => array(
					'zh' => $text( $row, 'label_zh' ),
					'en' => $text( $row, 'label_en' ),
				),
				'url'        => $url( $row, 'url' ),
				'new_tab'    => ! empty( $row['new_tab'] ),
				'qr'         => $url( $row, 'qr' ),
				'color'      => $color,
				'sep_before' => ! empty( $row['sep_before'] ),
			);
		}

		if ( empty( $config['items'] ) ) {
			$defaults        = HECORA_Rail::defaults();
			$config['items'] = $defaults['items'];
		}

		return $config;
	}

	public static function handle() {
		if ( empty( $_POST['hecora_action'] ) ) {
			return;
		}
		if ( ! isset( $_GET['page'] ) || self::SLUG !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing check only; the nonce is verified by check_admin_referer() below before anything is saved.
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		check_admin_referer( 'hecora_save' );

		$raw    = sanitize_text_field( wp_unslash( $_POST['hecora_action'] ) );
		$parts  = explode( ':', $raw );
		$action = $parts[0];
		$dir    = isset( $parts[1] ) ? $parts[1] : '';
		$index  = isset( $parts[2] ) ? absint( $parts[2] ) : -1;

		if ( 'reset' === $action ) {
			delete_option( HECORA_Rail::OPTION );
			self::redirect( array( 'updated' => '1' ) );
		}

		if ( 'import' === $action ) {
			self::import();
		}

		$config = self::read_input( wp_unslash( $_POST ) );
		$items  = $config['items'];

		if ( 'add' === $action ) {
			$items[] = array(
				'on'         => true,
				'type'       => 'link',
				'icon'       => 'link',
				'label'      => array( 'zh' => '新条目', 'en' => 'New item' ),
				'url'        => '',
				'new_tab'    => true,
				'qr'         => '',
				'color'      => '#2C2C2A',
				'sep_before' => false,
			);
		}

		if ( 'remove' === $action && isset( $items[ $index ] ) ) {
			unset( $items[ $index ] );
			$items = array_values( $items );
		}

		if ( 'move' === $action && isset( $items[ $index ] ) ) {
			$swap = ( 'up' === $dir ) ? $index - 1 : $index + 1;
			if ( isset( $items[ $swap ] ) ) {
				$tmp             = $items[ $index ];
				$items[ $index ] = $items[ $swap ];
				$items[ $swap ]  = $tmp;
				$items           = array_values( $items );
			}
		}

		$config['items'] = $items;
		update_option( HECORA_Rail::OPTION, $config );

		self::redirect( array( 'updated' => '1' ) );
	}

	private static function import() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- import() is only called from handle() after check_admin_referer( 'hecora_save' ) and the manage_options capability check; the upload entry itself is validated below (is_uploaded_file, size cap, JSON shape) and every value in it passes through read_input()'s sanitisers before storage.
		if ( empty( $_FILES['hecora_import_file'] ) || ! is_array( $_FILES['hecora_import_file'] ) ) {
			self::redirect( array( 'hecora_err' => 'no_file' ) );
		}

		$file = $_FILES['hecora_import_file']; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- see note above.

		if ( ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_scalar( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::redirect( array( 'hecora_err' => 'upload' ) );
		}

		if ( absint( $file['size'] ) > 262144 ) {
			self::redirect( array( 'hecora_err' => 'size' ) );
		}

		$data = json_decode( file_get_contents( $file['tmp_name'] ), true );

		if ( ! is_array( $data ) || empty( $data['items'] ) || ! is_array( $data['items'] ) ) {
			self::redirect( array( 'hecora_err' => 'format' ) );
		}

		$post_like         = $data;
		$post_like['items'] = array();

		foreach ( $data['items'] as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$post_like['items'][] = array(
				'on'         => ! empty( $item['on'] ),
				'type'       => isset( $item['type'] ) ? $item['type'] : 'link',
				'icon'       => isset( $item['icon'] ) ? $item['icon'] : 'link',
				'label_zh'   => isset( $item['label']['zh'] ) ? $item['label']['zh'] : '',
				'label_en'   => isset( $item['label']['en'] ) ? $item['label']['en'] : '',
				'url'        => isset( $item['url'] ) ? $item['url'] : '',
				'new_tab'    => ! empty( $item['new_tab'] ),
				'qr'         => isset( $item['qr'] ) ? $item['qr'] : '',
				'color'      => isset( $item['color'] ) ? $item['color'] : '#2C2C2A',
				'sep_before' => ! empty( $item['sep_before'] ),
			);
		}

		update_option( HECORA_Rail::OPTION, self::read_input( $post_like ) );
		self::redirect( array( 'imported' => '1' ) );
	}

	public static function export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}

		check_admin_referer( 'hecora_export' );

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="hesank-contact-rail-' . gmdate( 'Ymd-His' ) . '.json"' );

		echo wp_json_encode(
			HECORA_Rail::config(),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		);
		exit;
	}

	private static function field( $label, $control, $class = '' ) {
		printf(
			'<label class="%1$s"><span>%2$s</span>%3$s</label>',
			esc_attr( $class ),
			esc_html( $label ),
			$control // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $control is assembled by the callers in page() only from fixed literal tags plus esc_attr()/esc_html()/selected()/checked() output; no raw user input reaches it.
		);
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$config = HECORA_Rail::config();
		$icons  = HECORA_Rail::icons_list();
		$types  = array(
			'chat' => '在线沟通（打开客服）',
			'link' => '链接',
			'qr'   => '二维码',
		);

		$presets      = HECORA_Rail::collapse_icons();
		$preview_html = '';
		if ( 'image' === $config['collapse_icon'] && ! empty( $config['collapse_image'] ) ) {
			$preview_html = '<img src="' . esc_url( $config['collapse_image'] ) . '" alt="">';
		} elseif ( 'svg' === $config['collapse_icon'] && ! empty( $config['collapse_svg'] ) ) {
			$preview_html = HECORA_Rail::clean_svg( $config['collapse_svg'] );
		} elseif ( isset( $presets[ $config['collapse_icon'] ] ) ) {
			$preview_html = $presets[ $config['collapse_icon'] ]['svg'];
		}
		?>
		<div class="wrap hecora-wrap">
			<h1>
				Hesank Contact Rail
				<a class="page-title-action" href="<?php echo esc_url( HECORA_URL . 'preview.html' ); ?>" target="_blank" rel="noopener">样式预览</a>
			</h1>

			<?php if ( ! empty( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice flag set by our own redirect; nothing is processed from it. ?>
				<div class="notice notice-success is-dismissible"><p>设置已保存。</p></div>
			<?php endif; ?>

			<?php if ( ! empty( $_GET['imported'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice flag set by our own redirect; nothing is processed from it. ?>
				<div class="notice notice-success is-dismissible"><p>设置已导入并覆盖当前配置。</p></div>
			<?php endif; ?>

			<?php if ( ! empty( $_GET['hecora_err'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice flag; the value itself is sanitised with sanitize_key() below and only selects a fixed message. ?>
				<?php
				$messages = array(
					'no_file' => '没有选择文件。',
					'upload'  => '文件上传失败，请重试。',
					'size'    => '文件太大（上限 256 KB）。',
					'format'  => '这不是本插件导出的 JSON，或者文件已损坏。',
				);
				$err_key  = sanitize_key( wp_unslash( $_GET['hecora_err'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- value is sanitised and only selects one of the fixed messages above; no state changes.
				$message  = isset( $messages[ $err_key ] ) ? $messages[ $err_key ] : '导入失败。';
				?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $message ); ?></p></div>
			<?php endif; ?>

			<p class="description hecora-lead">
				这里改的就是前台那条竖栏。“在线沟通”会调用客服插件的 <code>Chatdesk.open()</code>，取不到时退化为 <code>#chatdesk</code> 跳转。
				记得在客服插件里勾上“隐藏自带的聊天图标”，否则两个按钮会挤在同一个角落。
			</p>

			<form method="post">
				<?php wp_nonce_field( 'hecora_save' ); ?>

				<h2>轨道</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">位置</th>
						<td>
							<select name="position">
								<option value="right" <?php selected( $config['position'], 'right' ); ?>>右侧</option>
								<option value="left" <?php selected( $config['position'], 'left' ); ?>>左侧</option>
							</select>
							&nbsp;&nbsp;
							<select name="anchor">
								<option value="center" <?php selected( $config['anchor'], 'center' ); ?>>垂直居中</option>
								<option value="bottom" <?php selected( $config['anchor'], 'bottom' ); ?>>靠底部</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">距边缘</th>
						<td>
							左右 <input type="number" name="offset_x" min="0" max="300" step="1" value="<?php echo esc_attr( $config['offset_x'] ); ?>" class="small-text"> px
							&nbsp;&nbsp;上下 <input type="number" name="offset_y" min="0" max="300" step="1" value="<?php echo esc_attr( $config['offset_y'] ); ?>" class="small-text"> px
							<span class="description">上下只在“靠底部”时生效。</span>
						</td>
					</tr>
					<tr>
						<th scope="row">宽度</th>
						<td>
							<input type="number" name="width" min="56" max="120" step="1" value="<?php echo esc_attr( $config['width'] ); ?>" class="small-text"> px
						</td>
					</tr>
					<tr>
						<th scope="row">图标风格</th>
						<td>
							<select name="style">
								<option value="line" <?php selected( $config['style'], 'line' ); ?>>白底线稿（推荐）</option>
								<option value="bare" <?php selected( $config['style'], 'bare' ); ?>>纯线稿（无底圆，图标更大）</option>
								<option value="solid" <?php selected( $config['style'], 'solid' ); ?>>彩色圆底</option>
								<option value="tint" <?php selected( $config['style'], 'tint' ); ?>>品牌浅底</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">文字语言</th>
						<td>
							<select name="lang">
								<option value="auto" <?php selected( $config['lang'], 'auto' ); ?>>跟随站点语言</option>
								<option value="en" <?php selected( $config['lang'], 'en' ); ?>>始终英文</option>
								<option value="zh" <?php selected( $config['lang'], 'zh' ); ?>>始终中文</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">手机上</th>
						<td>
							<select name="mobile">
								<option value="bubble" <?php selected( $config['mobile'], 'bubble' ); ?>>收成圆钮（推荐）</option>
								<option value="show" <?php selected( $config['mobile'], 'show' ); ?>>照常显示</option>
								<option value="hide" <?php selected( $config['mobile'], 'hide' ); ?>>隐藏</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">收起按钮</th>
						<td>
							<label><input type="checkbox" name="collapsible" value="1" <?php checked( ! empty( $config['collapsible'] ) ); ?>> 显示底部“收起”</label>
						</td>
					</tr>
					<tr>
						<th scope="row">收起后显示</th>
						<td>
							<div class="hecora-icon-picker">
								<?php foreach ( $presets as $key => $preset ) : ?>
									<label class="hecora-icon-opt">
										<input type="radio" name="collapse_icon" value="<?php echo esc_attr( $key ); ?>" <?php checked( $config['collapse_icon'], $key ); ?>>
										<span class="hecora-icon-face">
											<?php
											if ( '' !== $preset['svg'] ) {
												echo $preset['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hard-coded preset SVG literal from HECORA_Rail::collapse_icons(); contains no user input.
											} else {
												echo '<em>' . esc_html( 'image' === $key ? '图片' : 'SVG' ) . '</em>';
											}
											?>
										</span>
										<span class="hecora-icon-name"><?php echo esc_html( $preset['label'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>

							<p class="hecora-fab-row">
								<span class="hecora-fab-label">实际效果</span>
								<span class="hecora-fab-preview<?php echo 'brand' === $config['collapse_style'] ? ' is-brand' : ''; ?><?php echo 'rounded' === $config['collapse_shape'] ? ' is-rounded' : ''; ?>" style="--c:<?php echo esc_attr( $config['collapse_color'] ); ?>"><?php echo $preview_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $preview_html is one of: an <img> built with esc_url(), a hard-coded preset SVG literal, or user SVG passed through the allowlist sanitiser HECORA_Rail::clean_svg(). ?></span>
							</p>

							<div class="hecora-when" data-when="image">
								<input type="text" name="collapse_image" value="<?php echo esc_attr( $config['collapse_image'] ); ?>" class="regular-text" placeholder="图片地址，也可以点右边从媒体库选">
								<button type="button" class="button" id="hecora-pick-image">从媒体库选择</button>
								<p class="description">PNG、JPG 或 .svg 文件都行。</p>
							</div>

							<div class="hecora-when" data-when="svg">
								<textarea name="collapse_svg" rows="4" class="large-text code" placeholder="&lt;svg viewBox=&quot;0 0 24 24&quot;&gt;…&lt;/svg&gt;"><?php echo esc_textarea( $config['collapse_svg'] ); ?></textarea>
								<p class="description">粘贴 SVG 源码。脚本、on* 事件和 javascript: 链接会在保存时被剥掉。</p>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row">收起后外观</th>
						<td>
							<select name="collapse_style">
								<option value="light" <?php selected( $config['collapse_style'], 'light' ); ?>>白底灰图标</option>
								<option value="brand" <?php selected( $config['collapse_style'], 'brand' ); ?>>品牌色圆钮（白色图标）</option>
							</select>
							&nbsp;&nbsp;
							<select name="collapse_shape">
								<option value="circle" <?php selected( $config['collapse_shape'], 'circle' ); ?>>圆形</option>
								<option value="rounded" <?php selected( $config['collapse_shape'], 'rounded' ); ?>>圆角方块</option>
							</select>
							&nbsp;&nbsp;
							<input type="color" name="collapse_color" value="<?php echo esc_attr( $config['collapse_color'] ); ?>">
							<p class="description">品牌色底的圆钮和常见客服悬浮球一个样子；圆角方块更接近系统应用图标。</p>
						</td>
					</tr>
				</table>

				<h2>条目</h2>
				<div class="hecora-items">
					<?php foreach ( $config['items'] as $i => $item ) : ?>
						<?php
						$label_zh  = isset( $item['label']['zh'] ) ? $item['label']['zh'] : '';
						$label_en  = isset( $item['label']['en'] ) ? $item['label']['en'] : '';
						$url       = isset( $item['url'] ) ? $item['url'] : '';
						$qr        = isset( $item['qr'] ) ? $item['qr'] : '';
						$color     = isset( $item['color'] ) ? $item['color'] : '#2C2C2A';
						$item_type = isset( $item['type'] ) ? $item['type'] : 'link';
						$item_icon = isset( $item['icon'] ) ? $item['icon'] : 'link';
						?>
						<div class="hecora-card">
							<div class="hecora-card-head">
								<span class="hecora-num"><?php echo esc_html( $i + 1 ); ?></span>
								<label class="hecora-inline">
									<input type="checkbox" name="items[<?php echo esc_attr( $i ); ?>][on]" value="1" <?php checked( ! empty( $item['on'] ) ); ?>>
									显示
								</label>
								<span class="hecora-spacer"></span>
								<button type="submit" name="hecora_action" value="move:up:<?php echo esc_attr( $i ); ?>" class="button button-small" <?php disabled( 0 === $i ); ?>>上移</button>
								<button type="submit" name="hecora_action" value="move:down:<?php echo esc_attr( $i ); ?>" class="button button-small" <?php disabled( count( $config['items'] ) - 1 === $i ); ?>>下移</button>
								<button type="submit" name="hecora_action" value="remove:<?php echo esc_attr( $i ); ?>" class="button button-small hecora-del" onclick="return confirm('删除这一项？');">删除</button>
							</div>

							<div class="hecora-grid">
								<?php
								$type_control = '<select name="items[' . esc_attr( $i ) . '][type]">';
								foreach ( $types as $value => $text ) {
									$type_control .= '<option value="' . esc_attr( $value ) . '"' . selected( $item_type, $value, false ) . '>' . esc_html( $text ) . '</option>';
								}
								$type_control .= '</select>';
								self::field( '类型', $type_control );

								$icon_control = '<select name="items[' . esc_attr( $i ) . '][icon]">';
								foreach ( $icons as $value => $text ) {
									$icon_control .= '<option value="' . esc_attr( $value ) . '"' . selected( $item_icon, $value, false ) . '>' . esc_html( $text ) . '</option>';
								}
								$icon_control .= '</select>';
								self::field( '图标', $icon_control );

								self::field(
									'颜色',
									'<input type="color" name="items[' . esc_attr( $i ) . '][color]" value="' . esc_attr( $color ) . '">'
								);

								self::field(
									'分隔线',
									'<span class="hecora-inline"><input type="checkbox" name="items[' . esc_attr( $i ) . '][sep_before]" value="1" ' . checked( ! empty( $item['sep_before'] ), true, false ) . '> 在本项上方画一条分隔线</span>',
									'hecora-check'
								);

								self::field(
									'中文文字',
									'<input type="text" name="items[' . esc_attr( $i ) . '][label_zh]" value="' . esc_attr( $label_zh ) . '" placeholder="在线沟通">'
								);

								self::field(
									'English text',
									'<input type="text" name="items[' . esc_attr( $i ) . '][label_en]" value="' . esc_attr( $label_en ) . '" placeholder="Live chat">'
								);

								self::field(
									'链接 / 地址',
									'<input type="text" name="items[' . esc_attr( $i ) . '][url]" value="' . esc_attr( $url ) . '" placeholder="https://wa.me/8613... 或 /quote/ 或 mailto:...">',
									'hecora-wide'
								);

								self::field(
									'新窗口',
									'<span class="hecora-inline"><input type="checkbox" name="items[' . esc_attr( $i ) . '][new_tab]" value="1" ' . checked( ! empty( $item['new_tab'] ), true, false ) . '> 在新标签页打开</span>',
									'hecora-check'
								);

								self::field(
									'二维码图片地址（类型为“二维码”时使用）',
									'<input type="text" name="items[' . esc_attr( $i ) . '][qr]" value="' . esc_attr( $qr ) . '" placeholder="https://www.hecrafts.com/wp-content/uploads/wechat.png">',
									'hecora-wide'
								);
								?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<p>
					<button type="submit" name="hecora_action" value="add" class="button">+ 添加条目</button>
				</p>

				<p class="submit">
					<button type="submit" name="hecora_action" value="save" class="button button-primary">保存更改</button>
					<button type="submit" name="hecora_action" value="reset" class="button" onclick="return confirm('恢复默认设置？当前配置会被清掉。');">恢复默认</button>
				</p>
			</form>

			<hr>

			<h2>备份与迁移</h2>
			<p>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=hecora_export' ), 'hecora_export' ) ); ?>">导出设置（.json）</a>
			</p>
			<form method="post" enctype="multipart/form-data">
				<?php wp_nonce_field( 'hecora_save' ); ?>
				<input type="file" name="hecora_import_file" accept=".json,application/json">
				<button type="submit" name="hecora_action" value="import" class="button">导入设置</button>
				<span class="description">导入会覆盖当前全部设置，导出文件留一份更保险。</span>
			</form>
		</div>
		<?php
	}
}
