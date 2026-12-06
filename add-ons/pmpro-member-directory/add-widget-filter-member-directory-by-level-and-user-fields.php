<?php
/**
 * This recipe adds a widget to the Member Directory page that lets visitors filter
 * the directory by membership level, a custom user field, and a numeric range.
 * Requires PMPro Membership Directory v2.0+.
 *
 * The example user fields are `dog_coat_color` (a single-value field) and
 * `dog_weight` (a number). Update the field names, labels, and option values
 * in the widget and in the SQL filter to match your own user fields.
 *
 * title: Filter the member directory with a sidebar widget
 * layout: snippet
 * collection: pmpro-member-directory
 * category: directory, widget
 * link: https://www.paidmembershipspro.com/allow-users-to-filter-results-in-your-member-directory/
 *
 * You can add this recipe to your site by creating a custom plugin
 * or using the Code Snippets plugin available for free in the WordPress repository.
 * Read this companion article for step-by-step directions on either method.
 * https://www.paidmembershipspro.com/create-a-plugin-for-pmpro-customizations/
 */

/**
 * Widget for filtering the directory by membership level, coat color, and weight.
 */
class My_PMPro_Directory_Widget extends WP_Widget {

	/**
	 * Sets up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'my_pmpro_directory_widget',
			'My PMPro Directory Widget',
			array( 'description' => 'Filter the PMPro Member Directory' )
		);
	}

	/**
	 * Code that runs on the frontend.
	 *
	 * Modify the content in the <li> tags to create filter inputs in the sidebar.
	 */
	public function widget( $args, $instance ) {
		// Only show the widget on a page that contains the directory, whether it is
		// added with the shortcode or the block.
		global $post;
		$current_post = is_a( $post, 'WP_Post' ) ? $post : get_queried_object();
		if ( ! is_a( $current_post, 'WP_Post' )
			|| ( ! has_shortcode( $current_post->post_content, 'pmpro_member_directory' )
				&& ! has_block( 'pmpro-member-directory/directory', $current_post->post_content ) ) ) {
			return;
		}

		// Values already chosen, so the form can show them as selected.
		$selected_levels = isset( $_REQUEST['membership_levels'] ) && is_array( $_REQUEST['membership_levels'] )
			? array_map( 'intval', wp_unslash( $_REQUEST['membership_levels'] ) )
			: array();
		$selected_colors = isset( $_REQUEST['coat_color'] ) && is_array( $_REQUEST['coat_color'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['coat_color'] ) )
			: array();
		$max_weight = isset( $_REQUEST['max_weight'] ) && is_numeric( $_REQUEST['max_weight'] ) ? $_REQUEST['max_weight'] : '';
		$min_weight = isset( $_REQUEST['min_weight'] ) && is_numeric( $_REQUEST['min_weight'] ) ? $_REQUEST['min_weight'] : '';

		// Submit to the directory page and keep its query args (e.g. page_id on plain permalinks) and any directory search.
		$action_url    = get_permalink( $current_post );
		$hidden_fields = array();
		wp_parse_str( (string) wp_parse_url( $action_url, PHP_URL_QUERY ), $hidden_fields );
		if ( ! empty( $_REQUEST['ps'] ) ) {
			$hidden_fields['ps'] = sanitize_text_field( wp_unslash( $_REQUEST['ps'] ) );
		}
		if ( ! empty( $_REQUEST['limit'] ) ) {
			$hidden_fields['limit'] = intval( $_REQUEST['limit'] );
		}

		echo $args['before_widget'] . $args['before_title'] . 'Filter Directory' . $args['after_title'];
		?>
		<form method="get" action="<?php echo esc_url( $action_url ); ?>">
			<?php
			foreach ( $hidden_fields as $hidden_name => $hidden_value ) {
				?>
				<input type="hidden" name="<?php echo esc_attr( $hidden_name ); ?>" value="<?php echo esc_attr( $hidden_value ); ?>" />
				<?php
			}
			?>
			<ul>
				<li>
					<strong>Membership Level:</strong><br/>
					<?php
					foreach ( pmpro_getAllLevels() as $level ) {
						?>
						<label>
							<input type="checkbox" name="membership_levels[]" value="<?php echo esc_attr( $level->id ); ?>" <?php checked( in_array( (int) $level->id, $selected_levels, true ) ); ?> />
							<?php echo esc_html( $level->name ); ?>
						</label><br/>
						<?php
					}
					?>
				</li>
				<li>
					<strong>Dog Coat Color:</strong><br/>
					<?php
					// Set up values to filter for.
					$colors = array(
						'brown'  => 'Brown',
						'black'  => 'Black',
						'white'  => 'White',
						'gold'   => 'Gold',
						'yellow' => 'Yellow',
						'grey'   => 'Grey',
					);
					foreach ( $colors as $key => $value ) {
						?>
						<label>
							<input type="checkbox" name="coat_color[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $selected_colors, true ) ); ?> />
							<?php echo esc_html( $value ); ?>
						</label><br/>
						<?php
					}
					?>
				</li>
				<li>
					<strong>Dog Weight (lbs):</strong><br/>
					<label>Max</label><br/>
					<input type="text" name="max_weight" value="<?php echo esc_attr( $max_weight ); ?>"><br/>
					<label>Min</label><br/>
					<input type="text" name="min_weight" value="<?php echo esc_attr( $min_weight ); ?>"><br/>
				</li>
				<li><input type="submit" value="Filter"></li>
			</ul>
		</form>
		<?php
		echo $args['after_widget'];
	}
}

