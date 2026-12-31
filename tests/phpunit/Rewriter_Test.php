<?php
/**
 * Algolia_Static_URL_Rewriter のテスト
 *
 * @package NExT_Algolia_Static_URL_Rewrite
 */

/**
 * URL置換のテストクラス
 */
class Rewriter_Test extends WP_UnitTestCase {

	/**
	 * テスト用の WordPress 動作URL。
	 */
	const WP_URL = 'https://wp.example.com';

	/**
	 * テスト用の公開URL。
	 */
	const PUBLIC_URL = 'https://www.example.com';

	/**
	 * 動作URLと公開URLを設定する
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		update_option( 'home', self::WP_URL );
		update_option( Algolia_Static_URL_Settings::OPTION_NAME, self::PUBLIC_URL );
	}

	/**
	 * 現在の設定で置換クラスを生成する
	 *
	 * @return Algolia_Static_URL_Rewriter
	 */
	private function rewriter() {
		return new Algolia_Static_URL_Rewriter();
	}

	/**
	 * Permalink の置換ケース
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public function data_permalink() {
		return array(
			'ホストのみ'          => array( 'https://wp.example.com', 'https://www.example.com' ),
			'パス'             => array( 'https://wp.example.com/a/', 'https://www.example.com/a/' ),
			'クエリ'            => array( 'https://wp.example.com?p=1', 'https://www.example.com?p=1' ),
			'フラグメント'         => array( 'https://wp.example.com#top', 'https://www.example.com#top' ),
			'先頭が同じ別ホスト'      => array( 'https://wp.example.com.evil.test/x', 'https://wp.example.com.evil.test/x' ),
			'ポート違い'          => array( 'https://wp.example.com:8080/x', 'https://wp.example.com:8080/x' ),
			'クエリ内に埋め込まれたURL' => array( 'https://cdn.test/?u=https://wp.example.com/x', 'https://cdn.test/?u=https://wp.example.com/x' ),
			'プロトコル不一致'       => array( 'http://wp.example.com/a', 'http://wp.example.com/a' ),
		);
	}

	/**
	 * Permalink は先頭一致の場合のみ置換される
	 *
	 * @dataProvider data_permalink
	 *
	 * @param string $input    入力URL。
	 * @param string $expected 期待するURL。
	 * @return void
	 */
	public function test_rewrite_post_attrs_permalink( $input, $expected ) {
		$attrs = $this->rewriter()->rewrite_post_attrs( array( 'permalink' => $input ) );
		$this->assertSame( $expected, $attrs['permalink'] );
	}

	/**
	 * Images（再帰）・post_author.user_url・post_excerpt が置換される
	 *
	 * @return void
	 */
	public function test_rewrite_post_attrs_other_fields() {
		$attrs = $this->rewriter()->rewrite_post_attrs(
			array(
				'images'       => array(
					'thumbnail' => array(
						'url'    => 'https://wp.example.com/wp-content/uploads/a.jpg',
						'width'  => 150,
						'height' => 150,
					),
				),
				'post_author'  => array(
					'user_id'  => 1,
					'user_url' => 'https://wp.example.com/author/',
				),
				'post_excerpt' => '<p><a href="https://wp.example.com/p/1/">続き</a></p>',
				'post_title'   => 'https://wp.example.com/',
			)
		);

		$this->assertSame( 'https://www.example.com/wp-content/uploads/a.jpg', $attrs['images']['thumbnail']['url'] );
		$this->assertSame( 150, $attrs['images']['thumbnail']['width'] );
		$this->assertSame( 'https://www.example.com/author/', $attrs['post_author']['user_url'] );
		$this->assertSame( '<p><a href="https://www.example.com/p/1/">続き</a></p>', $attrs['post_excerpt'] );
		$this->assertSame( 'https://wp.example.com/', $attrs['post_title'], '対象外のフィールドは変更しないこと' );
	}

