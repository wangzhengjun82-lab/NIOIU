<?php
/**
 * Limit customization to regular HTML5 comments. Core still walks the tree,
 * handles pings and filters the text of unapproved comments.
 *
 * @package Tenkinoko
 */

defined( 'ABSPATH' ) || exit;

class Tenkinoko_Comment_Walker extends Walker_Comment {
	private $visible = array();
	private $author_id;

	public function __construct( $post, $comments ) {
		$this->author_id = (int) $post->post_author;
		$users           = array();
		foreach ( $comments as $item ) {
			if ( '1' === (string) $item->comment_approved && (int) $item->comment_post_ID === (int) $post->ID ) {
				$this->visible[ $item->comment_ID ] = $item;
			}
			if ( $item->user_id ) {
				$users[] = (int) $item->user_id;
			}
		}
		if ( $users ) {
			cache_users( array_unique( $users ) );
		}
		// Prime only the attachments referenced by this comment page.
		if ( get_option( 'show_avatars' ) && get_option( 'tenkinoko_avatar_ready' ) ) {
			$portraits = array();
			foreach ( $comments as $item ) {
				$pin = get_comment_meta( $item->comment_ID, '_tenkinoko_avatar_id', true );
				if ( is_numeric( $pin ) ) {
					$portraits[ $pin ] = (int) $pin;
				}
			}
			if ( $portraits ) {
				_prime_post_caches( array_values( $portraits ), false, true );
			}
		}
	}

	private function avatar( $comment, $size ) {
		if ( ! $size ) {
			return;
		}
		$image = get_avatar( $comment, $size, '', '', array( 'loading' => 'lazy', 'decoding' => 'async' ) );
		if ( ! $image ) {
			return;
		}
		?>
		<span class="tk-avatar" aria-hidden="true"><?php echo $image; ?></span>
		<?php
	}

	protected function html5_comment( $comment, $depth, $args ) {
		$id        = (int) $comment->comment_ID;
		$user      = (int) $comment->user_id;
		$is_author = $user > 0 && $user === $this->author_id && get_userdata( $user );
		$parent    = $this->visible[ $comment->comment_parent ] ?? null;
		$pending   = '0' === (string) $comment->comment_approved;
		$tag       = 'div' === $args['style'] ? 'div' : 'li';
		$classes   = get_comment_class( $this->has_children ? 'parent' : '', $comment );
		// A public display name is sufficient. Do not include account slugs in the markup.
		$classes = preg_grep( '/^comment-author-/', $classes, PREG_GREP_INVERT );
		?>
		<<?php echo $tag; ?> id="comment-<?php echo $id; ?>" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
			<article id="div-comment-<?php echo $id; ?>" class="comment-body" aria-labelledby="tk-writer-<?php echo $id; ?>">
				<header class="comment-meta">
					<?php $this->avatar( $comment, (int) $args['avatar_size'] ); ?>
					<div class="tk-comment-byline">
						<div class="comment-author vcard">
							<b class="fn" id="tk-writer-<?php echo $id; ?>"><?php echo $pending ? esc_html( get_comment_author( $comment ) ) : get_comment_author_link( $comment ); ?></b>
							<?php if ( $is_author ) : ?>
								<span class="tk-writer"><?php esc_html_e( '作者', 'tenkinoko' ); ?></span>
							<?php endif; ?>
							<?php if ( $parent ) : ?>
								<a class="tk-parent" href="#comment-<?php echo (int) $parent->comment_ID; ?>"><?php
									/* translators: %s: name of the parent comment author on this page. */
									printf( esc_html__( '回复 @%s', 'tenkinoko' ), esc_html( get_comment_author( $parent ) ) );
								?></a>
							<?php endif; ?>
						</div>
						<div class="comment-metadata">
							<a href="<?php echo esc_url( get_comment_link( $comment, $args ) ); ?>"><time datetime="<?php echo esc_attr( get_comment_time( 'c' ) ); ?>"><?php echo esc_html( get_comment_date() . ' ' . get_comment_time() ); ?></time></a>
							<?php edit_comment_link( __( '编辑', 'tenkinoko' ), ' <span class="edit-link">', '</span>' ); ?>
						</div>
					</div>
					<?php
					if ( ! $pending ) {
						comment_reply_link(
							array_merge(
								$args,
								array(
									'add_below' => 'div-comment',
									'depth'     => $depth,
									'before'    => '<div class="reply">',
									'after'     => '</div>',
								)
							),
							$comment
						);
					}
					?>
				</header>
				<?php if ( $pending ) : ?>
					<p class="comment-awaiting-moderation"><?php esc_html_e( '正在等待审核，审核通过后公开。', 'tenkinoko' ); ?></p>
				<?php endif; ?>
				<div class="comment-content"><?php comment_text(); ?></div>
			</article>
		<?php
	}
}
