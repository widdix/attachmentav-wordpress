<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://attachmentav.com
 * @since      1.0.0
 *
 * @package    Attachmentav
 * @subpackage Attachmentav/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Attachmentav
 * @subpackage Attachmentav/admin
 * @author     widdix GmbH <hello@attachmentav.com>
 */
class Attachmentav_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

		
		add_action('admin_menu', array($this, 'add_plugin_page'));
		add_action('admin_init', array($this, 'page_init'));
		

	}

	/**
	 * Add options page
	 */
	public function add_plugin_page() {
		add_options_page(
			__( 'attachmentAV Settings', 'attachmentav' ), 
			'attachmentAV', 
			'manage_options', 
			'attachmentav', 
			array( $this, 'create_admin_page' )
		);
	}

	/**
	 * Options page callback
	 */
	public function create_admin_page() {
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'attachmentAV Settings', 'attachmentav' ); ?></h1>
			<form method="post" action="options.php">
			<?php
				// This prints out all hidden setting fields
				settings_errors( 'attachmentav' );
				settings_fields( 'attachmentav' );
				do_settings_sections( 'attachmentav' );
				submit_button();
			?>
			</form>
		</div>
		<?php
	}

	/**
	 * Register and add settings
	 */
	public function page_init() {        
		register_setting(
			'attachmentav', // Option group
			'attachmentav_api_key', // Option name
			array( $this, 'sanitize_api_key' ) // Sanitize
		);

		register_setting(
			'attachmentav', // Option group
			'attachmentav_block_unscannable', // Option name
			array( $this, 'sanitize_text' ) // Sanitize
		);

		register_setting(
			'attachmentav', // Option group
			'attachmentav_scan_wpforms', // Option name
			array( $this, 'sanitize_text' ) // Sanitize
		);

		register_setting(
			'attachmentav', // Option group
			'attachmentav_scan_wpfileupload', // Option name
			array( $this, 'sanitize_text' ) // Sanitize
		);

		register_setting(
			'attachmentav', // Option group
			'attachmentav_scan_wpcf7', // Option name
			array( $this, 'sanitize_text' ) // Sanitize
		);

		register_setting(
			'attachmentav', // Option group
			'attachmentav_scan_gravityforms', // Option name
			array( $this, 'sanitize_text' ) // Sanitize
		);

		register_setting(
			'attachmentav', // Option group
			'attachmentav_scan_forminator', // Option name
			array( $this, 'sanitize_text' ) // Sanitize
		);

		add_settings_section(
			'attachmentav_subscription', // ID
			__( 'Subscription', 'attachmentav' ), // Title
			array( $this, 'print_subscription_section' ), // Callback
			'attachmentav' // Page
		);

		add_settings_field(
			'attachmentav_api_key', // ID
			__( 'API Key', 'attachmentav' ), // Title 
			array( $this, 'print_api_key' ), // Callback
			'attachmentav', // Page
			'attachmentav_subscription' // Section           
		);

		add_settings_field(
			'attachmentav_upsell', // ID
			__( 'API Integration Available', 'attachmentav' ), // Title 
			array( $this, 'print_block_upsell' ), // Callback
			'attachmentav', // Page
			'attachmentav_subscription' // Section           
		);

		add_settings_section(
			'attachmentav_general', // ID
			__( 'General', 'attachmentav' ), // Title
			array( $this, 'print_general_section' ), // Callback
			'attachmentav' // Page
		); 

		add_settings_field(
			'attachmentav_block_unscannable', // ID
			__( 'Block unscannable files?', 'attachmentav' ), // Title 
			array( $this, 'print_block_unscannable' ), // Callback
			'attachmentav', // Page
			'attachmentav_general' // Section           
		);

		add_settings_section(
			'attachmentav_plugins', // ID
			__( 'Plugins', 'attachmentav' ), // Title
			array( $this, 'print_plugins_section' ), // Callback
			'attachmentav' // Page
		); 

		add_settings_field(
			'attachmentav_scan_wpforms', // ID
			/* translators: %s: name of a plugin */
			sprintf( __( 'Scan files uploaded with plugin "%s"?', 'attachmentav' ), 'WPForms' ), // Title 
			array( $this, 'print_block_scan_wpforms' ), // Callback
			'attachmentav', // Page
			'attachmentav_plugins' // Section           
		);

		add_settings_field(
			'attachmentav_scan_wpfileupload', // ID
			/* translators: %s: name of a plugin */
			sprintf( __( 'Scan files uploaded with plugin "%s"?', 'attachmentav' ), 'WordPress File Upload' ), // Title 
			array( $this, 'print_block_scan_wpfileupload' ), // Callback
			'attachmentav', // Page
			'attachmentav_plugins' // Section           
		);

		add_settings_field(
			'attachmentav_scan_wpcf7', // ID
			/* translators: 1: name of a plugin, 2: name of another plugin */
			sprintf( __( 'Scan files uploaded with plugin "%1$s" or "%2$s"?', 'attachmentav' ), 'Contact Form 7', 'Drag and Drop Multiple File Upload for Contact Form 7' ), // Title 
			array( $this, 'print_block_scan_wpcf7' ), // Callback
			'attachmentav', // Page
			'attachmentav_plugins' // Section           
		);

		add_settings_field(
			'attachmentav_scan_gravityforms', // ID
			/* translators: %s: name of a plugin */
			sprintf( __( 'Scan files uploaded with plugin "%s"?', 'attachmentav' ), 'Gravity Forms' ), // Title 
			array( $this, 'print_block_scan_gravityforms' ), // Callback
			'attachmentav', // Page
			'attachmentav_plugins' // Section           
		);

		add_settings_field(
			'attachmentav_scan_formidable', // ID
			/* translators: %s: name of a plugin */
			sprintf( __( 'Scan files uploaded with plugin "%s"?', 'attachmentav' ), 'Formidable Forms' ), // Title
			array( $this, 'print_block_scan_formidable' ), // Callback
			'attachmentav', // Page
			'attachmentav_plugins' // Section
		);

		add_settings_field(
			'attachmentav_scan_forminator', // ID
			/* translators: %s: name of a plugin */
			sprintf( __( 'Scan files uploaded with plugin "%s"?', 'attachmentav' ), 'Forminator' ), // Title
			array( $this, 'print_block_scan_forminator' ), // Callback
			'attachmentav', // Page
			'attachmentav_plugins' // Section
		);
	}

	public function sanitize_text( $input ) {
		return sanitize_text_field($input);
	}

	public function sanitize_api_key( $input ) {
		$api_key = sanitize_text_field($input);
		$response = wp_remote_get('https://eu.developer.attachmentav.com/v1/test', array(
			'timeout' => 30,
			'headers' => array(
				'x-api-key' => $api_key,
				'x-wordpress-site-url' => get_site_url(),
				'x-app' => 'attachmentav-wordpress',
			),
		));
		if (is_wp_error($response)) {
			$error_messages = implode(',', $response->get_error_messages());
			/* translators: %s: error message(s) returned by the request */
			add_settings_error('attachmentav_api_key', 'attachmentav_api_key', sprintf(__('Failed to verify license key (%s).', 'attachmentav'), $error_messages), 'error');
			return get_option( 'attachmentav_api_key' );
		} else {
			if ($response['response']['code'] == 204) {
				return $api_key;
			} else if ($response['response']['code'] == 401) {
				add_settings_error('attachmentav_api_key', 'attachmentav_api_key', __('License key is invalid.', 'attachmentav'), 'error');
				return get_option( 'attachmentav_api_key' );
			} else {
				/* translators: %s: HTTP status code */
				add_settings_error('attachmentav_api_key', 'attachmentav_api_key', sprintf(__('Failed to verify license key due to unknown error (%s).', 'attachmentav'), $response['response']['code']), 'error');
				return get_option( 'attachmentav_api_key' );
			}
		}
	}

	public function print_subscription_section()
	{
		/* translators: %s: URL of the subscription page */
		echo wp_kses_post(sprintf(__('<a target="_blank" href="%s">Subscribe to attachmentAV</a> and enter the API key below.', 'attachmentav'), esc_url('https://attachmentav.com/subscribe/wordpress/')));
	}

	public function print_block_upsell()
	{
		/* translators: %s: URL of the product page */
		echo wp_kses_post(sprintf(__('Take our antivirus protection beyond WordPress. Our API integrates with any workflow or application to secure your data wherever it lives. <a target="_blank" href="%s">Learn more</a>!', 'attachmentav'), esc_url('https://attachmentav.com/solution/virus-malware-scan-api/?utm_source=dashboard&utm_campaign=upsell')));
	}

	public function print_general_section()
	{
		echo esc_html__('Enter your settings below:', 'attachmentav');
	}

	public function print_plugins_section()
	{
		echo esc_html__('attachmentAV scans files uploaded via the following plugins as well:', 'attachmentav');
	}

	public function print_api_key() {
		printf(
			'<input type="text" name="attachmentav_api_key" value="%s" />', esc_attr(get_option('attachmentav_api_key'))
		);
		$response = wp_remote_get('https://eu.developer.attachmentav.com/v1/usage', array(
			'timeout' => 30,
			'headers' => array(
				'x-api-key' => get_option('attachmentav_api_key'),
				'x-wordpress-site-url' => get_site_url(),
				'x-app' => 'attachmentav-wordpress',
			),
		));
		if (is_wp_error($response)) {
			$error_messages = implode(',', $response->get_error_messages());
			/* translators: %s: error message(s) returned by the request */
			echo esc_html(sprintf(__('Failed to get usage (%s).', 'attachmentav'), $error_messages));
		} else {
			if ($response['response']['code'] == 200) {
				$body = json_decode($response['body'], true);
				$usage = $body['quota']['limit']-$body['credits'];
				$period = strtolower($body['quota']['period']);
				if ($period == 'day') {
					/* translators: 1: number of scans used, 2: maximum number of scans */
					$message = __('You used %1$s of your %2$s scans today.', 'attachmentav');
				} else if ($period == 'week') {
					/* translators: 1: number of scans used, 2: maximum number of scans */
					$message = __('You used %1$s of your %2$s scans this week.', 'attachmentav');
				} else if ($period == 'month') {
					/* translators: 1: number of scans used, 2: maximum number of scans */
					$message = __('You used %1$s of your %2$s scans this month.', 'attachmentav');
				} else {
					/* translators: 1: number of scans used, 2: maximum number of scans */
					$message = __('You used %1$s of your %2$s scans in the current period.', 'attachmentav');
				}
				echo esc_html(sprintf($message, $usage, $body['quota']['limit']));
			} else if ($response['response']['code'] == 401) {
				echo esc_html__('Could not get usage as license key is missing or invalid. Add a valid license key.', 'attachmentav');
			} else {
				/* translators: %s: HTTP status code */
				echo esc_html(sprintf(__('Failed to get usage due to unknown error (%s).', 'attachmentav'), $response['response']['code']));
			}
		}
	}

	private function print_yes_no_select( $name, $yes ) {
		printf(
			'<select name="%1$s"><option value="true"%2$s>%3$s</option><option value="false"%4$s>%5$s</option></select>',
			esc_attr($name),
			selected($yes, true, false),
			esc_html__('Yes', 'attachmentav'),
			selected($yes, false, false),
			esc_html__('No', 'attachmentav')
		);
	}

	public function print_block_unscannable() {
		$this->print_yes_no_select('attachmentav_block_unscannable', get_option('attachmentav_block_unscannable') == 'true');
	}

	public function print_block_scan_wpforms() {
		$this->print_yes_no_select('attachmentav_scan_wpforms', get_option('attachmentav_scan_wpforms') != 'false');
	}

	public function print_block_scan_wpfileupload() {
		$this->print_yes_no_select('attachmentav_scan_wpfileupload', get_option('attachmentav_scan_wpfileupload') != 'false');
	}

	public function print_block_scan_wpcf7() {
		$this->print_yes_no_select('attachmentav_scan_wpcf7', get_option('attachmentav_scan_wpcf7') != 'false');
	}

	public function print_block_scan_gravityforms() {
		$this->print_yes_no_select('attachmentav_scan_gravityforms', get_option('attachmentav_scan_gravityforms') != 'false');
	}

	public function print_block_scan_formidable() {
		echo esc_html__('Always active', 'attachmentav');
	}

	public function print_block_scan_forminator() {
		$this->print_yes_no_select('attachmentav_scan_forminator', get_option('attachmentav_scan_forminator') != 'false');
	}

	/** 
	 * Get the settings option array and print one of its values
	 */
	public function title_callback()
	{
		printf(
			'<input type="text" id="title" name="my_option_name[title]" value="%s" />',
			isset( $this->options['title'] ) ? esc_attr( $this->options['title']) : ''
		);
	}
	
	

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Attachmentav_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Attachmentav_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/attachmentav-admin.css', array(), $this->version, 'all' );

	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Attachmentav_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Attachmentav_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/attachmentav-admin.js', array( 'jquery' ), $this->version, false );

	}

}