	/**
	 * 本文中の置換ケース
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public function data_content() {
		return array(
			'日本語に隣接'         => array( '詳細はhttps://wp.example.com/about/をご覧ください。', '詳細はhttps://www.example.com/about/をご覧ください。' ),
			'文末のピリオド'        => array( 'See https://wp.example.com.', 'See https://www.example.com.' ),
			'括弧内'            => array( '(https://wp.example.com/a?x=1#f)', '(https://www.example.com/a?x=1#f)' ),
			'複数出現'           => array( 'https://wp.example.com/a https://wp.example.com/b', 'https://www.example.com/a https://www.example.com/b' ),
			'先頭が同じ別ホスト'      => array( 'https://wp.example.com.evil.test/x', 'https://wp.example.com.evil.test/x' ),
			'ハイフン続きの別ホスト'    => array( 'https://wp.example.com-x.test/', 'https://wp.example.com-x.test/' ),
			'ポート違い'          => array( 'https://wp.example.com:8080/x', 'https://wp.example.com:8080/x' ),
			'クエリ内に埋め込まれたURL' => array( 'https://cdn.test/?u=https://wp.example.com/x', 'https://cdn.test/?u=https://wp.example.com/x' ),
			'パス内に埋め込まれたURL'  => array( 'https://cdn.test/https://wp.example.com/x', 'https://cdn.test/https://wp.example.com/x' ),
		);
	}

	/**
	 * レコードの content 内のURLが置換される
	 *
	 * @dataProvider data_content
	 *
	 * @param string $input    入力テキスト。
	 * @param string $expected 期待するテキスト。
	 * @return void
	 */
	public function test_rewrite_post_records_content( $input, $expected ) {
		$records = $this->rewriter()->rewrite_post_records( array( array( 'content' => $input ) ) );
		$this->assertSame( $expected, $records[0]['content'] );
	}

	/**
	 * Content が無い・文字列でないレコードはそのまま返す
	 *
	 * @return void
	 */
	public function test_rewrite_post_records_ignores_invalid_records() {
		$input = array( array( 'content' => null ), 'x', array( 'objectID' => '1-0' ) );
		$this->assertSame( $input, $this->rewriter()->rewrite_post_records( $input ) );
	}

	/**
	 * タームとユーザーのレコードが置換される
	 *
	 * @return void
	 */
	public function test_rewrite_term_and_user_records() {
		$rewriter = $this->rewriter();

		$term = $rewriter->rewrite_term_record( array( 'permalink' => 'https://wp.example.com/category/news/' ) );
		$this->assertSame( 'https://www.example.com/category/news/', $term['permalink'] );

		$user = $rewriter->rewrite_user_record(
			array(
				'posts_url' => 'https://wp.example.com/author/admin/',
				'user_url'  => 'https://other.test/',
			)
		);
		$this->assertSame( 'https://www.example.com/author/admin/', $user['posts_url'] );
		$this->assertSame( 'https://other.test/', $user['user_url'] );
	}

	/**
	 * サブディレクトリ設置の場合、配下のパスのみ置換される
	 *
	 * @return void
	 */
	public function test_subdirectory_install() {
		update_option( 'home', 'https://example.com/wp' );
		$rewriter = $this->rewriter();

		$attrs = $rewriter->rewrite_post_attrs( array( 'permalink' => 'https://example.com/wp-admin/' ) );
		$this->assertSame( 'https://example.com/wp-admin/', $attrs['permalink'] );

		$records = $rewriter->rewrite_post_records( array( array( 'content' => 'a https://example.com/wp/x b' ) ) );
		$this->assertSame( 'a https://www.example.com/x b', $records[0]['content'] );
	}

	/**
	 * 公開URLが設定されている場合、wp-search-with-algolia のフィルター経由で置換される
	 *
	 * @return void
	 */
	public function test_register_hooks_applies_filters() {
		$rewriter = $this->rewriter();
		$rewriter->register_hooks();

		$attrs = apply_filters( 'algolia_post_shared_attributes', array( 'permalink' => 'https://wp.example.com/a/' ), self::factory()->post->create_and_get() );
		$this->assertSame( 'https://www.example.com/a/', $attrs['permalink'] );

		$records = apply_filters( 'algolia_searchable_post_records', array( array( 'content' => 'https://wp.example.com/b/' ) ), self::factory()->post->create_and_get() );
		$this->assertSame( 'https://www.example.com/b/', $records[0]['content'] );

		remove_all_filters( 'algolia_post_shared_attributes' );
		remove_all_filters( 'algolia_searchable_post_records' );
	}

	/**
	 * 公開URLが未設定の場合はフックを登録しない
	 *
	 * @return void
	 */
	public function test_register_hooks_skipped_without_public_url() {
		update_option( Algolia_Static_URL_Settings::OPTION_NAME, '' );
		$rewriter = $this->rewriter();
		$rewriter->register_hooks();

		$this->assertFalse( has_filter( 'algolia_post_shared_attributes', array( $rewriter, 'rewrite_post_attrs' ) ) );
	}
}
