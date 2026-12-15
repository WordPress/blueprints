<?php
/*
Plugin Name: Fancy Dashboard Widget
Description: A dashboard overview with site statistics, recent posts, and quick links.
Version: 1.1.0
Author: Muryam
License: GPL-2.0+
*/

defined( 'ABSPATH' ) || exit;

class Fancy_Dashboard_Widget {
	public function __construct() {
		add_action( 'wp_dashboard_setup', array( $this, 'add_dashboard_widget' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );
	}

	public function add_dashboard_widget() {
		wp_add_dashboard_widget(
			'fancy_dashboard_widget',
			__( 'Site overview', 'fancy-dashboard-widget' ),
			array( $this, 'render_widget_content' ),
			null,
			null,
			'normal',
			'high'
		);
	}

	public function enqueue_styles( $hook ) {
		if ( 'index.php' === $hook && 'dashboard' === get_current_screen()->id ) {
			wp_enqueue_style( 'fancy-dashboard-widget', plugins_url( 'widget.css', __FILE__ ), array( 'dashicons' ), '1.1.0' );
		}
	}

	private function render_stat( $icon, $label, $count, $url ) {
		?>
		<li>
			<?php if ( $url ) : ?>
				<a href="<?php echo esc_url( $url ); ?>">
			<?php endif; ?>
			<span class="dashicons dashicons-<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
			<span><?php echo esc_html( $label ); ?></span>
			<strong><?php echo esc_html( number_format_i18n( $count ) ); ?></strong>
			<?php if ( $url ) : ?>
				</a>
			<?php endif; ?>
		</li>
		<?php
	}

	public function render_widget_content() {
		$recent_posts = get_posts( array( 'numberposts' => 5 ) );
		?>
		<ul class="site-stats">
			<?php
			$this->render_stat(
				'admin-post',
				__( 'Published posts', 'fancy-dashboard-widget' ),
				wp_count_posts()->publish,
				current_user_can( 'edit_posts' ) ? admin_url( 'edit.php?post_status=publish' ) : ''
			);
			$this->render_stat(
				'groups',
				__( 'Users', 'fancy-dashboard-widget' ),
				count_users()['total_users'],
				current_user_can( 'list_users' ) ? admin_url( 'users.php' ) : ''
			);
			$this->render_stat(
				'admin-comments',
				__( 'Comments', 'fancy-dashboard-widget' ),
				wp_count_comments()->all,
				current_user_can( 'moderate_comments' ) ? admin_url( 'edit-comments.php' ) : ''
			);
			?>
		</ul>
		<div class="recent-posts-header">
			<h3><?php esc_html_e( 'Recent posts', 'fancy-dashboard-widget' ); ?></h3>
			<?php if ( current_user_can( get_post_type_object( 'post' )->cap->create_posts ) ) : ?>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>">
					<?php esc_html_e( 'New post', 'fancy-dashboard-widget' ); ?>
				</a>
			<?php endif; ?>
		</div>
		<?php if ( empty( $recent_posts ) ) : ?>
			<p><?php esc_html_e( 'No published posts yet.', 'fancy-dashboard-widget' ); ?></p>
		<?php else : ?>
			<ul class="recent-posts">
				<?php foreach ( $recent_posts as $post ) : ?>
					<li>
						<a href="<?php echo esc_url( get_permalink( $post ) ); ?>">
							<?php echo _draft_or_post_title( $post ); ?>
						</a>
						<time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>">
							<?php echo esc_html( get_the_date( '', $post ) ); ?>
						</time>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php
	}
}

new Fancy_Dashboard_Widget();
