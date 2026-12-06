<?php
/**
 * This recipe adds a widget to the Member Directory page that lets visitors filter
 * the directory by a user field that stores multiple values (a select2 or grouped checkbox field).
 * Requires PMPro Membership Directory v2.0+.
 *
 * The example user field is `areasofpractice`. Update the field name and the
 * option values in the widget and in the SQL filter to match your own user field.
 * The option values must match the values stored for the field, not their labels.
 * Values saved through the profile or checkout are stored as a serialized array.
 * Values added by CSV import are stored as a comma-separated list, which this filter also matches.
 *
 * title: Filter the member directory by a multi-value user field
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
 * Widget for filtering the directory by areas of practice.
 */
class My_PMPro_Multi_Value_Directory_Widget extends WP_Widget {

	/**
	 * Sets up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'my_pmpro_multi_value_directory_widget',
			'My PMPro Areas of Practice Directory Widget',
			array( 'description' => 'Filter the PMPro Member Directory by areas of practice' )
		);
	}

	/**
	 * Code that runs on the frontend.
	 *
	 * Modify the $areas array to match the options of your user field.
	 */
	public function widget( $args, $instance ) {
		// Only show the widget on a page that contains the directory shortcode or block.
		global $post;
		$current_post = is_a( $post, 'WP_Post' ) ? $post : get_queried_object();
		if ( ! is_a( $current_post, 'WP_Post' )
			|| ( ! has_shortcode( $current_post->post_content, 'pmpro_member_directory' )
				&& ! has_block( 'pmpro-member-directory/directory', $current_post->post_content ) ) ) {
			return;
		}

		$selected_areas = isset( $_REQUEST['areasofpractice'] ) && is_array( $_REQUEST['areasofpractice'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['areasofpractice'] ) )
			: array();

		// Stored value => label shown in the widget.
		$areas = array(
			'Corporate'   => 'Corporate',
			'Family'      => 'Family',
			'Immigration' => 'Immigration',
			'Real Estate' => 'Real Estate',
			'Tax'         => 'Tax',
		);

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
					<strong>Areas of Practice:</strong><br/>
					<?php
					foreach ( $areas as $key => $value ) {
						?>
						<label>
							<input type="checkbox" name="areasofpractice[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $selected_areas, true ) ); ?> />
							<?php echo esc_html( $value ); ?>
						</label><br/>
						<?php
					}
					?>
				</li>
				<li><input type="submit" value="Filter"></li>
			</ul>
		</form>
		<?php
		echo $args['after_widget'];
	}
}

/**
 * Registers the widget.
 */
function my_pmpromd_register_multi_value_directory_widget() {
	register_widget( 'My_PMPro_Multi_Value_Directory_Widget' );
}
add_action( 'widgets_init', 'my_pmpromd_register_multi_value_directory_widget' );

/**
 * Filter directory results to members who have any of the selected areas of practice.
 */
function my_pmpromd_multi_value_filter_sql_parts( $sql_parts, $levels, $s, $pn, $limit, $start, $end, $order_by, $order ) {
	global $wpdb;

	if ( empty( $_REQUEST['areasofpractice'] ) || ! is_array( $_REQUEST['areasofpractice'] ) ) {
		return $sql_parts;
	}

	$areas = array_filter( array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['areasofpractice'] ) ) );
	if ( empty( $areas ) ) {
		return $sql_parts;
	}

	$sql_parts['JOIN'] .= " LEFT JOIN $wpdb->usermeta um_areasofpractice ON um_areasofpractice.meta_key = 'areasofpractice' AND u.ID = um_areasofpractice.user_id ";

	// Match whole values only (e.g. "Tax" won't match "Taxation"), whether the field is stored
	// as a serialized array or, after a CSV import, as a single value or comma-separated list.
	$matches = array();
	foreach ( $areas as $area ) {
		$like      = $wpdb->esc_like( $area );
		$matches[] = $wpdb->prepare(
			'um_areasofpractice.meta_value = %s
			OR um_areasofpractice.meta_value LIKE %s
			OR um_areasofpractice.meta_value LIKE %s
			OR um_areasofpractice.meta_value LIKE %s
			OR um_areasofpractice.meta_value LIKE %s
			OR um_areasofpractice.meta_value LIKE %s
			OR um_areasofpractice.meta_value LIKE %s',
			$area,
			'%"' . $like . '"%',
			$like . ',%',
			'%,' . $like,
			'%, ' . $like,
			'%,' . $like . ',%',
			'%, ' . $like . ',%'
		);
	}

	// Strip the placeholder token prepare() puts in place of %, which changes on every request and would break the directory's query cache.
	$sql_parts['WHERE'] .= $wpdb->remove_placeholder_escape( ' AND ( ' . implode( ' OR ', $matches ) . ' ) ' );

	return $sql_parts;
}
add_filter( 'pmpro_member_directory_sql_parts', 'my_pmpromd_multi_value_filter_sql_parts', 10, 9 );

/**
 * Remember the filter being used while using the "Next" and "Previous" buttons.
 */
function my_pmpromd_pagination_url_filter_multi_value( $query_args ) {
	if ( ! empty( $_REQUEST['areasofpractice'] ) && is_array( $_REQUEST['areasofpractice'] ) ) {
		$query_args['areasofpractice'] = array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['areasofpractice'] ) );
	}
	return $query_args;
}
add_filter( 'pmpromd_pagination_url', 'my_pmpromd_pagination_url_filter_multi_value' );
