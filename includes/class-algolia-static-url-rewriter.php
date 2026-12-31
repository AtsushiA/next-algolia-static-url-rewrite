<?php
/**
 * Algolia へ送信するレコード内の URL を置換するクラス。
 *
 * @package NExT_Algolia_Static_URL_Rewrite
 */

defined( 'ABSPATH' ) || exit;

/**
 * 動作 URL を静的公開 URL に置換するクラス。
 *
 * 各フィルターのコールバックはレコード配列のみを扱うため、受け取る引数は 1 つに限定している。
 */
class Algolia_Static_URL_Rewriter {

	/**
	 * WordPress の動作URL（末尾スラッシュなし）。
	 *
	 * @var string
	 */
	private string $wp_url;

	/**
	 * 静的サイトの公開URL（末尾スラッシュなし）。
	 *
	 * @var string
	 */
	private string $public_url;

	/**
	 * 動作URLと公開URLを読み込む。
	 */
	public function __construct() {
		$this->wp_url     = untrailingslashit( home_url() );
		$this->public_url = untrailingslashit( (string) get_option( Algolia_Static_URL_Settings::OPTION_NAME, '' ) );
	}

	/**
	 * 公開URLが設定されている場合のみフックを登録する。
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		if ( '' === $this->wp_url || '' === $this->public_url ) {
			return;
		}

		// 投稿・固定ページ等（posts index）。
		add_filter( 'algolia_post_shared_attributes', array( $this, 'rewrite_post_attrs' ) );

		// searchable posts index（全投稿タイプをまとめたインデックス）。
		add_filter( 'algolia_searchable_post_shared_attributes', array( $this, 'rewrite_post_attrs' ) );

		// 分割後の各レコードの本文（content）。
		add_filter( 'algolia_post_records', array( $this, 'rewrite_post_records' ) );
		add_filter( 'algolia_searchable_post_records', array( $this, 'rewrite_post_records' ) );

		// タクソノミー（カテゴリー・タグ等）。
		add_filter( 'algolia_term_record', array( $this, 'rewrite_term_record' ) );

		// ユーザー（著者アーカイブ）。
		add_filter( 'algolia_user_record', array( $this, 'rewrite_user_record' ) );
	}

	/**
	 * 投稿の shared attributes 内の permalink / images / post_author.user_url / post_excerpt を置換する。
	 *
	 * @param array<string, mixed> $attrs 投稿の shared attributes。
	 * @return array<string, mixed>
	 */
	public function rewrite_post_attrs( array $attrs ): array {
		if ( isset( $attrs['permalink'] ) && is_string( $attrs['permalink'] ) ) {
			$attrs['permalink'] = $this->replace( $attrs['permalink'] );
		}
		if ( isset( $attrs['images'] ) && is_array( $attrs['images'] ) ) {
			$attrs['images'] = $this->replace_in_array( $attrs['images'] );
		}
		if ( isset( $attrs['post_author'] ) && is_array( $attrs['post_author'] )
			&& isset( $attrs['post_author']['user_url'] ) && is_string( $attrs['post_author']['user_url'] ) ) {
			$attrs['post_author']['user_url'] = $this->replace( $attrs['post_author']['user_url'] );
		}
		// 抜粋は the_excerpt を通した HTML のため、href 等に含まれる URL も置換する。
		if ( isset( $attrs['post_excerpt'] ) && is_string( $attrs['post_excerpt'] ) ) {
			$attrs['post_excerpt'] = $this->replace_in_text( $attrs['post_excerpt'] );
		}
		return $attrs;
	}

