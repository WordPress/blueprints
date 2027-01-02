<?php
/**
 * Keep student contact details and unpublished feedback out of posts and feeds.
 *
 * @package PersonalTrainerSessions
 */

namespace Playground\Trainer;

defined( 'ABSPATH' ) || exit;

/**
 * Create the private table for reviews and contact messages.
 */
function install_feedback() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta(
		"CREATE TABLE {$wpdb->prefix}pt_feedback (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		kind varchar(10) NOT NULL,
		status varchar(12) NOT NULL,
		received_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		name varchar(100) NOT NULL,
		email varchar(254) NOT NULL,
		body text NOT NULL,
		class_type varchar(32) NOT NULL DEFAULT '',
		session_id bigint(20) unsigned NOT NULL DEFAULT 0,
		rating tinyint unsigned NOT NULL DEFAULT 0,
		consent tinyint(1) NOT NULL DEFAULT 0,
		sample tinyint(1) NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		KEY inbox (kind,status)
	) {$wpdb->get_charset_collate()};"
	);
}

/**
 * Add sample reviews once.
 *
 * @throws \RuntimeException If a sample review cannot be saved.
 */
function seed_reviews() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check the private feedback table before seeding to avoid duplicate reviews.
	if ( $wpdb->get_var( "SELECT id FROM {$wpdb->prefix}pt_feedback WHERE sample = 1 LIMIT 1" ) ) {
		return;
	}
	$examples = array(
		'private'      => array( 'Jules K.', 'We practiced the same lift from three different angles. Now I know what to look for when I train on my own.' ),
		'conditioning' => array( 'Devon T.', 'I started with the shorter intervals. By week four I could finish the last round with the rest of the group.' ),
		'strength'     => array( 'Amelia B.', 'I used to skip the weights at my gym. After two classes I could pick up a kettlebell and start my own warmup.' ),
	);
	$now      = current_time( 'mysql' );
	foreach ( $examples as $type => list( $name, $body ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Insert sample rows into the private feedback table.
		$saved = $wpdb->insert(
			$wpdb->prefix . 'pt_feedback',
			array(
				'kind'        => 'review',
				'status'      => 'approved',
				'received_at' => $now,
				'updated_at'  => $now,
				'name'        => $name,
				'email'       => '',
				'body'        => $body,
				'class_type'  => $type,
				'rating'      => 5,
				'consent'     => 1,
				'sample'      => 1,
			)
		);
		if ( ! $saved ) {
			throw new \RuntimeException( 'Could not create the sample reviews.' );
		}
	}
}

/**
 * Get approved reviews with permission to publish.
 *
 * @return array[] Public review fields, newest first.
 */
function public_reviews(): array {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read current consent and moderation status to avoid publishing withdrawn reviews.
	$rows = $wpdb->get_results(
		"SELECT name, class_type, rating, body, sample FROM {$wpdb->prefix}pt_feedback
		 WHERE kind = 'review' AND status = 'approved' AND consent = 1
		 ORDER BY updated_at DESC, id DESC"
	);
	return array_map(
		static fn( $row ) => array(
			'name'    => $row->name,
			'type'    => $row->class_type,
			'rating'  => (int) $row->rating,
			'comment' => $row->body,
			'sample'  => (bool) $row->sample,
		),
		$rows
	);
}

/**
 * Validate and store a student submission.
 *
 * @param bool $review Whether this is a review instead of a private message.
 */
function submit_feedback( bool $review ) {
	global $wpdb;
	check_request();
	$name  = sanitize_text_field( field( 'name' ) );
	$email = field( 'email' );
	$body  = sanitize_textarea_field( field( $review ? 'comment' : 'message' ) );
	$limit = $review ? 500 : 1500;
	if ( '' === $name || mb_strlen( $name ) > 100 || ! is_email( $email ) || strlen( $email ) > 254 ) {
		failure( 'Please enter a name and a valid email address.' );
	}
	if ( '' === $body || mb_strlen( $body ) > $limit ) {
		failure( "Please write between 1 and $limit characters." );
	}
	$now  = current_time( 'mysql' );
	$data = array(
		'kind'        => $review ? 'review' : 'message',
		'status'      => $review ? 'pending' : 'unread',
		'received_at' => $now,
		'updated_at'  => $now,
		'name'        => $name,
		'email'       => $email,
		'body'        => $body,
	);
	if ( $review ) {
		if ( '1' !== field( 'consent' ) || ! preg_match( '/^[1-5]$/', field( 'rating' ) ) ) {
			failure( 'Choose a star rating and allow the trainer to share your name and review.' );
		}
		// Read the class type from the completed schedule, never from the form.
		$session_id = field( 'session_id' );
		foreach ( sessions( true ) as $session ) {
			if ( (string) $session['id'] === $session_id ) {
				$data['session_id'] = $session['id'];
				$data['class_type'] = $session['type'];
				break;
			}
		}
		if ( ! isset( $data['session_id'] ) ) {
			failure( 'Choose a class that has already ended.' );
		}
		$data['rating']  = (int) field( 'rating' );
		$data['consent'] = 1;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Keep submissions in the private feedback table, outside public posts.
	if ( ! $wpdb->insert( $wpdb->prefix . 'pt_feedback', $data ) ) {
		failure( 'Could not save your submission. Please try again.', 500 );
	}
	wp_send_json_success(
		array(
			'message' => $review ? 'Thank you. Your review is awaiting approval.' : 'Your message was saved in the trainer’s inbox.',
		)
	);
}

foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $feedback_hook ) {
	add_action( $feedback_hook . 'pt_review', static fn() => submit_feedback( true ) );
	add_action( $feedback_hook . 'pt_message', static fn() => submit_feedback( false ) );
}

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'pt-sessions', 'Student Reviews', 'Reviews', 'manage_options', 'pt-reviews', static fn() => feedback_inbox( true ) );
		add_submenu_page( 'pt-sessions', 'Messages', 'Messages', 'manage_options', 'pt-messages', static fn() => feedback_inbox( false ) );
	},
	20
);

