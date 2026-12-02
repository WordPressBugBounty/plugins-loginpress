<?php
/**
 * LoginPress Dashboard Layout Trait
 *
 * Widget order / dashboard layout REST helpers for LoginPress_Dashboard.
 * Methods originally defined in `class-loginpress-dashboard.php`.
 *
 * @package   LoginPress
 * @subpackage Traits
 * @since     7.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! trait_exists( 'LoginPress_Dashboard_Layout_Trait' ) ) {
	/**
	 * LoginPress Dashboard Layout Trait
	 *
	 * Handles dashboard widget order and layout REST endpoints.
	 *
	 * @package   LoginPress
	 * @subpackage Traits
	 * @since     7.0.0
	 */
	trait LoginPress_Dashboard_Layout_Trait {
		/**
		 * Register REST API endpoint for widget order
		 *
		 * @since 6.0.0
		 * @version 7.0.0
		 */
		public function loginpress_register_widget_order() {

			register_rest_route(
				LOGINPRESS_REST_NAMESPACE,
				'/widget-order',
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'loginpress_get_widget_order_api' ),
					'permission_callback' => array( $this, 'check_admin_permission' ),
				)
			);

			register_rest_route(
				LOGINPRESS_REST_NAMESPACE,
				'/widget-order',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'loginpress_save_widget_order_api' ),
					'permission_callback' => array( $this, 'check_admin_permission' ),
					'args'                => array(
						'order' => array(
							'required'    => true,
							'type'        => 'array',
							'description' => 'Array of widget IDs in order',
						),
					),
				)
			);
		}

		/**
		 * Check if user has admin permission
		 *
		 * @since 6.0.0
		 * @version 7.0.0
		 * @return bool
		 */
		public function check_admin_permission() {
			return loginpress_can_manage_options();
		}

		/**
		 * Register REST API endpoint for dashboard layout.
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 */
		public function loginpress_register_dashboard_layout() {

			register_rest_route(
				LOGINPRESS_REST_NAMESPACE,
				'/dashboard-layout',
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'loginpress_get_dashboard_layout_api' ),
					'permission_callback' => array( $this, 'check_admin_permission' ),
				)
			);

			register_rest_route(
				LOGINPRESS_REST_NAMESPACE,
				'/dashboard-layout',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'loginpress_save_dashboard_layout_api' ),
					'permission_callback' => array( $this, 'check_admin_permission' ),
					'args'                => array(
						'order'      => array(
							'required' => false,
							'type'     => 'array',
						),
						'widths'     => array(
							'required' => false,
							'type'     => 'object',
						),
						'editorMode' => array(
							'required' => false,
							'type'     => 'string',
						),
					),
				)
			);

			register_rest_route(
				LOGINPRESS_REST_NAMESPACE,
				'/dashboard-layout',
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'loginpress_reset_dashboard_layout_api' ),
					'permission_callback' => array( $this, 'check_admin_permission' ),
				)
			);
		}

		/**
		 * Default widget order for the dashboard.
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @return array
		 */
		public function loginpress_get_default_widget_order() {
			return array(
				'loginpress-widget-1',
				'loginpress-widget-2',
				'loginpress-widget-3',
				'loginpress-widget-5',
				'loginpress-widget-6',
				'loginpress-widget-7',
				'loginpress-widget-8',
				'loginpress-widget-10',
				'loginpress-widget-9',
				'loginpress-widget-11',
			);
		}

		/**
		 * Default widget widths (percentage) keyed by widget ID.
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @return array
		 */
		public function loginpress_get_default_widget_widths() {
			return array(
				'loginpress-widget-1'  => 33,
				'loginpress-widget-2'  => 33,
				'loginpress-widget-3'  => 33,
				'loginpress-widget-5'  => 40,
				'loginpress-widget-6'  => 60,
				'loginpress-widget-7'  => 33,
				'loginpress-widget-8'  => 33,
				'loginpress-widget-9'  => 60,
				'loginpress-widget-10' => 33,
				'loginpress-widget-11' => 40,
			);
		}

		/**
		 * Normalize legacy widget IDs to the current format.
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @param string $widget_id Widget ID.
		 * @return string
		 */
		private function loginpress_normalize_widget_id( $widget_id ) {
			$widget_id = sanitize_key( $widget_id );

			if ( preg_match( '/^widget-(\d+)$/', $widget_id, $matches ) ) {
				return 'loginpress-widget-' . $matches[1];
			}

			return $widget_id;
		}

		/**
		 * Sanitize widget order array.
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @param array $order Widget order.
		 * @return array
		 */
		private function loginpress_sanitize_widget_order( $order ) {
			if ( ! is_array( $order ) ) {
				return $this->loginpress_get_default_widget_order();
			}

			$defaults  = $this->loginpress_get_default_widget_order();
			$sanitized = array();
			foreach ( $order as $widget_id ) {
				$normalized = $this->loginpress_normalize_widget_id( $widget_id );
				if ( in_array( $normalized, $defaults, true ) && ! in_array( $normalized, $sanitized, true ) ) {
					$sanitized[] = $normalized;
				}
			}

			foreach ( $defaults as $widget_id ) {
				if ( ! in_array( $widget_id, $sanitized, true ) ) {
					$sanitized[] = $widget_id;
				}
			}

			return $sanitized;
		}

		/**
		 * Sanitize widget widths map.
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @param array $widths Widget widths.
		 * @return array
		 */
		private function loginpress_sanitize_widget_widths( $widths ) {
			$defaults  = $this->loginpress_get_default_widget_widths();
			$sanitized = $defaults;

			if ( ! is_array( $widths ) ) {
				return $sanitized;
			}

			foreach ( $widths as $widget_id => $width ) {
				$normalized = $this->loginpress_normalize_widget_id( $widget_id );
				if ( ! isset( $defaults[ $normalized ] ) ) {
					continue;
				}
				$sanitized[ $normalized ] = max( 25, min( 100, intval( $width ) ) );
			}

			return $sanitized;
		}

		/**
		 * Sanitize dashboard editor mode.
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @param string $editor_mode Editor mode.
		 * @return string
		 */
		private function loginpress_sanitize_editor_mode( $editor_mode ) {
			return 'builder' === $editor_mode ? 'builder' : 'classic';
		}

		/**
		 * Get dashboard layout from user meta (with legacy migration).
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @return array
		 */
		public function loginpress_get_dashboard_layout() {
			$user_id = get_current_user_id();
			$layout  = get_user_meta( $user_id, self::DASHBOARD_LAYOUT_META_KEY, true );

			if ( ! empty( $layout ) && is_array( $layout ) ) {
				return array(
					'order'      => $this->loginpress_sanitize_widget_order(
						isset( $layout['order'] ) ? $layout['order'] : array()
					),
					'widths'     => $this->loginpress_sanitize_widget_widths(
						isset( $layout['widths'] ) ? $layout['widths'] : array()
					),
					'editorMode' => $this->loginpress_sanitize_editor_mode(
						isset( $layout['editorMode'] ) ? $layout['editorMode'] : 'classic'
					),
				);
			}

			$legacy_order = get_user_meta( $user_id, self::LEGACY_WIDGET_ORDER_META_KEY, true );
			if ( ! empty( $legacy_order ) && is_array( $legacy_order ) ) {
				return array(
					'order'      => $this->loginpress_sanitize_widget_order( $legacy_order ),
					'widths'     => $this->loginpress_get_default_widget_widths(),
					'editorMode' => 'classic',
				);
			}

			return array(
				'order'      => $this->loginpress_get_default_widget_order(),
				'widths'     => $this->loginpress_get_default_widget_widths(),
				'editorMode' => 'classic',
			);
		}

		/**
		 * Save dashboard layout to user meta.
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @param array $layout Layout data.
		 * @return array|false
		 */
		private function loginpress_save_dashboard_layout( $layout ) {
			$user_id = get_current_user_id();
			$current = $this->loginpress_get_dashboard_layout();

			$sanitized = array(
				'order'      => isset( $layout['order'] )
					? $this->loginpress_sanitize_widget_order( $layout['order'] )
					: $current['order'],
				'widths'     => isset( $layout['widths'] )
					? $this->loginpress_sanitize_widget_widths( $layout['widths'] )
					: $current['widths'],
				'editorMode' => isset( $layout['editorMode'] )
					? $this->loginpress_sanitize_editor_mode( $layout['editorMode'] )
					: $current['editorMode'],
			);

			update_user_meta( $user_id, self::DASHBOARD_LAYOUT_META_KEY, $sanitized );
			update_user_meta( $user_id, self::LEGACY_WIDGET_ORDER_META_KEY, $sanitized['order'] );

			return $sanitized;
		}

		/**
		 * REST API callback to reset dashboard layout to defaults.
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @return WP_REST_Response
		 */
		public function loginpress_reset_dashboard_layout_api() {
			$user_id = get_current_user_id();

			delete_user_meta( $user_id, self::DASHBOARD_LAYOUT_META_KEY );
			delete_user_meta( $user_id, self::LEGACY_WIDGET_ORDER_META_KEY );

			$layout = array(
				'order'      => $this->loginpress_get_default_widget_order(),
				'widths'     => $this->loginpress_get_default_widget_widths(),
				'editorMode' => 'classic',
			);

			return rest_ensure_response(
				array(
					'success' => true,
					'layout'  => $layout,
				)
			);
		}

		/**
		 * REST API callback to get dashboard layout.
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @return WP_REST_Response
		 */
		public function loginpress_get_dashboard_layout_api() {
			$layout = $this->loginpress_get_dashboard_layout();

			return rest_ensure_response(
				array(
					'success' => true,
					'layout'  => $layout,
				)
			);
		}

		/**
		 * REST API callback to save dashboard layout.
		 *
		 * @since 7.0.0
		 * @version 7.0.0
		 * @param WP_REST_Request $request The REST request object.
		 * @return WP_REST_Response
		 */
		public function loginpress_save_dashboard_layout_api( $request ) {
			$layout = array(
				'order'      => $request->get_param( 'order' ),
				'widths'     => $request->get_param( 'widths' ),
				'editorMode' => $request->get_param( 'editorMode' ),
			);

			$saved = $this->loginpress_save_dashboard_layout( $layout );

			if ( false !== $saved ) {
				return rest_ensure_response(
					array(
						'success' => true,
						'message' => __( 'Dashboard layout saved successfully.', 'loginpress' ),
						'layout'  => $saved,
					)
				);
			}

			return rest_ensure_response(
				array(
					'success' => false,
					'message' => __( 'Failed to save dashboard layout.', 'loginpress' ),
				)
			);
		}

		/**
		 * Get widget order from user meta
		 *
		 * @since 6.0.0
		 * @version 7.0.0
		 * @return array
		 */
		public function loginpress_get_widget_order() {
			$layout = $this->loginpress_get_dashboard_layout();
			return $layout['order'];
		}

		/**
		 * REST API callback to get widget order
		 *
		 * @since 6.0.0
		 * @version 7.0.0
		 * @return WP_REST_Response
		 */
		public function loginpress_get_widget_order_api() {
			$order = $this->loginpress_get_widget_order();

			return rest_ensure_response(
				array(
					'success' => true,
					'order'   => $order,
				)
			);
		}

		/**
		 * REST API callback to save widget order
		 *
		 * @since 6.0.0
		 * @version 7.0.0
		 * @param WP_REST_Request $request The REST request object.
		 * @return WP_REST_Response
		 */
		public function loginpress_save_widget_order_api( $request ) {
			$order = $request->get_param( 'order' );
			$saved = $this->loginpress_save_dashboard_layout(
				array(
					'order' => $order,
				)
			);

			if ( false !== $saved ) {
				return rest_ensure_response(
					array(
						'success' => true,
						'message' => 'Widget order saved successfully.',
						'order'   => $saved['order'],
					)
				);
			}

			return rest_ensure_response(
				array(
					'success' => false,
					'message' => 'Failed to save widget order.',
				)
			);
		}
	}
}
