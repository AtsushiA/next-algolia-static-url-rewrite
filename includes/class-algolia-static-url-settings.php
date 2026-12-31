<?php
/**
 * 設定ページ（公開URLの入力）を提供するクラス。
 *
 * @package NExT_Algolia_Static_URL_Rewrite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings API を用いて公開URLの設定ページを登録するクラス。
 */
class Algolia_Static_URL_Settings {

	/**
	 * 公開URLを保存するオプション名。
	 */
	const OPTION_NAME = 'algolia_static_public_url';

	/**
	 * 設定ページのスラッグ（設定グループ名を兼ねる）。
	 */
	const MENU_SLUG = 'next-algolia-static-url-rewrite';

	/**
	 * 管理画面用のフックを登録する。
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * 設定メニューにページを追加する。
	 *
	 * @return void
	 */
	public function add_menu(): void {
		add_options_page(
			__( 'NExT Algolia Static URL Rewrite', 'next-algolia-static-url-rewrite' ),
			__( 'NExT Algolia Static URL', 'next-algolia-static-url-rewrite' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * 設定項目・セクション・フィールドを登録する。
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			self::MENU_SLUG,
			self::OPTION_NAME,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_url' ),
				'default'           => '',
			)
		);

		add_settings_section(
			'algolia_static_url_main',
			'',
			'__return_false',
			self::MENU_SLUG
		);

		add_settings_field(
			self::OPTION_NAME,
			__( '公開URL', 'next-algolia-static-url-rewrite' ),
			array( $this, 'render_url_field' ),
			self::MENU_SLUG,
			'algolia_static_url_main'
		);
	}

	/**
	 * 公開URLを http / https のみに限定してサニタイズする。
	 *
	 * 配列など文字列以外が送信された場合に TypeError で落ちないよう mixed で受け、
	 * その場合は既存の値を維持する。
	 *
	 * @param mixed $value 送信された値。
	 * @return string
	 */
	public function sanitize_url( $value ): string {
		if ( ! is_string( $value ) ) {
			return (string) get_option( self::OPTION_NAME, '' );
		}
		$url = esc_url_raw( trim( $value ), array( 'http', 'https' ) );
		return untrailingslashit( $url );
	}

	/**
	 * 公開URLの入力欄を出力する。
	 *
	 * @return void
	 */
	public function render_url_field(): void {
		$value = (string) get_option( self::OPTION_NAME, '' );
		printf(
			'<input type="url" id="%1$s" name="%1$s" value="%2$s" class="regular-text" placeholder="https://www.example.com" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $value )
		);
		printf(
			'<p class="description">%s</p>',
			esc_html__( 'Algolia にインデックスする際に使用する静的サイトの公開URLを入力してください。（例: https://www.example.com）', 'next-algolia-static-url-rewrite' )
		);

		$wp_url = untrailingslashit( home_url() );
		printf(
			'<p class="description">%s <code>%s</code></p>',
			esc_html__( '現在の WordPress URL:', 'next-algolia-static-url-rewrite' ),
			esc_html( $wp_url )
		);
	}

	/**
	 * 設定ページを出力する。
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'NExT Algolia Static URL Rewrite', 'next-algolia-static-url-rewrite' ); ?></h1>
			<p><?php esc_html_e( 'wp-search-with-algolia でインデックスする際に WordPress の動作URLを静的公開URLに置き換えます。', 'next-algolia-static-url-rewrite' ); ?></p>
			<form method="post" action="options.php">
				<?php
				settings_fields( self::MENU_SLUG );
				do_settings_sections( self::MENU_SLUG );
				submit_button( __( '保存', 'next-algolia-static-url-rewrite' ) );
				?>
			</form>
		</div>
		<?php
	}
}
