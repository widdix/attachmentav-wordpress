<?php

/**
 * Register all actions and filters for the plugin
 *
 * @link       https://attachmentav.com
 * @since      1.0.0
 *
 * @package    Attachmentav
 * @subpackage Attachmentav/includes
 */

/**
 * Register all actions and filters for the plugin.
 *
 * Maintain a list of all hooks that are registered throughout
 * the plugin, and register them with the WordPress API. Call the
 * run function to execute the list of actions and filters.
 *
 * @package    Attachmentav
 * @subpackage Attachmentav/includes
 * @author     widdix GmbH <hello@attachmentav.com>
 */
class Attachmentav_Loader {

	/**
	 * The array of actions registered with WordPress.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      array    $actions    The actions registered with WordPress to fire when the plugin loads.
	 */
	protected $actions;

	/**
	 * The array of filters registered with WordPress.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      array    $filters    The filters registered with WordPress to fire when the plugin loads.
	 */
	protected $filters;

	/**
	 * Initialize the collections used to maintain the actions and filters.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {

		$this->actions = array();
		$this->filters = array();

	}

	/**
	 * Add a new action to the collection to be registered with WordPress.
	 *
	 * @since    1.0.0
	 * @param    string               $hook             The name of the WordPress action that is being registered.
	 * @param    object               $component        A reference to the instance of the object on which the action is defined.
	 * @param    string               $callback         The name of the function definition on the $component.
	 * @param    int                  $priority         Optional. The priority at which the function should be fired. Default is 10.
	 * @param    int                  $accepted_args    Optional. The number of arguments that should be passed to the $callback. Default is 1.
	 */
	public function add_action( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
		$this->actions = $this->add( $this->actions, $hook, $component, $callback, $priority, $accepted_args );
	}

	/**
	 * Add a new filter to the collection to be registered with WordPress.
	 *
	 * @since    1.0.0
	 * @param    string               $hook             The name of the WordPress filter that is being registered.
	 * @param    object               $component        A reference to the instance of the object on which the filter is defined.
	 * @param    string               $callback         The name of the function definition on the $component.
	 * @param    int                  $priority         Optional. The priority at which the function should be fired. Default is 10.
	 * @param    int                  $accepted_args    Optional. The number of arguments that should be passed to the $callback. Default is 1
	 */
	public function add_filter( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
		$this->filters = $this->add( $this->filters, $hook, $component, $callback, $priority, $accepted_args );
	}

	/**
	 * A utility function that is used to register the actions and hooks into a single
	 * collection.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @param    array                $hooks            The collection of hooks that is being registered (that is, actions or filters).
	 * @param    string               $hook             The name of the WordPress filter that is being registered.
	 * @param    object               $component        A reference to the instance of the object on which the filter is defined.
	 * @param    string               $callback         The name of the function definition on the $component.
	 * @param    int                  $priority         The priority at which the function should be fired.
	 * @param    int                  $accepted_args    The number of arguments that should be passed to the $callback.
	 * @return   array                                  The collection of actions and filters registered with WordPress.
	 */
	private function add( $hooks, $hook, $component, $callback, $priority, $accepted_args ) {

		$hooks[] = array(
			'hook'          => $hook,
			'component'     => $component,
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args
		);

		return $hooks;

	}