/**
 * Check $_REQUEST for parameters from the widget and add them to the directory SQL query.
 */
function my_pmpro_directory_widget_filter_sql_parts( $sql_parts, $levels, $s, $pn, $limit, $start, $end, $order_by, $order ) {
	global $wpdb;

	// Filter results based on membership level if any levels were selected.
	if ( ! empty( $_REQUEST['membership_levels'] ) && is_array( $_REQUEST['membership_levels'] ) ) {
		$level_ids = array_filter( array_map( 'intval', wp_unslash( $_REQUEST['membership_levels'] ) ) );
		if ( ! empty( $level_ids ) ) {
			// The user's membership level is already joined as `mu`, so no extra JOIN is needed.
			$placeholders        = implode( ',', array_fill( 0, count( $level_ids ), '%d' ) );
			$sql_parts['WHERE'] .= $wpdb->prepare( " AND mu.membership_id IN ($placeholders) ", $level_ids );
		}
	}

	// Filter results based on coat color if any colors were selected.
	if ( ! empty( $_REQUEST['coat_color'] ) && is_array( $_REQUEST['coat_color'] ) ) {
		$colors = array_filter( array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['coat_color'] ) ) );
		if ( ! empty( $colors ) ) {
			$sql_parts['JOIN']  .= " LEFT JOIN $wpdb->usermeta um_coat_color ON um_coat_color.meta_key = 'dog_coat_color' AND u.ID = um_coat_color.user_id ";
			$placeholders        = implode( ',', array_fill( 0, count( $colors ), '%s' ) );
			$sql_parts['WHERE'] .= $wpdb->prepare( " AND um_coat_color.meta_value IN ($placeholders) ", $colors );
		}
	}

	// Filter results based on weight. The JOIN is added once, after both bounds are known.
	$join_weight = false;
	if ( isset( $_REQUEST['max_weight'] ) && is_numeric( $_REQUEST['max_weight'] ) ) {
		$join_weight        = true;
		$sql_parts['WHERE'] .= $wpdb->prepare( ' AND um_dog_weight.meta_value <= %f ', (float) $_REQUEST['max_weight'] );
	}
	if ( isset( $_REQUEST['min_weight'] ) && is_numeric( $_REQUEST['min_weight'] ) ) {
		$join_weight        = true;
		$sql_parts['WHERE'] .= $wpdb->prepare( ' AND um_dog_weight.meta_value >= %f ', (float) $_REQUEST['min_weight'] );
	}
	if ( $join_weight ) {
		$sql_parts['JOIN'] .= " LEFT JOIN $wpdb->usermeta um_dog_weight ON um_dog_weight.meta_key = 'dog_weight' AND u.ID = um_dog_weight.user_id ";
	}

	return $sql_parts;
}
add_filter( 'pmpro_member_directory_sql_parts', 'my_pmpro_directory_widget_filter_sql_parts', 10, 9 );

/**
 * Registers the widget.
 */
function my_pmpro_register_directory_widget() {
	register_widget( 'My_PMPro_Directory_Widget' );
}
add_action( 'widgets_init', 'my_pmpro_register_directory_widget' );

/**
 * Remember the filters being used while using the "Next" and "Previous" buttons.
 */
function my_pmpromd_pagination_url_filter_directory( $query_args ) {
	$directory_filters = array( 'membership_levels', 'coat_color', 'max_weight', 'min_weight' );
	foreach ( $directory_filters as $directory_filter ) {
		// Skip missing or blank filters, but keep a weight of 0.
		if ( ! isset( $_REQUEST[ $directory_filter ] ) || '' === $_REQUEST[ $directory_filter ] || array() === $_REQUEST[ $directory_filter ] ) {
			continue;
		}
		$value = wp_unslash( $_REQUEST[ $directory_filter ] );
		if ( is_array( $value ) ) {
			$query_args[ $directory_filter ] = array_map( 'sanitize_text_field', $value );
		} else {
			$query_args[ $directory_filter ] = sanitize_text_field( $value );
		}
	}
	return $query_args;
}
add_filter( 'pmpromd_pagination_url', 'my_pmpromd_pagination_url_filter_directory' );