	/**
	 * 分割後の各レコードの content 内に含まれる URL を置換する。
	 *
	 * 本文は wp-search-with-algolia がタグ除去してから分割するため、
	 * 対象はテキストとして書かれた URL（自動リンク前の URL 等）となる。
	 *
	 * @param array<int|string, mixed> $records 投稿のレコード一覧。
	 * @return array<int|string, mixed>
	 */
	public function rewrite_post_records( array $records ): array {
		foreach ( $records as $i => $record ) {
			if ( is_array( $record ) && isset( $record['content'] ) && is_string( $record['content'] ) ) {
				$record['content'] = $this->replace_in_text( $record['content'] );
				$records[ $i ]     = $record;
			}
		}
		return $records;
	}

	/**
	 * タームレコード内の permalink を置換する。
	 *
	 * @param array<string, mixed> $record タームのレコード。
	 * @return array<string, mixed>
	 */
	public function rewrite_term_record( array $record ): array {
		if ( isset( $record['permalink'] ) && is_string( $record['permalink'] ) ) {
			$record['permalink'] = $this->replace( $record['permalink'] );
		}
		return $record;
	}

	/**
	 * ユーザーレコード内の posts_url / user_url を置換する。
	 *
	 * @param array<string, mixed> $record ユーザーのレコード。
	 * @return array<string, mixed>
	 */
	public function rewrite_user_record( array $record ): array {
		foreach ( array( 'posts_url', 'user_url' ) as $key ) {
			if ( isset( $record[ $key ] ) && is_string( $record[ $key ] ) ) {
				$record[ $key ] = $this->replace( $record[ $key ] );
			}
		}
		return $record;
	}

	/**
	 * URL が WordPress 動作URLで始まる場合のみ、その先頭部分を公開URLに置換する。
	 *
	 * 文字列中の任意位置を置換すると、`https://wp.example.com.evil.test/` のような
	 * 別ホストや、クエリ文字列に埋め込まれた URL まで書き換えてしまうため、
	 * 先頭一致かつ直後がパス・クエリ・フラグメントの区切り（または終端）の場合に限定する。
	 *
	 * @param string $url 置換対象の URL。
	 * @return string
	 */
	private function replace( string $url ): string {
		$len = strlen( $this->wp_url );
		if ( strncmp( $url, $this->wp_url, $len ) !== 0 ) {
			return $url;
		}
		$next = substr( $url, $len, 1 );
		if ( '' !== $next && ! in_array( $next, array( '/', '?', '#' ), true ) ) {
			return $url;
		}
		return $this->public_url . substr( $url, $len );
	}

	/**
	 * テキスト・HTML 中に出現する WordPress 動作URLを公開URLに置換する。
	 *
	 * 単純な部分一致では別ホストや他 URL のクエリに埋め込まれた URL まで書き換えるため、
	 * 次の条件を満たす出現のみを置換する。
	 * - 直前が URL の一部になり得る文字（英数字・`.` `+` `-` `/` `=` `%` `&` `?` `:` 等）でない
	 * - 直後がホスト名・パスの続き（英数字・`-` `_` `:` `@`、または `.` + 英数字）でない
	 *
	 * @param string $text 置換対象のテキストまたは HTML。
	 * @return string
	 */
	private function replace_in_text( string $text ): string {
		if ( false === strpos( $text, $this->wp_url ) ) {
			return $text;
		}
		$pattern = '~(?<![\w.+\-/=%&?:#@])' . preg_quote( $this->wp_url, '~' ) . '(?![\w\-:@]|\.[\w\-])~';
		$result  = preg_replace_callback(
			$pattern,
			fn() => $this->public_url,
			$text
		);
		return is_string( $result ) ? $result : $text;
	}

	/**
	 * 配列内の文字列値を再帰的に置換する。
	 *
	 * @param array<int|string, mixed> $data 置換対象の配列。
	 * @return array<int|string, mixed>
	 */
	private function replace_in_array( array $data ): array {
		foreach ( $data as $key => $value ) {
			if ( is_string( $value ) ) {
				$data[ $key ] = $this->replace( $value );
			} elseif ( is_array( $value ) ) {
				$data[ $key ] = $this->replace_in_array( $value );
			}
		}
		return $data;
	}
}
