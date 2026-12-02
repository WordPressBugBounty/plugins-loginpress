<?php
/**
 * File: class-loginpress-range-control.php
 *
 * @package LoginPress
 * @since  1.0.23
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * LoginPress Range Control Class.
 *
 * Class for Range Control.
 *
 * @since  1.0.23
 * @access public
 */
class LoginPress_Range_Control extends WP_Customize_Control {

	/**
	 * The type of customize control being rendered.
	 *
	 * @since  1.0.23
	 * @access public
	 * @var    string
	 */
	public $type = 'loginpress-range';

	/**
	 * Default for the Controller.
	 *
	 * @since  1.0.23
	 * @access public
	 * @var    string
	 */
	public $default;

	/**
	 * Unit for the Controller.
	 *
	 * @since  1.0.23
	 * @access public
	 * @var    string
	 */
	public $unit = 'px';

	/**
	 * Enqueue scripts/styles.
	 *
	 * @since 1.0.23
	 * @access public
	 * @return void
	 */
	public function enqueue() {

		loginpress_enqueue_script_asset( 'loginpress-range-control-js', 'classes/customizer/js/controls/loginpress-range-control.js', array( 'jquery' ), true );

		loginpress_enqueue_style_asset( 'loginpress-range-control-css', 'classes/customizer/css/controls/loginpress-range-control.css' );
	}

	/**
	 * Displays the control content.
	 *
	 * @since   1.0.23
	 * @version 7.0.0
	 * @access public
	 * @return void
	 */
	public function render_content() {
		?>
		<label>
			<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<div class="loginpress-range-slider"  style="width:100%; display:flex;flex-direction: row;justify-content: flex-start;">
				<span  style="width:100%; flex: 1 0 0; vertical-align: middle;">
					<span class="loginpress-range-slider_reset"><a type="button" value="reset" class="loginpress-range-reset"><span class="screen-reader-text"><?php esc_html_e( 'Reset', 'loginpress' ); ?></span></a></span>
					<input class="loginpress-range-slider_range" data-default-value="<?php echo esc_html( $this->default ); ?>" type="range" value="<?php echo esc_attr( $this->value() ); ?>"
																								<?php
																								$this->input_attrs();
																								$this->link();
																								?>
					>
					<input type="text" class="loginpress-range-slider_val" value="<?php echo esc_attr( $this->value() ); ?>" />
					<span><?php echo esc_html( $this->unit ); ?></span>
				</span>
			</div>
			<?php if ( ! empty( $this->description ) ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
		</label>
		<?php
	}
}
