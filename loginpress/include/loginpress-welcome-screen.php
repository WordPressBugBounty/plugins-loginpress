<?php
/**
 * Welcome screen admin template shell.
 *
 * @package LoginPress
 * @since 7.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

LoginPress_Settings::loginpress_admin_page_header();
?>
<div class="wrap loginpress-welcome-wrap">
	<div
		id="loginpress-welcome-root"
		class="loginpress-welcome-root"
		aria-live="polite"
		aria-busy="true"
	>
		<?php LoginPress_Welcome_Screen::loginpress_render_welcome_skeleton_markup(); ?>
	</div>
	<noscript>
		<p class="loginpress-welcome__noscript">
			<a href="<?php echo esc_url( LoginPress_Welcome_Screen::loginpress_get_welcome_skip_url() ); ?>">
				<?php esc_html_e( 'Continue to Settings', 'loginpress' ); ?>
			</a>
		</p>
	</noscript>
</div>
