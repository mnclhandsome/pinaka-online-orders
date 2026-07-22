<?php
/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://www.pinakapos.com/
 * @since      1.0.0
 *
 * @package    Pinaka_POS
 * @subpackage Pinaka_POS/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Pinaka_POS
 * @subpackage Pinaka_POS/includes
 * @author     Pinakageeks <info@pinakapos.com>
 */
class Pinaka_ONLINE_POS {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      Pinaka_POS_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area and
	 * the public-facing side of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		
		if ( defined( 'Pinaka_POS_ONLINE_VERSION' ) ) {
			$this->version = Pinaka_POS_ONLINE_VERSION;
		} else {
			$this->version = '1.0.0';
		}

		$this->plugin_name = 'pinaka-pos';
		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();
		// $this->create_extra_column();
		// $this->create_log_table();
        // $this->create_devices_table();
		// $this->create_events_table();		
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - Pinaka_POS_Loader. Orchestrates the hooks of the plugin.
	 * - Pinaka_POS_i18n. Defines internationalization functionality.
	 * - Pinaka_POS_Admin. Defines all hooks for the admin area.
	 * - Pinaka_POS_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {
		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once PINAKA_POS_ONLINE_PLUGIN_DIR . 'includes/class-pinaka-pos-loader.php';

		/**
		 * The class responsible for defining internationalization functionality
		 * of the plugin.
		 */
		require_once PINAKA_POS_ONLINE_PLUGIN_DIR . 'includes/class-pinaka-pos-i18n.php';
		// require_once PINAKA_POS_ONLINE_PLUGIN_DIR . 'vendor/autoload.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once PINAKA_POS_ONLINE_PLUGIN_DIR . 'includes/Admin/class-pinaka-pos-admin.php';
		
		$this->loader = new Pinaka_POS_online_Loader();
	}

	
	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the Pinaka_POS_i18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale() {
		$plugin_i18n = new Pinaka_Pos_Online_i18n();

		$this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {

		$plugin_admin = new Pinaka_Pos_Online_Admin( $this->get_plugin_name(), $this->get_version() );
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'pinaka_online_pos_setup_menu' );
	}	


	/**
	 * Register all of the hooks related to the public-facing functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_public_hooks() {

    }
	public function get_plugin_name() {
		return $this->plugin_name;
	}
	public function get_version() {
		return $this->version;
	}
	public function run() {
		$this->loader->run();
	}
}