add_action(
	'admin_post_pt_moderate',
	static function () {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You cannot manage feedback.', '', 403 );
		}
		$id = (int) field( 'feedback_id' );
		check_admin_referer( 'pt_moderate_' . $id );
		$status = field( 'status' );
		if ( ! in_array( $status, array( 'approved', 'rejected', 'read', 'unread' ), true ) ) {
			wp_die( 'Invalid feedback status.', '', 400 );
		}
		$review = in_array( $status, array( 'approved', 'rejected' ), true );
		$where  = array(
			'id'   => $id,
			'kind' => $review ? 'review' : 'message',
		);
		if ( $review ) {
			$where['consent'] = 1;
		}
		$changes = array(
			'status'     => $status,
			'updated_at' => current_time( 'mysql' ),
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Apply moderation directly to the private table so changes take effect immediately.
		if ( false === $wpdb->update( $wpdb->prefix . 'pt_feedback', $changes, $where ) ) {
			wp_die( 'Could not update this entry. Please try again.', '', 500 );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . ( $review ? 'pt-reviews' : 'pt-messages' ) ) );
		exit;
	}
);

/**
 * Render the private feedback list.
 *
 * @param bool $review Whether to list reviews instead of messages.
 */
function feedback_inbox( bool $review ) {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'You cannot view feedback.', '', 403 );
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read current moderation and message status from the private inbox.
	$rows    = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}pt_feedback WHERE kind = %s ORDER BY id DESC",
			$review ? 'review' : 'message'
		)
	);
	$actions = $review ? array(
		'approved' => 'Approve',
		'rejected' => 'Reject',
	) : array(
		'read'   => 'Mark as read',
		'unread' => 'Mark as unread',
	);
	?>
	<div class="wrap">
		<h1><?php echo $review ? 'Student Reviews' : 'Messages'; ?></h1>
		<p><?php echo $review ? 'Approved reviews show the student’s chosen name, class, rating and comment. Email addresses stay private.' : 'Only administrators can read these messages. This demo sends no emails.'; ?></p>
		<div style="overflow-x:auto">
			<table class="widefat striped">
				<thead><tr><th>Received</th><th>From</th><th><?php echo $review ? 'Review' : 'Message'; ?></th><th>Status</th><th>Actions</th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="5"><?php echo $review ? 'No reviews yet.' : 'No messages yet.'; ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( mysql2date( 'M j, Y g:i A', $row->received_at ) ); ?></td>
						<td>
							<strong><?php echo esc_html( $row->name ); ?></strong><br>
							<?php if ( $row->sample ) : ?>
								Sample review
							<?php else : ?>
								<a href="mailto:<?php echo esc_attr( $row->email ); ?>"><?php echo esc_html( $row->email ); ?></a>
							<?php endif; ?>
						</td>
						<td style="min-width:16em;overflow-wrap:anywhere">
							<?php if ( $review ) : ?>
								<strong><?php echo esc_html( types()[ $row->class_type ]['name'] ); ?> · <?php echo (int) $row->rating; ?>/5</strong><br>
							<?php endif; ?>
							<?php echo nl2br( esc_html( $row->body ) ); ?>
						</td>
						<td><?php echo esc_html( ucfirst( $row->status ) ); ?></td>
						<td>
							<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
								<input type="hidden" name="action" value="pt_moderate">
								<input type="hidden" name="feedback_id" value="<?php echo (int) $row->id; ?>">
								<?php wp_nonce_field( 'pt_moderate_' . $row->id, '_wpnonce', false ); ?>
								<?php foreach ( $actions as $status => $label ) : ?>
									<?php if ( $row->status !== $status ) : ?>
										<button type="submit" class="button <?php echo 'approved' === $status ? 'button-primary' : ''; ?>" name="status" value="<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $label ); ?></button>
									<?php endif; ?>
								<?php endforeach; ?>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
	<?php
}
