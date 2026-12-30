<?php
/**
 * Plugin Name: Parcelwise at a glance
 * Description: A dashboard widget for Parcelwise: how many pickups are waiting (amber), done (green) or closed (grey), how many came in this week and in all, with a link to each list.
 * Author: Taje Thomas
 * License: GPL-2.0-or-later
 *
 * Colours follow one rule on every Taje Thomas concept site: green means done or confirmed,
 * amber means waiting on someone, grey means closed, and red is kept for real errors.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The lists on the dashboard. Each group counts entries whose status is one of its values;
 * 'meta' is the status field, or '' when the WordPress post status is the status.
 */
function parcelwise_glance_lists() {
	return array(
		array(
			'post_type' => 'pw_booking',
			'label'     => 'Pickup bookings',
			'meta'      => 'status',
			'statuses'  => array( 'publish' ),
			'groups'    => array(
				array(
					'label'  => 'New, waiting for pickup',
					'tone'   => 'pending',
					'values' => array( 'received' ),
				),
				array(
					'label'  => 'On the way',
					'tone'   => 'pending',
					'values' => array( 'picked_up', 'at_hub', 'out' ),
				),
				array(
					'label'  => 'Delivered',
					'tone'   => 'success',
					'values' => array( 'delivered' ),
				),
				array(
					'label'  => 'Cancelled',
					'tone'   => 'neutral',
					'values' => array( 'cancelled' ),
				),
			),
		),
	);
}

/** Background and text colours for a count pill (AA contrast). */
function parcelwise_glance_pill( $tone ) {
	$colours = array(
		'success' => 'background:#d1e7dd;color:#0f5132',
		'pending' => 'background:#fff3cd;color:#664d03',
		'neutral' => 'background:#e9ecef;color:#41464b',
	);
	return 'display:inline-block;min-width:1.6em;padding:2px 8px;border-radius:99px;font-weight:600;text-align:center;' . ( isset( $colours[ $tone ] ) ? $colours[ $tone ] : $colours['neutral'] );
}

/** How many entries of a list match the extra query arguments. */
function parcelwise_glance_count( $board, $extra = array() ) {
	$query = new WP_Query(
		array_merge(
			array(
				'post_type'              => $board['post_type'],
				'post_status'            => $board['statuses'],
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			),
			$extra
		)
	);
	return (int) $query->found_posts;
}

/** The query arguments for one group of statuses. */
function parcelwise_glance_group_args( $board, $values ) {
	if ( '' === $board['meta'] ) {
		return array( 'post_status' => $values );
	}
	return array(
		'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'key'     => $board['meta'],
				'value'   => $values,
				'compare' => 'IN',
			),
		),
	);
}

/** The widget. */
function parcelwise_glance_widget() {
	foreach ( parcelwise_glance_lists() as $board ) {
		if ( ! post_type_exists( $board['post_type'] ) ) {
			continue;
		}
		echo '<h3 style="margin:1em 0 .5em"><a href="' . esc_url( admin_url( 'edit.php?post_type=' . $board['post_type'] ) ) . '">' . esc_html( $board['label'] ) . '</a></h3>';
		echo '<table class="widefat striped"><tbody>';
		foreach ( $board['groups'] as $group ) {
			$n = parcelwise_glance_count( $board, parcelwise_glance_group_args( $board, $group['values'] ) );
			echo '<tr><td>' . esc_html( $group['label'] ) . '</td><td style="text-align:right"><span style="' . esc_attr( parcelwise_glance_pill( $n ? $group['tone'] : 'neutral' ) ) . '">' . (int) $n . '</span></td></tr>';
		}
		$week = parcelwise_glance_count( $board, array( 'date_query' => array( array( 'after' => '7 days ago' ) ) ) );
		$all  = parcelwise_glance_count( $board );
		echo '<tr><td>This week</td><td style="text-align:right">' . (int) $week . '</td></tr><tr><td>All</td><td style="text-align:right">' . (int) $all . '</td></tr>';
		echo '</tbody></table>';
	}
	echo '<p style="margin:.8em 0 0;color:#41464b">Amber means it is waiting on you. Green is done, grey is closed.</p>';
}

add_action(
	'wp_dashboard_setup',
	function () {
		if ( current_user_can( 'edit_posts' ) ) {
			wp_add_dashboard_widget( 'parcelwise_glance', 'Parcelwise at a glance', 'parcelwise_glance_widget' );
		}
	}
);
