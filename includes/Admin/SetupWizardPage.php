<?php
/**
 * Setup Wizard admin page.
 *
 * Guides the user through pre-populating their AI Layer data from existing
 * WordPress settings and active plugins. Fully revisitable — no one-time gate.
 *
 * Steps:
 *   scan        — detect available sources, show summary of what was found
 *   profile     — review and selectively apply Business Profile suggestions
 *   woocommerce — enable /products endpoint (shown only when WooCommerce is active)
 *   discovery   — endpoint discovery mode, signals, llms.txt, and AI.txt
 *   ai          — configure AI provider (Connectors API or local keys) and model
 *   done        — choose AI import or manual entity setup (configuration only — not full onboarding)
 *
 * @package WPAIL\Admin
 */

declare(strict_types=1);

namespace WPAIL\Admin;

use WPAIL\AI\AiSettings;
use WPAIL\AI\ConnectorBridge;
use WPAIL\Setup\Extractor;
use WPAIL\Setup\SetupProgress;
use WPAIL\Support\FieldDefinitions;
use WPAIL\Support\Sanitizer;
use WPAIL\Licensing\Features;
use WPAIL\LLMsTxt\ConflictDetector;

class SetupWizardPage {

	const STEP_SCAN        = 'scan';
	const STEP_PROFILE     = 'profile';
	const STEP_WOOCOMMERCE = 'woocommerce';
	const STEP_DISCOVERY   = 'discovery';
	const STEP_AI_FILES    = 'ai_files';
	const STEP_AI          = 'ai';
	const STEP_DONE        = 'done';

	const NONCE_PROFILE     = 'wpail_wizard_profile';
	const NONCE_WOOCOMMERCE = 'wpail_wizard_woo';
	const NONCE_DISCOVERY   = 'wpail_wizard_discovery';
	const NONCE_AI          = 'wpail_wizard_ai';

	public function register(): void {
		add_action( 'admin_init', [ $this, 'handle_save' ] );
	}

	// ------------------------------------------------------------------
	// Form handlers.
	// ------------------------------------------------------------------