	/**
	 * Register the filters and actions with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {

		foreach ( $this->filters as $hook ) {
			add_filter( $hook['hook'], array( $hook['component'], $hook['callback'] ), $hook['priority'], $hook['accepted_args'] );
		}

		foreach ( $this->actions as $hook ) {
			add_action( $hook['hook'], array( $hook['component'], $hook['callback'] ), $hook['priority'], $hook['accepted_args'] );
		}

		
		function attachmentav_upload_prefilter( $file ) {
			if ($file['size'] <= 25000000) { // Maximum file size for realtime scanning is 25 MB
				WP_Filesystem();
				global $wp_filesystem;
				$endpoint = 'https://eu.developer.attachmentav.com/v1/scan/sync/binary';
				$response = wp_remote_post( $endpoint, array(
					'timeout' => 60,
					'body'    => $wp_filesystem->get_contents($file['tmp_name']),
					'headers' => array(
						'x-api-key' => get_option('attachmentav_api_key'),
						'x-wordpress-site-url' => get_site_url(),
						'x-app' => 'attachmentav-wordpress',
						'Content-Type' => 'application/octet-stream',
					),
				));
				if (is_wp_error($response)) {
					$error_messages = implode(',', $response->get_error_messages());
					/* translators: %s: error message(s) returned by the scan request */
					$file['error'] = sprintf(__('attachmentAV: Failed to scan uploaded file for malware (%s).', 'attachmentav'), $error_messages);
				} else {
					if ($response['response']['code'] == 200) {
						$body = json_decode($response['body'], true);
						if ($body['status'] == 'no' && get_option('attachmentav_block_unscannable') == 'true') {
							$file['error'] = __('attachmentAV: Could not scan file (e.g., encrypted files). Upload blocked.', 'attachmentav');
						} else if ($body['status'] == 'infected') {
							/* translators: %s: name of the malware finding */
							$file['error'] = sprintf(__('attachmentAV: Uploaded file is infected (%s). Upload blocked.', 'attachmentav'), $body['finding']);
						}
					} else if ($response['response']['code'] == 401) {
						$file['error'] = __('attachmentAV: Could not scan uploaded file for malware as license key is missing or invalid.', 'attachmentav');
					} else if ($response['response']['code'] == 429) {
						$file['error'] = __("attachmentAV: You've reached the maximum number of malware scans.", 'attachmentav');
					} else {
						$file['error'] = __('attachmentAV: Failed to scan uploaded file for malware due to unknown error.', 'attachmentav');
					}
				}
			} else {
				if (get_option('attachmentav_block_unscannable') == 'true') {
					$file['error'] = __('attachmentAV: Could not scan file as it exceeds the maximum of 25 MB. Upload blocked. Go to settings and allow uploading unscannable files.', 'attachmentav');
				}
			}
			return $file;
		}
		add_filter( 'wp_handle_upload_prefilter', 'attachmentav_upload_prefilter');

		function attachmentav_add_action_links( $links ) {
			$url = get_admin_url() . "options-general.php?page=attachmentav";
			$settings_link = '<a href="' . $url . '">' . __('Settings', 'attachmentav') . '</a>';
			array_unshift($links, $settings_link);
			return $links;
		}
		add_filter( 'plugin_action_links_attachmentav/attachmentav.php', 'attachmentav_add_action_links' );

		function modify_media_meta($media_dims, $post) {
			$scanResult = get_post_meta( $post->ID, 'attachmentav_scan_result', true );
			$media_dims .= '<div><strong>' . esc_html__('attachmentAV Scan Result:', 'attachmentav') . "</strong> $scanResult</div>";
			return $media_dims;
		}
		add_filter('media_meta', "modify_media_meta", null, 2);

		function scan_attachment_block_unscannable($post_id) {
			if (get_option('attachmentav_block_unscannable') == 'true') {
				wp_delete_attachment($post_id, true);
			}
		}
		function scan_attachment_error($post_id, $error_code) {
			add_post_meta($post_id, 'attachmentav_scan_result', "error:" . $error_code);
			scan_attachment_block_unscannable($post_id);
		}
		function scan_attachment($post_id) {
			$file = get_attached_file($post_id);
			if (filesize($file) <= 25000000) { // Maximum file size for realtime scanning is 25 MB
				$endpoint = 'https://eu.developer.attachmentav.com/v1/scan/sync/binary';
				$response = wp_remote_post( $endpoint, array(
					'timeout' => 60,
					'body'    => file_get_contents($file),
					'headers' => array(
						'x-api-key' => get_option('attachmentav_api_key'),
						'x-wordpress-site-url' => get_site_url(),
						'x-app' => 'attachmentav-wordpress',
						'Content-Type' => 'application/octet-stream',
					),
				));
				if (is_wp_error($response)) {
					$error_messages = implode(',', $response->get_error_messages());
					error_log("attachmentAV: Failed to scan uploaded file for malware ({$error_messages}).");
					scan_attachment_error($post_id, 'client');
				} else {
					if ($response['response']['code'] == 200) {
						$body = json_decode($response['body'], true);
						add_post_meta($post_id, 'attachmentav_scan_result', $body['status']);
						if (array_key_exists('finding', $body)) {
							add_post_meta($post_id, 'attachmentav_scan_finding', $body['finding']);
						}
						if ($body['status'] == 'infected') {
							wp_delete_attachment($post_id, true);
						} else if ($body['status'] == 'no') {
							scan_attachment_block_unscannable($post_id);
						}
					} else if ($response['response']['code'] == 401) {
						scan_attachment_error($post_id, 'license_key_missing');
					} else if ($response['response']['code'] == 429) {
						scan_attachment_error($post_id, 'max_scans_reached');
					} else {
						scan_attachment_error($post_id, 'server');
					}
				}
			} else {
				scan_attachment_error($post_id, 'too_big');
			}
		}
		add_action('add_attachment', 'scan_attachment');

		function wpforms_scan_file($file) {
			if (filesize($file) <= 25000000) { // Maximum file size for realtime scanning is 25 MB
				$endpoint = 'https://eu.developer.attachmentav.com/v1/scan/sync/binary';
				$response = wp_remote_post($endpoint, array(
					'timeout' => 60,
					'body'    => file_get_contents($file),
					'headers' => array(
						'x-api-key' => get_option('attachmentav_api_key'),
						'x-wordpress-site-url' => get_site_url(),
						'x-app' => 'attachmentav-wordpress',
						'Content-Type' => 'application/octet-stream',
					),
				));
				if (is_wp_error($response)) {
					$error_messages = implode(',', $response->get_error_messages());
					error_log("attachmentAV: Failed to scan uploaded WPForms file for malware ({$error_messages}).");
					return array('status' => 'error:client');
				} else {
					if ($response['response']['code'] == 200) {
						return json_decode($response['body'], true);
					} else if ($response['response']['code'] == 401) {
						return array('status' => 'error:license_key_missing');
					} else if ($response['response']['code'] == 429) {
						return array('status' => 'error:max_scans_reached');
					} else {
						return array('status' => 'error:server');
					}
				}
			} else {
				if (get_option('attachmentav_block_unscannable') == 'true') {
					return array('status' => 'error:too_big');
				}
				return array('status' => 'no'); // not scannable, but allowed by the settings
			}
		}
		function wpforms_status2error($file, $filename, $ret) {
			wp_delete_file($file);
			if ($ret['status'] == 'infected') {
				if (!empty($ret['finding'])) {
					/* translators: 1: file name, 2: name of the malware finding */
					return sprintf(__('The file %1$s is infected and therefore blocked (%2$s)', 'attachmentav'), $filename, $ret['finding']);
				} else {
					/* translators: %s: file name */
					return sprintf(__('The file %s is infected and therefore blocked', 'attachmentav'), $filename);
				}
			} else if ($ret['status'] == 'no') {
				if (!empty($ret['finding'])) {
					/* translators: 1: file name, 2: name of the scan finding */
					return sprintf(__('The file %1$s is not scannable and therefore blocked (%2$s)', 'attachmentav'), $filename, $ret['finding']);
				} else {
					/* translators: %s: file name */
					return sprintf(__('The file %s is not scannable and therefore blocked', 'attachmentav'), $filename);
				}
			} else {
				return $ret['status'];
			}
		}
		function wpforms_process_entry_save($fields, $entry, $form_id, $form_data) {
			$upload_dir = wpforms_upload_dir();
			$upload_path = $upload_dir['path'];
			$form_directory = absint( $form_id ) . '-' . md5( $form_id . $form_data['created'] );
			$upload_path_form = wp_normalize_path( trailingslashit( $upload_path ) . $form_directory );
			foreach ($fields as $i => $field) {
				if ($field['type'] == 'file-upload') {
					$errors = [];
					if(!empty($field['value_raw'])) { // style modern
						foreach($field['value_raw'] as $v) {
							$file = trailingslashit($upload_path_form) . $v['file'];
							$ret = wpforms_scan_file($file);
							if ($ret['status'] == 'no') {
								if (get_option('attachmentav_block_unscannable') == 'true') {
									$errors[] = wpforms_status2error($file, $v['file_user_name'], $ret);
								}
							} else if ($ret['status'] == 'clean') {
								// continue
							} else {
								$errors[] = wpforms_status2error($file, $v['file_user_name'], $ret);
							}
						}
					} else if(!empty($field['value'])) { // style classic
						$file = trailingslashit($upload_path_form) . $field['file'];
						$ret = wpforms_scan_file($file);
						if ($ret['status'] == 'no') {
							if (get_option('attachmentav_block_unscannable') == 'true') {
								$errors[] = wpforms_status2error($file, $field['file_user_name'], $ret);
							}
						} else if ($ret['status'] == 'clean') {
							// continue
						} else {
							$errors[] = wpforms_status2error($file, $field['file_user_name'], $ret);
						}
					}
					if (count($errors) > 0) {
						wpforms()->process->errors[$form_data['id']][$i] = implode('; ', $errors);
					}
				}
			}
			return $fields;
		}
		if (get_option('attachmentav_scan_wpforms') != 'false') {
			add_action('wpforms_process_entry_save', 'wpforms_process_entry_save', 10, 4);
		}

		function wfu_after_file_loaded_error($wp_filesystem, $changable_data, $file, $error_message) {
			$changable_data['error_message'] = $error_message;
			$changable_data['admin_message'] = $error_message;
			$wp_filesystem->delete($file);
			return $changable_data;
		}
		function wfu_after_file_loaded($changable_data, $additional_data) {
			WP_Filesystem();
			global $wp_filesystem;
			if ($wp_filesystem->size($additional_data['file_path']) <= 25000000) { // Maximum file size for realtime scanning is 25 MB
				$endpoint = 'https://eu.developer.attachmentav.com/v1/scan/sync/binary';
				$response = wp_remote_post( $endpoint, array(
					'timeout' => 60,
					'body'    => $wp_filesystem->get_contents($additional_data['file_path']),
					'headers' => array(
						'x-api-key' => get_option('attachmentav_api_key'),
						'x-wordpress-site-url' => get_site_url(),
						'x-app' => 'attachmentav-wordpress',
						'Content-Type' => 'application/octet-stream',
					),
				));
				if (is_wp_error($response)) {
					$error_messages = implode(',', $response->get_error_messages());
					/* translators: %s: error message(s) returned by the scan request */
					$changable_data = wfu_after_file_loaded_error($wp_filesystem, $changable_data, $additional_data['file_path'], sprintf(__('Failed to scan uploaded file for malware (%s).', 'attachmentav'), $error_messages));
				} else {
					if ($response['response']['code'] == 200) {
						$body = json_decode($response['body'], true);
						if ($body['status'] == 'no' && get_option('attachmentav_block_unscannable') == 'true') {
							$changable_data = wfu_after_file_loaded_error($wp_filesystem, $changable_data, $additional_data['file_path'], __('Could not scan file (e.g., encrypted files). Upload blocked.', 'attachmentav'));
						} else if ($body['status'] == 'infected') {
							/* translators: %s: name of the malware finding */
							$changable_data = wfu_after_file_loaded_error($wp_filesystem, $changable_data, $additional_data['file_path'], sprintf(__('Uploaded file is infected (%s). Upload blocked.', 'attachmentav'), $body['finding']));
						}
					} else if ($response['response']['code'] == 401) {
						$changable_data = wfu_after_file_loaded_error($wp_filesystem, $changable_data, $additional_data['file_path'], __('Could not scan uploaded file for malware as license key is missing or invalid.', 'attachmentav'));
					} else if ($response['response']['code'] == 429) {
						$changable_data = wfu_after_file_loaded_error($wp_filesystem, $changable_data, $additional_data['file_path'], __("You've reached the maximum number of malware scans.", 'attachmentav'));
					} else {
						$changable_data = wfu_after_file_loaded_error($wp_filesystem, $changable_data, $additional_data['file_path'], __('Failed to scan uploaded file for malware due to unknown error.', 'attachmentav'));
					}
				}
			} else {
				if (get_option('attachmentav_block_unscannable') == 'true') {
					$changable_data = wfu_after_file_loaded_error($wp_filesystem, $changable_data, $additional_data['file_path'], __('Could not scan file as it exceeds the maximum of 25 MB. Upload blocked.', 'attachmentav'));
				}
			}
			return $changable_data;
		}
		if (get_option('attachmentav_scan_wpfileupload') != 'false') {
			add_filter('wfu_after_file_loaded', 'wfu_after_file_loaded', 10, 2);
		}

		function wpcf7_validate_file_error($result, $tag, $file, $error_message) {
			$result->invalidate($tag, $error_message);
			wp_delete_file($file);
			return $result;
		}
		function wpcf7_validate_file($result, $tag, $additional_data) {
			$uploaded_files = isset($additional_data['uploaded_files']) ? $additional_data['uploaded_files'] : array();
			if (is_wp_error($uploaded_files)) { // CF7 passes a WP_Error if it already rejected the upload (e.g., disallowed file type)
				return $result;
			}
			foreach ((array) $uploaded_files as $file) {
				if (filesize($file) <= 25000000) { // Maximum file size for realtime scanning is 25 MB
					$endpoint = 'https://eu.developer.attachmentav.com/v1/scan/sync/binary';
					$response = wp_remote_post( $endpoint, array(
						'timeout' => 60,
						'body'    => file_get_contents($file),
						'headers' => array(
							'x-api-key' => get_option('attachmentav_api_key'),
							'x-wordpress-site-url' => get_site_url(),
							'x-app' => 'attachmentav-wordpress',
							'Content-Type' => 'application/octet-stream',
						),
					));
					if (is_wp_error($response)) {
						$error_messages = implode(',', $response->get_error_messages());
						/* translators: %s: error message(s) returned by the scan request */
						$result = wpcf7_validate_file_error($result, $tag, $file, sprintf(__('Failed to scan uploaded file for malware (%s).', 'attachmentav'), $error_messages));
					} else {
						if ($response['response']['code'] == 200) {
							$body = json_decode($response['body'], true);
							if ($body['status'] == 'no' && get_option('attachmentav_block_unscannable') == 'true') {
								$result = wpcf7_validate_file_error($result, $tag, $file, __('Could not scan file (e.g., encrypted files). Upload blocked.', 'attachmentav'));
							} else if ($body['status'] == 'infected') {
								/* translators: %s: name of the malware finding */
								$result = wpcf7_validate_file_error($result, $tag, $file, sprintf(__('Uploaded file is infected (%s). Upload blocked.', 'attachmentav'), $body['finding']));
							}
						} else if ($response['response']['code'] == 401) {
							$result = wpcf7_validate_file_error($result, $tag, $file, __('Could not scan uploaded file for malware as license key is missing or invalid.', 'attachmentav'));
						} else if ($response['response']['code'] == 429) {
							$result = wpcf7_validate_file_error($result, $tag, $file, __("You've reached the maximum number of malware scans.", 'attachmentav'));
						} else {
							$result = wpcf7_validate_file_error($result, $tag, $file, __('Failed to scan uploaded file for malware due to unknown error.', 'attachmentav'));
						}
					}
				} else {
					if (get_option('attachmentav_block_unscannable') == 'true') {
						$result = wpcf7_validate_file_error($result, $tag, $file, __('Could not scan file as it exceeds the maximum of 25 MB. Upload blocked.', 'attachmentav'));
					}
				}
			}
			return $result;
		}
		function wpcf7_upload_file_name_custom_error($file, $error_message) {
			wp_delete_file($file);
			wp_send_json_error($error_message); // calls PHP's die to stop execution of request
		}
		function wpcf7_upload_file_name_custom($file, $filename) {
			if (filesize($file) <= 25000000) { // Maximum file size for realtime scanning is 25 MB
				$endpoint = 'https://eu.developer.attachmentav.com/v1/scan/sync/binary';
				$response = wp_remote_post($endpoint, array(
					'timeout' => 60,
					'body'    => file_get_contents($file),
					'headers' => array(
						'x-api-key' => get_option('attachmentav_api_key'),
						'x-wordpress-site-url' => get_site_url(),
						'x-app' => 'attachmentav-wordpress',
						'Content-Type' => 'application/octet-stream',
					),
				));
				if (is_wp_error($response)) {
					$error_messages = implode(',', $response->get_error_messages());
					/* translators: %s: error message(s) returned by the scan request */
					wpcf7_upload_file_name_custom_error($file, sprintf(__('Failed to scan uploaded file for malware (%s).', 'attachmentav'), $error_messages));
				} else {
					if ($response['response']['code'] == 200) {
						$body = json_decode($response['body'], true);
						if ($body['status'] == 'no' && get_option('attachmentav_block_unscannable') == 'true') {
							wpcf7_upload_file_name_custom_error($file, __('Could not scan file (e.g., encrypted files). Upload blocked.', 'attachmentav'));
						} else if ($body['status'] == 'infected') {
							/* translators: %s: name of the malware finding */
							wpcf7_upload_file_name_custom_error($file, sprintf(__('Uploaded file is infected (%s). Upload blocked.', 'attachmentav'), $body['finding']));
						}
					} else if ($response['response']['code'] == 401) {
						wpcf7_upload_file_name_custom_error($file, __('Could not scan uploaded file for malware as license key is missing or invalid.', 'attachmentav'));
					} else if ($response['response']['code'] == 429) {
						wpcf7_upload_file_name_custom_error($file, __("You've reached the maximum number of malware scans.", 'attachmentav'));
					} else {
						wpcf7_upload_file_name_custom_error($file, __('Failed to scan uploaded file for malware due to unknown error.', 'attachmentav'));
					}
				}
			} else {
				if (get_option('attachmentav_block_unscannable') == 'true') {
					wpcf7_upload_file_name_custom_error($file, __('Could not scan file as it exceeds the maximum of 25 MB. Upload blocked.', 'attachmentav'));
				}
			}
		}
		if (get_option('attachmentav_scan_wpcf7') != 'false') {
			add_action('wpcf7_upload_file_name_custom', 'wpcf7_upload_file_name_custom', 10, 2 ); // This hook is not provided by CF7 as the name implies, it is provided by "Drag and Drop Multiple File Upload for Contact Form 7"
			add_filter('wpcf7_validate_file*', 'wpcf7_validate_file', 20, 3);
			add_filter('wpcf7_validate_file', 'wpcf7_validate_file', 20, 3);
		}

		function gform_scan_file($file_path, $filename) {
			if (filesize($file_path) <= 25000000) {
				$endpoint = 'https://eu.developer.attachmentav.com/v1/scan/sync/binary';
				$response = wp_remote_post($endpoint, array(
					'timeout' => 60,
					'body'    => file_get_contents($file_path),
					'headers' => array(
						'x-api-key' => get_option('attachmentav_api_key'),
						'x-wordpress-site-url' => get_site_url(),
						'x-app' => 'attachmentav-wordpress',
						'Content-Type' => 'application/octet-stream',
					),
				));
				if (is_wp_error($response)) {
					$error_messages = implode(',', $response->get_error_messages());
					/* translators: 1: file name, 2: error message(s) returned by the scan request */
					return sprintf(__('attachmentAV: Failed to scan %1$s for malware (%2$s).', 'attachmentav'), $filename, $error_messages);
				}
				if ($response['response']['code'] == 200) {
					$body = json_decode($response['body'], true);
					if ($body['status'] == 'no' && get_option('attachmentav_block_unscannable') == 'true') {
						/* translators: %s: file name */
						return sprintf(__('attachmentAV: Could not scan %s (e.g., encrypted files). Upload blocked.', 'attachmentav'), $filename);
					} else if ($body['status'] == 'infected') {
						/* translators: 1: file name, 2: name of the malware finding */
						return sprintf(__('attachmentAV: %1$s is infected (%2$s). Upload blocked.', 'attachmentav'), $filename, $body['finding']);
					}
					return null;
				} else if ($response['response']['code'] == 401) {
					/* translators: %s: file name */
					return sprintf(__('attachmentAV: Could not scan %s for malware as license key is missing or invalid.', 'attachmentav'), $filename);
				} else if ($response['response']['code'] == 429) {
					return __("attachmentAV: You've reached the maximum number of malware scans.", 'attachmentav');
				} else {
					/* translators: %s: file name */
					return sprintf(__('attachmentAV: Failed to scan %s for malware due to unknown error.', 'attachmentav'), $filename);
				}
			} else {
				if (get_option('attachmentav_block_unscannable') == 'true') {
					/* translators: %s: file name */
					return sprintf(__('attachmentAV: Could not scan %s as it exceeds the maximum of 25 MB. Upload blocked.', 'attachmentav'), $filename);
				}
				return null;
			}
		}
		function gform_validation_scan($validation_result) {
			$form = $validation_result['form'];
			foreach ($form['fields'] as &$field) {
				if ($field->get_input_type() !== 'fileupload') {
					continue;
				}
				$input_name = 'input_' . $field->id;
				if ($field->multipleFiles) {
					if (isset(GFFormsModel::$uploaded_files[$form['id']][$input_name])) {
						$tmp_path = GFFormsModel::get_upload_path($form['id']) . '/tmp/';
						if (method_exists('GFFormsModel', 'get_tmp_upload_location')) { // Gravity Forms >= 2.9.2, the folder can be customized with a filter
							$tmp_path = trailingslashit(GFFormsModel::get_tmp_upload_location($form['id'])['path']);
						}
						$allowed_files = array();
						$errors = array();
						foreach (GFFormsModel::$uploaded_files[$form['id']][$input_name] as $file_info) {
							$tmp_file = empty($file_info['temp_filename']) ? '' : $tmp_path . wp_basename($file_info['temp_filename']);
							if (!is_file($tmp_file)) {
								$allowed_files[] = $file_info;
								continue;
							}
							$error = gform_scan_file($tmp_file, $file_info['uploaded_filename']);
							if ($error === null) {
								$allowed_files[] = $file_info;
							} else {
								// Gravity Forms has already stored the file in a folder that is accessible via HTTP.
								wp_delete_file($tmp_file);
								$errors[] = esc_html($error);
							}
						}
						if (!empty($errors)) {
							$validation_result['is_valid'] = false;
							$field->failed_validation = true;
							$field->validation_message = implode('<br>', array_unique($errors));
							// Remove the deleted files from the form, so that it can be submitted again.
							if (method_exists($field, 'set_submission_files')) { // Gravity Forms >= 2.9.18
								$files = $field->get_submission_files();
								$files['existing'] = $allowed_files;
								$field->set_submission_files($files);
							} else {
								GFFormsModel::$uploaded_files[$form['id']][$input_name] = $allowed_files;
							}
						}
					}
				} else {
					if (!empty($_FILES[$input_name]['tmp_name'])) {
						$error = gform_scan_file($_FILES[$input_name]['tmp_name'], $_FILES[$input_name]['name']);
						if ($error !== null) {
							$validation_result['is_valid'] = false;
							$field->failed_validation = true;
							$field->validation_message = $error;
						}
					}
				}
			}
			$validation_result['form'] = $form;
			return $validation_result;
		}
		if (get_option('attachmentav_scan_gravityforms') != 'false') {
			add_filter('gform_validation', 'gform_validation_scan');
		}

		function attachmentav_forminator_scan_file($file_path, $filename) {
			if (filesize($file_path) <= 25000000) { // Maximum file size for realtime scanning is 25 MB
				$endpoint = 'https://eu.developer.attachmentav.com/v1/scan/sync/binary';
				$response = wp_remote_post($endpoint, array(
					'timeout' => 60,
					'body'    => file_get_contents($file_path),
					'headers' => array(
						'x-api-key' => get_option('attachmentav_api_key'),
						'x-wordpress-site-url' => get_site_url(),
						'x-app' => 'attachmentav-wordpress',
						'Content-Type' => 'application/octet-stream',
					),
				));
				if (is_wp_error($response)) {
					$error_messages = implode(',', $response->get_error_messages());
					/* translators: 1: file name, 2: error message(s) returned by the scan request */
					return sprintf(__('attachmentAV: Failed to scan %1$s for malware (%2$s).', 'attachmentav'), $filename, $error_messages);
				}
				if ($response['response']['code'] == 200) {
					$body = json_decode($response['body'], true);
					if ($body['status'] == 'no' && get_option('attachmentav_block_unscannable') == 'true') {
						/* translators: %s: file name */
						return sprintf(__('attachmentAV: Could not scan %s (e.g., encrypted files). Upload blocked.', 'attachmentav'), $filename);
					} else if ($body['status'] == 'infected') {
						/* translators: 1: file name, 2: name of the malware finding */
						return sprintf(__('attachmentAV: %1$s is infected (%2$s). Upload blocked.', 'attachmentav'), $filename, $body['finding']);
					}
					return null;
				} else if ($response['response']['code'] == 401) {
					/* translators: %s: file name */
					return sprintf(__('attachmentAV: Could not scan %s for malware as license key is missing or invalid.', 'attachmentav'), $filename);
				} else if ($response['response']['code'] == 429) {
					return __("attachmentAV: You've reached the maximum number of malware scans.", 'attachmentav');
				} else {
					/* translators: %s: file name */
					return sprintf(__('attachmentAV: Failed to scan %s for malware due to unknown error.', 'attachmentav'), $filename);
				}
			} else {
				if (get_option('attachmentav_block_unscannable') == 'true') {
					/* translators: %s: file name */
					return sprintf(__('attachmentAV: Could not scan %s as it exceeds the maximum of 25 MB. Upload blocked.', 'attachmentav'), $filename);
				}
				return null;
			}
		}
		function attachmentav_forminator_submit_errors($submit_errors, $form_id, $field_data_array) {
			// The filter fires multiple times per submission (validation, upload, and
			// transfer phase); $scanned prevents scanning the same file twice.
			static $scanned = array();
			foreach ($field_data_array as $field) {
				if (!isset($field['field_type']) || $field['field_type'] !== 'upload') {
					continue;
				}
				if (empty($field['value']['file']['file_path'])) {
					continue;
				}
				$paths = (array) $field['value']['file']['file_path'];
				foreach ($paths as $path) {
					if (isset($scanned[$path]) || !file_exists($path)) {
						continue;
					}
					$scanned[$path] = true;
					// Forminator stores uploads as {12 random chars}-{original name}; strip
					// the prefix so error messages show the name the user uploaded.
					$display_name = preg_replace('/^[a-zA-Z0-9]{12}-/', '', basename($path));
					$error = attachmentav_forminator_scan_file($path, $display_name);
					if ($error !== null) {
						wp_delete_file($path);
						$submit_errors[][$field['name']] = $error;
					}
				}
			}
			return $submit_errors;
		}
		if (get_option('attachmentav_scan_forminator') != 'false') {
			add_filter('forminator_custom_form_submit_errors', 'attachmentav_forminator_submit_errors', 10, 3);
		}
	}
}
