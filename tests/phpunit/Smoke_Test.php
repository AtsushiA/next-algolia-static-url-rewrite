<?php
/**
 * ブートストラップが正しく機能するかの疎通確認用テスト
 *
 * @package NExT_Algolia_Static_URL_Rewrite
 */

/**
 * 疎通確認用テストクラス
 */
class Smoke_Test extends WP_UnitTestCase {

	/**
	 * WordPressテスト環境が起動し、プラグインが読み込まれていることを確認する
	 *
	 * @return void
	 */
	public function test_plugin_loaded() {
		$this->assertTrue( class_exists( 'Algolia_Static_URL_Settings' ), 'Algolia_Static_URL_Settingsクラスが読み込まれていること' );
		$this->assertTrue( class_exists( 'Algolia_Static_URL_Rewriter' ), 'Algolia_Static_URL_Rewriterクラスが読み込まれていること' );
	}
}
