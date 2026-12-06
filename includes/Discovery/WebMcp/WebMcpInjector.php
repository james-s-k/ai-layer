<?php
/**
 * Declarative WebMCP hints on the primary Action form (Lighthouse agentic browsing).
 *
 * @package WPAIL\Discovery\WebMcp
 */

declare(strict_types=1);

namespace WPAIL\Discovery\WebMcp;

use WPAIL\Admin\SettingsPage;
use WPAIL\Repositories\ActionRepository;

class WebMcpInjector {

	public function register(): void {
		add_action( 'wp_footer', [ $this, 'inject_script' ], 99 );
	}

	public function inject_script(): void {
		if ( is_admin() || ! self::is_enabled() ) {
			return;
		}

		$action_id = (int) SettingsPage::get( SettingsPage::SETTING_WEBMCP_ACTION_ID, 0 );
		if ( $action_id <= 0 ) {
			return;
		}

		$action = ( new ActionRepository() )->find_by_id( $action_id );
		if ( null === $action || empty( $action->url ) ) {
			return;
		}

		$target_url = esc_url_raw( $action->url );
		$label      = esc_js( $action->label ?: __( 'Contact', 'ai-layer' ) );
		?>
		<script>
		(function () {
			var target = <?php echo wp_json_encode( $target_url ); ?>;
			document.querySelectorAll('form').forEach(function (form) {
				if (form.dataset.wpailWebmcp) {
					return;
				}
				var action = form.getAttribute('action') || window.location.href;
				if (action.indexOf(target) === -1 && target.indexOf(action) === -1) {
					return;
				}
				form.dataset.wpailWebmcp = '1';
				form.setAttribute('data-webmcp-tool', 'ai-layer-contact');
				form.setAttribute('data-webmcp-description', <?php echo wp_json_encode( $label ); ?>);
			});
		})();
		</script>
		<?php
	}

	public static function is_enabled(): bool {
		return (bool) SettingsPage::get( SettingsPage::SETTING_WEBMCP_ENABLED, false );
	}
}