	public function handle_save(): void {
		$method = isset( $_SERVER['REQUEST_METHOD'] )
			? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_METHOD'] ) )
			: '';
		if ( 'POST' !== $method ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Each handler verifies its own nonce.
		$action = sanitize_key( wp_unslash( $_POST['wpail_wizard_action'] ?? '' ) );

		if ( 'apply_profile' === $action ) {
			$this->handle_profile_save();
		} elseif ( 'enable_products' === $action ) {
			$this->handle_enable_products();
		} elseif ( 'save_discovery' === $action ) {
			$this->handle_discovery_save();
		} elseif ( 'save_ai' === $action ) {
			$this->handle_ai_save();
		}
	}

	private function handle_profile_save(): void {
		if ( ! isset( $_POST['wpail_wizard_profile_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['wpail_wizard_profile_nonce'] ) ),
			self::NONCE_PROFILE
		) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$current = get_option( WPAIL_OPT_BUSINESS, [] );
		if ( ! is_array( $current ) ) {
			$current = [];
		}

		$fields     = FieldDefinitions::business();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above via wpail_wizard_profile_nonce.
		$to_apply   = array_keys( array_map( 'sanitize_key', (array) wp_unslash( $_POST['wpail_apply'] ?? [] ) ) );
		$raw_values = (array) wp_unslash( $_POST['wpail_suggestions'] ?? [] );

		foreach ( $to_apply as $key ) {
			if ( ! isset( $fields[ $key ] ) || ! isset( $raw_values[ $key ] ) ) {
				continue;
			}
			$type             = $fields[ $key ]['type'];
			$current[ $key ]  = Sanitizer::sanitize_by_type( $raw_values[ $key ], $type );
		}

		update_option( WPAIL_OPT_BUSINESS, $current );

		$extractor = new Extractor();
		$next_step = $extractor->has_woocommerce_products() ? self::STEP_WOOCOMMERCE : self::STEP_DISCOVERY;

		wp_safe_redirect(
			add_query_arg(
				[ 'page' => 'wpail_setup_wizard', 'step' => $next_step, 'updated' => 'profile' ],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	private function handle_enable_products(): void {
		if ( ! isset( $_POST['wpail_wizard_woo_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['wpail_wizard_woo_nonce'] ) ),
			self::NONCE_WOOCOMMERCE
		) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['wpail_enable_products'] ) ) {
			$settings = get_option( WPAIL_OPT_SETTINGS, [] );
			if ( ! is_array( $settings ) ) {
				$settings = [];
			}
			$settings[ \WPAIL\Admin\SettingsPage::SETTING_PRODUCTS_ENABLED ] = true;
			update_option( WPAIL_OPT_SETTINGS, $settings );
		}

		wp_safe_redirect(
			add_query_arg(
				[ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_DISCOVERY ],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	private function handle_discovery_save(): void {
		if ( ! isset( $_POST['wpail_wizard_discovery_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['wpail_wizard_discovery_nonce'] ) ),
			self::NONCE_DISCOVERY
		) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = get_option( WPAIL_OPT_SETTINGS, [] );
		if ( ! is_array( $settings ) ) {
			$settings = [];
		}

		$post             = (array) wp_unslash( $_POST );
		$discovery_patch  = DiscoverySettingsView::patch_settings_from_post( $post, $settings, true );
		$settings         = array_merge( $settings, $discovery_patch );
		update_option( WPAIL_OPT_SETTINGS, $settings );

		DiscoverySettingsView::save_llms_and_aitxt_from_post( $post );
		DiscoverySettingsView::flush_discovery_caches( true );
		flush_rewrite_rules();

		wp_safe_redirect(
			add_query_arg(
				[ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_AI, 'updated' => 'discovery' ],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	private function handle_ai_save(): void {
		if ( ! isset( $_POST['wpail_wizard_ai_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['wpail_wizard_ai_nonce'] ) ),
			self::NONCE_AI
		) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		AiSettings::save_from_request( (array) wp_unslash( $_POST ) );

		wp_safe_redirect(
			add_query_arg(
				[ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_DONE, 'updated' => 'ai' ],
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	// ------------------------------------------------------------------
	// Page render.
	// ------------------------------------------------------------------

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$extractor   = new Extractor();
		$sources     = $extractor->get_sources();
		$suggestions = $extractor->get_profile_suggestions();
		$current     = get_option( WPAIL_OPT_BUSINESS, [] );
		if ( ! is_array( $current ) ) {
			$current = [];
		}

		$step      = sanitize_key( wp_unslash( $_GET['step'] ?? self::STEP_SCAN ) );
		$has_woo   = $extractor->has_woocommerce_products();
		$all_steps = self::build_steps( $has_woo );
		$setup     = SetupProgress::assess();

		// Legacy step slug — merged into Discovery.
		if ( self::STEP_AI_FILES === $step ) {
			$step = self::STEP_DISCOVERY;
		}

		if ( ! array_key_exists( $step, $all_steps ) ) {
			$step = self::STEP_SCAN;
		}

		?>
		<div class="wrap wpail-admin wpail-wizard">

			<div class="wpail-wizard__header">
				<span class="dashicons dashicons-database-import wpail-wizard__header-icon"></span>
				<div>
					<h1><?php esc_html_e( 'Setup Wizard', 'ai-layer' ); ?></h1>
					<p class="wpail-overview__tagline">
						<?php esc_html_e( 'Auto-populate your AI Layer data from existing plugins and settings. Every suggestion needs your approval before anything is saved.', 'ai-layer' ); ?>
					</p>
				</div>
			</div>

			<nav class="wpail-wizard__steps" aria-label="<?php esc_attr_e( 'Wizard steps', 'ai-layer' ); ?>">
				<?php foreach ( $all_steps as $step_key => $step_label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => $step_key ], admin_url( 'admin.php' ) ) ); ?>"
					   class="wpail-wizard__step<?php echo $step === $step_key ? ' is-active' : ''; ?>"
					   aria-current="<?php echo $step === $step_key ? 'step' : 'false'; ?>">
						<?php echo esc_html( $step_label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php SetupProgress::render_widget( $setup ); ?>

			<?php
			if ( isset( $_GET['updated'] ) ) {
				$updated = sanitize_key( wp_unslash( $_GET['updated'] ) );
				echo '<div class="notice notice-success is-dismissible"><p>';
				if ( 'ai' === $updated ) {
					esc_html_e( 'AI settings saved.', 'ai-layer' );
				} elseif ( 'discovery' === $updated ) {
					esc_html_e( 'Discovery settings saved.', 'ai-layer' );
				} else {
					esc_html_e( 'Business Profile updated.', 'ai-layer' );
				}
				echo '</p></div>';
			}

			match ( $step ) {
				self::STEP_PROFILE     => self::render_profile( $suggestions, $current ),
				self::STEP_WOOCOMMERCE => self::render_woocommerce(),
				self::STEP_DISCOVERY   => self::render_discovery( $has_woo ),
				self::STEP_AI          => self::render_ai(),
				self::STEP_DONE        => self::render_done(),
				default                => self::render_scan( $sources, $suggestions, $has_woo ),
			};
			?>

		</div>
		<?php
	}

	// ------------------------------------------------------------------
	// Step renderers.
	// ------------------------------------------------------------------

	/**
	 * @param array<string, object> $sources
	 * @param array<string, array{value: string, source: string}> $suggestions
	 */
	private static function render_scan( array $sources, array $suggestions, bool $has_woo ): void {
		$profile_count = count( $suggestions );
		$total_found   = $profile_count + ( $has_woo ? 1 : 0 );
		?>
		<div class="wpail-wizard__body">

			<h2><?php esc_html_e( 'Detected sources', 'ai-layer' ); ?></h2>
			<p><?php esc_html_e( 'The wizard checks your installed plugins and WordPress settings for data it can use.', 'ai-layer' ); ?></p>

			<div class="wpail-wizard__sources">
				<?php foreach ( $sources as $source ) : ?>
					<div class="wpail-wizard__source <?php echo $source->is_available() ? 'is-available' : 'is-unavailable'; ?>">
						<span class="dashicons <?php echo $source->is_available() ? 'dashicons-yes-alt' : 'dashicons-dismiss'; ?> wpail-wizard__source-icon"></span>
						<div class="wpail-wizard__source-info">
							<strong><?php echo esc_html( $source->label() ); ?></strong>
							<span><?php echo esc_html( $source->description() ); ?></span>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<h2><?php esc_html_e( 'What we found', 'ai-layer' ); ?></h2>

			<?php if ( $total_found > 0 ) : ?>
				<ul class="wpail-wizard__found-list">
					<?php if ( $profile_count > 0 ) : ?>
						<li>
							<strong><?php echo esc_html( (string) $profile_count ); ?></strong>
							<?php echo esc_html(
								/* translators: %d: number of fields */
								_n( 'Business Profile field with a suggested value', 'Business Profile fields with suggested values', $profile_count, 'ai-layer' )
							); ?>
						</li>
					<?php endif; ?>
					<?php if ( $has_woo ) : ?>
						<li>
							<?php esc_html_e( 'WooCommerce is active — you can enable the AI Layer /products endpoint.', 'ai-layer' ); ?>
						</li>
					<?php endif; ?>
				</ul>
			<?php else : ?>
				<p><?php esc_html_e( 'No data could be detected automatically. You can still fill in your Business Profile and add entities manually.', 'ai-layer' ); ?></p>
			<?php endif; ?>

			<div class="wpail-wizard__nav">
				<?php if ( $profile_count > 0 ) : ?>
					<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_PROFILE ], admin_url( 'admin.php' ) ) ); ?>"
					   class="button button-primary">
						<?php esc_html_e( 'Review Business Profile suggestions', 'ai-layer' ); ?> &rarr;
					</a>
				<?php elseif ( $has_woo ) : ?>
					<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_WOOCOMMERCE ], admin_url( 'admin.php' ) ) ); ?>"
					   class="button button-primary">
						<?php esc_html_e( 'Configure WooCommerce endpoint', 'ai-layer' ); ?> &rarr;
					</a>
				<?php else : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpail_business_profile' ) ); ?>"
					   class="button button-primary">
						<?php esc_html_e( 'Set up Business Profile manually', 'ai-layer' ); ?>
					</a>
				<?php endif; ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpail_dashboard' ) ); ?>"
				   class="button button-secondary">
					<?php esc_html_e( 'Back to Overview', 'ai-layer' ); ?>
				</a>
			</div>

		</div>
		<?php
	}

	/**
	 * @param array<string, array{value: string, source: string}> $suggestions
	 * @param array<string, mixed> $current  Current saved Business Profile data.
	 */
	private static function render_profile( array $suggestions, array $current ): void {
		$fields = FieldDefinitions::business();

		if ( empty( $suggestions ) ) {
			echo '<div class="wpail-wizard__body">';
			echo '<p>' . esc_html__( 'No Business Profile suggestions were found from your installed plugins.', 'ai-layer' ) . '</p>';
			echo '<div class="wpail-wizard__nav">';
			echo '<a href="' . esc_url( admin_url( 'admin.php?page=wpail_business_profile' ) ) . '" class="button button-primary">' . esc_html__( 'Edit Business Profile manually', 'ai-layer' ) . '</a>';
			echo '</div></div>';
			return;
		}
		?>
		<div class="wpail-wizard__body">

			<p>
				<?php esc_html_e( 'The values below were found in your existing settings. Tick the ones you want to apply and click Save. Fields that already have a value are unticked by default — tick them to overwrite.', 'ai-layer' ); ?>
			</p>

			<form method="post" action="">
				<?php wp_nonce_field( self::NONCE_PROFILE, 'wpail_wizard_profile_nonce' ); ?>
				<input type="hidden" name="wpail_wizard_action" value="apply_profile">

				<?php foreach ( $suggestions as $key => $suggestion ) :
					if ( ! isset( $fields[ $key ] ) ) continue;
					$def           = $fields[ $key ];
					$current_val   = (string) ( $current[ $key ] ?? '' );
					$has_value     = $current_val !== '';
					$default_check = ! $has_value;
					?>

					<input type="hidden"
					       name="wpail_suggestions[<?php echo esc_attr( $key ); ?>]"
					       value="<?php echo esc_attr( $suggestion['value'] ); ?>">

					<div class="wpail-wizard__field <?php echo $has_value ? 'has-current' : ''; ?>">
						<label class="wpail-wizard__field-check">
							<input type="checkbox"
							       name="wpail_apply[<?php echo esc_attr( $key ); ?>]"
							       value="1"
							       <?php checked( $default_check ); ?>>
							<span class="wpail-wizard__field-label"><?php echo esc_html( $def['label'] ); ?></span>
						</label>
						<div class="wpail-wizard__field-body">
							<div class="wpail-wizard__suggested">
								<span class="wpail-source-badge"><?php echo esc_html( $suggestion['source'] ); ?></span>
								<span class="wpail-wizard__suggested-value"><?php echo esc_html( $suggestion['value'] ); ?></span>
							</div>
							<?php if ( $has_value ) : ?>
								<div class="wpail-wizard__current">
									<span class="wpail-wizard__current-label"><?php esc_html_e( 'Current:', 'ai-layer' ); ?></span>
									<span class="wpail-wizard__current-value"><?php echo esc_html( $current_val ); ?></span>
								</div>
							<?php endif; ?>
						</div>
					</div>

				<?php endforeach; ?>

				<div class="wpail-wizard__nav">
					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'Save selected to Business Profile', 'ai-layer' ); ?>
					</button>
					<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_SCAN ], admin_url( 'admin.php' ) ) ); ?>"
					   class="button button-secondary">
						&larr; <?php esc_html_e( 'Back', 'ai-layer' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpail_business_profile' ) ); ?>"
					   class="wpail-wizard__text-link">
						<?php esc_html_e( 'Edit full Business Profile instead', 'ai-layer' ); ?>
					</a>
				</div>

			</form>
		</div>
		<?php
	}

	private static function render_woocommerce(): void {
		$already_enabled = (bool) SettingsPage::get( SettingsPage::SETTING_PRODUCTS_ENABLED, false );
		?>
		<div class="wpail-wizard__body">

			<h2><?php esc_html_e( 'WooCommerce Products Endpoint', 'ai-layer' ); ?></h2>
			<p>
				<?php esc_html_e( 'AI Layer can expose your WooCommerce product catalogue through a dedicated read-only endpoint. This lets AI agents and search tools browse your products without any data duplication — it reads live from WooCommerce on every request.', 'ai-layer' ); ?>
			</p>

			<?php if ( $already_enabled ) : ?>
				<div class="notice notice-success inline">
					<p><?php esc_html_e( 'The /products endpoint is already enabled. You can manage it in Settings.', 'ai-layer' ); ?></p>
				</div>
				<div class="wpail-wizard__nav">
					<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_DISCOVERY ], admin_url( 'admin.php' ) ) ); ?>"
					   class="button button-primary">
						<?php esc_html_e( 'Continue', 'ai-layer' ); ?> &rarr;
					</a>
					<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_PROFILE ], admin_url( 'admin.php' ) ) ); ?>"
					   class="button button-secondary">
						&larr; <?php esc_html_e( 'Back', 'ai-layer' ); ?>
					</a>
				</div>
			<?php else : ?>
				<form method="post" action="">
					<?php wp_nonce_field( self::NONCE_WOOCOMMERCE, 'wpail_wizard_woo_nonce' ); ?>
					<input type="hidden" name="wpail_wizard_action" value="enable_products">

					<div class="wpail-wizard__field">
						<label class="wpail-wizard__field-check">
							<input type="checkbox" name="wpail_enable_products" value="1" checked>
							<span class="wpail-wizard__field-label"><?php esc_html_e( 'Enable the /products endpoint', 'ai-layer' ); ?></span>
						</label>
						<p class="description">
							<?php esc_html_e( 'Publishes your WooCommerce catalogue at /wp-json/ai-layer/v1/products. Read-only, no extra database writes. You can disable this any time in Settings.', 'ai-layer' ); ?>
						</p>
					</div>

					<div class="wpail-wizard__nav">
						<button type="submit" class="button button-primary">
							<?php esc_html_e( 'Save and continue', 'ai-layer' ); ?> &rarr;
						</button>
						<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_PROFILE ], admin_url( 'admin.php' ) ) ); ?>"
						   class="button button-secondary">
							&larr; <?php esc_html_e( 'Back', 'ai-layer' ); ?>
						</a>
						<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_DISCOVERY ], admin_url( 'admin.php' ) ) ); ?>"
						   class="wpail-wizard__text-link">
							<?php esc_html_e( 'Skip this step', 'ai-layer' ); ?>
						</a>
					</div>
				</form>
			<?php endif; ?>

		</div>
		<?php
	}

	private static function render_discovery( bool $has_woo ): void {
		$conflicts      = ( new ConflictDetector() )->get_conflicts();
		$llms_conflicts = array_filter(
			$conflicts,
			static fn( array $c ): bool => in_array( $c['severity'] ?? '', [ 'error', 'warning' ], true )
		);
		$back_step      = $has_woo ? self::STEP_WOOCOMMERCE : self::STEP_PROFILE;
		?>
		<div class="wpail-wizard__body">

			<h2><?php esc_html_e( 'AI Discovery', 'ai-layer' ); ?></h2>
			<p class="wpail-wizard__step-tagline"><?php esc_html_e( 'Pick how agents find your data. Two choices below — the rest ships with safe defaults.', 'ai-layer' ); ?></p>

			<form method="post" action="">
				<?php wp_nonce_field( self::NONCE_DISCOVERY, 'wpail_wizard_discovery_nonce' ); ?>
				<input type="hidden" name="wpail_wizard_action" value="save_discovery">

				<?php
				DiscoverySettingsView::render(
					DiscoverySettingsView::LAYOUT_WIZARD,
					[ 'conflicts' => array_values( $llms_conflicts ) ]
				);
				?>

				<div class="wpail-wizard__nav">
					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'Save and continue', 'ai-layer' ); ?> &rarr;
					</button>
					<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => $back_step ], admin_url( 'admin.php' ) ) ); ?>"
					   class="button button-secondary">
						&larr; <?php esc_html_e( 'Back', 'ai-layer' ); ?>
					</a>
					<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_AI ], admin_url( 'admin.php' ) ) ); ?>"
					   class="wpail-wizard__text-link">
						<?php esc_html_e( 'Skip this step', 'ai-layer' ); ?>
					</a>
				</div>
			</form>
		</div>
		<?php
	}

	private static function render_ai(): void {
		$model           = AiSettings::get_selected_model();
		$model_info      = AiSettings::get_model_info( $model );
		$provider        = $model_info['provider'] ?? 'openai';
		$has_key         = AiSettings::is_selected_provider_configured();
		$use_connectors  = ConnectorBridge::is_available();
		$connectors_url  = ConnectorBridge::get_admin_url();
		$provider_status = ConnectorBridge::get_provider_status();
		?>
		<div class="wpail-wizard__body">

			<h2><?php esc_html_e( 'AI Setup', 'ai-layer' ); ?></h2>
			<p class="wpail-wizard__step-tagline">
				<?php esc_html_e( 'For AI Import only. Choose a model (or skip and add entities manually on the next step).', 'ai-layer' ); ?>
			</p>

			<form method="post" action="" class="wpail-wizard__ai-form">
				<?php wp_nonce_field( self::NONCE_AI, 'wpail_wizard_ai_nonce' ); ?>
				<input type="hidden" name="wpail_wizard_action" value="save_ai">

				<div class="wpail-wizard__ai-panel">
					<div class="wpail-wizard__ai-providers" role="list">
						<?php foreach ( AiSettings::PROVIDER_LABELS as $prov => $label ) : ?>
							<?php
							$connected = $use_connectors
								? ! empty( $provider_status[ $prov ] )
								: AiSettings::is_provider_configured( $prov );
							$is_selected_provider = $prov === $provider;
							?>
							<div class="wpail-wizard__ai-provider<?php echo $is_selected_provider ? ' is-for-model' : ''; ?><?php echo $connected ? ' is-connected' : ''; ?>" role="listitem" data-wpail-ai-provider="<?php echo esc_attr( $prov ); ?>">
								<span class="wpail-wizard__ai-provider-name"><?php echo esc_html( $label ); ?></span>
								<span class="wpail-wizard__file-status-badge <?php echo $connected ? 'is-on' : 'is-off'; ?>">
									<?php echo esc_html( $connected ? __( 'Connected', 'ai-layer' ) : __( 'Not set', 'ai-layer' ) ); ?>
								</span>
							</div>
						<?php endforeach; ?>
					</div>

					<?php if ( $use_connectors && '' !== $connectors_url ) : ?>
						<p class="description wpail-wizard__ai-connectors-hint">
							<?php
							printf(
								/* translators: %s: link to Settings → Connectors */
								wp_kses_post( __( 'API keys live on %s.', 'ai-layer' ) ),
								'<a href="' . esc_url( $connectors_url ) . '">' . esc_html__( 'Settings → Connectors', 'ai-layer' ) . '</a>'
							);
							?>
						</p>
					<?php endif; ?>

					<label class="wpail-wizard__ai-model-label" for="wpail_wizard_ai_model">
						<?php esc_html_e( 'Import model', 'ai-layer' ); ?>
					</label>
					<select name="wpail_ai_model" id="wpail_wizard_ai_model" class="wpail-wizard__ai-model-select">
						<?php AiSettings::render_model_options( $model ); ?>
					</select>
					<p class="description wpail-wizard__ai-model-hint">
						<?php esc_html_e( 'GPT-4o Mini is a good default for extraction; use a stronger model if linking step needs more precision.', 'ai-layer' ); ?>
					</p>

					<?php if ( ! $has_key ) : ?>
						<div class="wpail-wizard__discovery-callout wpail-wizard__discovery-callout--warn" role="note">
							<?php
							if ( $use_connectors && '' !== $connectors_url ) {
								printf(
									/* translators: 1: provider name, 2: Settings → Connectors link */
									wp_kses_post( __( 'Connect <strong>%1$s</strong> on %2$s before AI Import.', 'ai-layer' ) ),
									esc_html( AiSettings::PROVIDER_LABELS[ $provider ] ?? $provider ),
									'<a href="' . esc_url( $connectors_url ) . '">' . esc_html__( 'Settings → Connectors', 'ai-layer' ) . '</a>'
								);
							} else {
								printf(
									/* translators: %s: provider name */
									wp_kses_post( __( 'Add a <strong>%s</strong> API key below before AI Import.', 'ai-layer' ) ),
									esc_html( AiSettings::PROVIDER_LABELS[ $provider ] ?? $provider )
								);
							}
							?>
						</div>
					<?php endif; ?>
				</div>

				<?php if ( ! $use_connectors ) : ?>
					<details class="wpail-wizard__discovery-more wpail-wizard__ai-keys"<?php echo ! $has_key ? ' open' : ''; ?>>
						<summary><?php esc_html_e( 'API keys (stored on this site)', 'ai-layer' ); ?></summary>
						<div class="wpail-wizard__discovery-more-body wpail-wizard__ai-keys-body">
							<?php foreach ( AiSettings::PROVIDER_LABELS as $prov => $label ) : ?>
								<?php $stored_key = AiSettings::get_local_api_key( $prov ); ?>
								<div class="wpail-wizard__ai-key-row">
									<label for="wpail_wizard_ai_key_<?php echo esc_attr( $prov ); ?>">
										<?php
										/* translators: %s: provider name */
										printf( esc_html__( '%s key', 'ai-layer' ), esc_html( $label ) );
										?>
									</label>
									<div class="wpail-wizard__ai-key-input-wrap">
										<input type="password"
										       class="wpail-wizard__ai-key-input"
										       id="wpail_wizard_ai_key_<?php echo esc_attr( $prov ); ?>"
										       name="wpail_ai_key_<?php echo esc_attr( $prov ); ?>"
										       value=""
										       placeholder="<?php echo $stored_key ? esc_attr__( 'Saved — leave blank to keep', 'ai-layer' ) : esc_attr__( 'Paste API key', 'ai-layer' ); ?>"
										       autocomplete="off" />
										<?php if ( $stored_key ) : ?>
											<span class="wpail-wizard__ai-key-saved"><?php esc_html_e( 'Saved', 'ai-layer' ); ?></span>
										<?php endif; ?>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</details>
				<?php endif; ?>

				<div class="wpail-wizard__nav">
					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'Save and continue', 'ai-layer' ); ?> &rarr;
					</button>
					<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_DISCOVERY ], admin_url( 'admin.php' ) ) ); ?>"
					   class="button button-secondary">
						&larr; <?php esc_html_e( 'Back', 'ai-layer' ); ?>
					</a>
					<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_DONE ], admin_url( 'admin.php' ) ) ); ?>"
					   class="wpail-wizard__text-link">
						<?php esc_html_e( 'Skip for now', 'ai-layer' ); ?>
					</a>
				</div>
			</form>
		</div>
		<?php
	}

	private static function render_done(): void {
		$products_enabled = isset( $_GET['products_enabled'] ) && '1' === $_GET['products_enabled'];
		$has_ai_key       = AiSettings::is_selected_provider_configured();
		$import_url   = add_query_arg( 'from', 'wizard', admin_url( 'admin.php?page=wpail_ai_import' ) );
		$manual_path  = isset( $_GET['path'] ) && 'manual' === sanitize_key( wp_unslash( $_GET['path'] ) );
		$ai_setup_url = add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_AI ], admin_url( 'admin.php' ) );
		?>
		<div class="wpail-wizard__body wpail-wizard__done">

			<h2><?php esc_html_e( 'Add your content', 'ai-layer' ); ?></h2>
			<p class="wpail-wizard__step-tagline">
				<?php esc_html_e( 'Configuration is saved. Add Services, FAQs, and Actions so the answer engine can respond.', 'ai-layer' ); ?>
				<?php if ( $products_enabled ) : ?>
					<?php esc_html_e( 'WooCommerce products are exposed on /products.', 'ai-layer' ); ?>
				<?php endif; ?>
			</p>

			<div class="wpail-wizard__done-paths">
				<div class="wpail-wizard__done-path<?php echo ! $manual_path ? ' is-highlight' : ''; ?>">
					<h3 class="wpail-wizard__done-path-title"><?php esc_html_e( 'Import with AI', 'ai-layer' ); ?></h3>
					<p class="description"><?php esc_html_e( 'Draft entities from your existing pages — you review before publish.', 'ai-layer' ); ?></p>
					<?php if ( ! $has_ai_key ) : ?>
						<p class="wpail-wizard__done-path-note">
							<?php
							printf(
								/* translators: %s: link to AI setup step */
								esc_html__( 'Connect AI on %s first.', 'ai-layer' ),
								'<a href="' . esc_url( $ai_setup_url ) . '">' . esc_html__( 'AI Setup', 'ai-layer' ) . '</a>'
							);
							?>
						</p>
					<?php endif; ?>
					<?php if ( $has_ai_key ) : ?>
						<a href="<?php echo esc_url( $import_url ); ?>" class="button button-primary">
							<?php esc_html_e( 'Start AI Import', 'ai-layer' ); ?>
						</a>
					<?php else : ?>
						<span class="button button-primary disabled" aria-disabled="true">
							<?php esc_html_e( 'Start AI Import', 'ai-layer' ); ?>
						</span>
					<?php endif; ?>
				</div>

				<div class="wpail-wizard__done-path<?php echo $manual_path ? ' is-highlight' : ''; ?>">
					<h3 class="wpail-wizard__done-path-title"><?php esc_html_e( 'Add manually', 'ai-layer' ); ?></h3>
					<p class="description"><?php esc_html_e( 'Create and edit entities yourself in the admin.', 'ai-layer' ); ?></p>
					<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_DONE, 'path' => 'manual' ], admin_url( 'admin.php' ) ) ); ?>"
					   class="button button-secondary">
						<?php echo esc_html( $manual_path ? __( 'Checklist shown below', 'ai-layer' ) : __( 'Show checklist', 'ai-layer' ) ); ?>
					</a>
				</div>
			</div>

			<?php if ( $manual_path ) : ?>
				<div class="wpail-wizard__done-checklist">
					<p class="wpail-wizard__done-checklist-lead description"><?php esc_html_e( 'Work in any order. AI Import stays in the menu if you change your mind.', 'ai-layer' ); ?></p>
					<ul class="wpail-wizard__done-checklist-list">
						<?php
						$checklist = [
							[
								'label' => __( 'Business Profile', 'ai-layer' ),
								'url'   => admin_url( 'admin.php?page=wpail_business_profile' ),
							],
							[
								'label' => __( 'Services', 'ai-layer' ),
								'url'   => admin_url( 'edit.php?post_type=wpail_service' ),
							],
							[
								'label' => __( 'FAQs', 'ai-layer' ),
								'url'   => admin_url( 'edit.php?post_type=wpail_faq' ),
							],
							[
								'label' => __( 'Proof & Trust', 'ai-layer' ),
								'url'   => admin_url( 'edit.php?post_type=wpail_proof' ),
							],
							[
								'label' => __( 'Actions', 'ai-layer' ),
								'url'   => admin_url( 'edit.php?post_type=wpail_action' ),
							],
						];
						if ( Features::answers_enabled() ) {
							$checklist[] = [
								'label' => __( 'Answers', 'ai-layer' ),
								'url'   => admin_url( 'edit.php?post_type=wpail_answer' ),
							];
						}
						foreach ( $checklist as $row ) :
							?>
							<li>
								<a href="<?php echo esc_url( $row['url'] ); ?>"><?php echo esc_html( $row['label'] ); ?></a>
							</li>
						<?php endforeach; ?>
						<?php if ( ! Features::answers_enabled() ) : ?>
							<li class="wpail-wizard__done-checklist-pro">
								<?php esc_html_e( 'Answers', 'ai-layer' ); ?>
								<span class="wpail-pro-badge">Pro</span>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpail_answers_upgrade' ) ); ?>"><?php esc_html_e( 'Learn more', 'ai-layer' ); ?></a>
							</li>
						<?php endif; ?>
					</ul>
				</div>
			<?php endif; ?>

			<div class="wpail-wizard__nav" style="margin-top: 24px;">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpail_dashboard' ) ); ?>"
				   class="button button-primary">
					<?php esc_html_e( 'Go to Overview', 'ai-layer' ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( [ 'page' => 'wpail_setup_wizard', 'step' => self::STEP_SCAN ], admin_url( 'admin.php' ) ) ); ?>"
				   class="button button-secondary">
					<?php esc_html_e( 'Run wizard again', 'ai-layer' ); ?>
				</a>
			</div>

		</div>
		<?php
	}

	// ------------------------------------------------------------------
	// Helpers.
	// ------------------------------------------------------------------

	/**
	 * @return array<string, string>
	 */
	private static function build_steps( bool $has_woo ): array {
		$n     = 1;
		$steps = [
			self::STEP_SCAN    => $n++ . '. ' . __( 'Detect', 'ai-layer' ),
			self::STEP_PROFILE => $n++ . '. ' . __( 'Business Profile', 'ai-layer' ),
		];

		if ( $has_woo ) {
			$steps[ self::STEP_WOOCOMMERCE ] = $n++ . '. ' . __( 'WooCommerce', 'ai-layer' );
		}

		$steps[ self::STEP_DISCOVERY ] = $n++ . '. ' . __( 'Discovery', 'ai-layer' );
		$steps[ self::STEP_AI ]        = $n++ . '. ' . __( 'AI Setup', 'ai-layer' );
		$steps[ self::STEP_DONE ]      = $n . '. ' . __( 'Add content', 'ai-layer' );

		return $steps;
	}

}
