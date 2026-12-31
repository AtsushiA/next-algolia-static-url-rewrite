<?php
/**
 * Algolia_Static_URL_Settings のテスト
 *
 * @package NExT_Algolia_Static_URL_Rewrite
 */

/**
 * 公開URLのサニタイズのテストクラス
 */
class Settings_Test extends WP_UnitTestCase {

	/**
	 * Http / https のURLは前後の空白と末尾スラッシュを除いて保存される
	 *
	 * @return void
	 */
	public function test_sanitize_url_accepts_http_and_https() {
		$settings = new Algolia_Static_URL_Settings();
		$this->assertSame( 'https://www.example.com', $settings->sanitize_url( '  https://www.example.com/  ' ) );
		$this->assertSame( 'http://www.example.com/sub', $settings->sanitize_url( 'http://www.example.com/sub/' ) );
	}

	/**
	 * Http / https 以外のスキームは保存されない
	 *
	 * @return void
	 */
	public function test_sanitize_url_rejects_other_schemes() {
		$settings = new Algolia_Static_URL_Settings();
		$this->assertSame( '', $settings->sanitize_url( 'javascript:alert(1)' ) );
		$this->assertSame( '', $settings->sanitize_url( 'ftp://www.example.com' ) );
	}

	/**
	 * 文字列以外が送信された場合はエラーにならず既存の値を維持する
	 *
	 * @return void
	 */
	public function test_sanitize_url_keeps_existing_value_for_non_string() {
		update_option( Algolia_Static_URL_Settings::OPTION_NAME, 'https://www.example.com' );
		$settings = new Algolia_Static_URL_Settings();
		$this->assertSame( 'https://www.example.com', $settings->sanitize_url( array( 'https://evil.test' ) ) );
	}
}
