<?php
namespace EarthAsylumConsulting\Extensions;

defined( 'ABSPATH' ) || exit;

if (! class_exists(__NAMESPACE__.'\object_cache_admin', false) )
{
	/**
	 * Extension: eacObjectCache - SQLite and APCu powered WP_Object_Cache Drop-in.
	 *
	 * @category	WordPress Plugin
	 * @package		{eac}Doojigger Utilities\{eac}Doojigger Object Cache
	 * @author		Kevin Burkholder <KBurkholder@EarthAsylum.com>
	 * @copyright	Copyright (c) 2026 EarthAsylum Consulting <www.EarthAsylum.com>
	 * @link		https://eacDoojigger.earthasylum.com/
	 */

	class object_cache_admin extends \EarthAsylumConsulting\abstract_extension
	{
		/**
		 * @var string extension version
		 */
		const VERSION	= '26.1211.1';

		/**
		 * @var string to set default tab name
		 */
		const TAB_NAME	= 'Object Cache';

		/**
		 * @var string|array|bool to set (or disable) default group display/switch
		 * 		false 		disable the 'Enabled'' option for this group
		 * 		string 		the label for the 'Enabled' option
		 * 		array 		override options for the 'Enabled' option (label,help,title,info, etc.)
		 */
		const ENABLE_OPTION	= false;

		/**
		 * @var object of WP_Config
		 */
		private $wpConfig;


		/**
		 * constructor method
		 *
		 * @param 	object	$plugin main plugin object
		 * @return 	void
		 */
		public function __construct($plugin)
		{
			parent::__construct($plugin, self::ALLOW_ADMIN|self::ONLY_ADMIN|self::ALLOW_NETWORK);

			$this->registerExtension( self::TAB_NAME );

			if ($this->is_admin())
			{
				$this->wpConfig = $this->wpconfig_handle();

				register_activation_hook(dirname(__DIR__).'/eacObjectCache.php',function()
					{
						$this->install_object_cache('update');
					}
				);
				register_deactivation_hook(dirname(__DIR__).'/eacObjectCache.php',function()
					{
						$this->install_object_cache('delete');
					}
				);

				// Register plugin options when needed
				$this->add_action( "options_settings_page", array($this, 'admin_options_settings') );
				// Add contextual help
				$this->add_action( 'options_settings_help', array($this, 'admin_options_help') );
			}
		}


		/**
		 * initialize method - called from main plugin
		 *
		 * @return 	void
		 */
		public function initialize()
		{
			if ( ! parent::initialize() ) return; // disabled

			if (defined('EAC_OBJECT_CACHE_VERSION'))
			{
				global $wp_object_cache;

				$wp_object_cache->log_stats 		= $wp_object_cache->log_stats || (
					(defined('QM_VERSION') && (!defined('QM_DISABLED') || !QM_DISABLED )) ||
					(defined('EACDOOJIGGER_VERSION')) // if we're here, this is true
				);
			}
		}


		/**
		 * register options on options_settings_page
		 *
		 * @return void
		 */
		public function admin_options_settings(): void
		{
			$check = $this->checkForInstall('sqlite');

			if ( $check !== true )
			{
				$this->registerExtensionOptions( self::TAB_NAME,
					[
						'_sqlite_version' 	=> array(
								'type'		=> 	'display',
								'label'		=> 	'SQLite Object Cache',
								'default'	=> 	$check['message'],
						),
					]
				);
			//	return;
			}
			else
			{
				global $wp_object_cache;
				$using = (defined('EAC_OBJECT_CACHE_USE_DB')) ? EAC_OBJECT_CACHE_USE_DB : true;
				$using = ($using) ? 'Enabled' : '';
				$stats = (defined('EAC_OBJECT_CACHE_VERSION')) ? $wp_object_cache->getStatsDB() : [[0,0]];
				$stats = end($stats);
				$disabled  = (is_multisite() && !$this->plugin->is_network_admin()) ? 'disabled' : false;
				$this->registerExtensionOptions( self::TAB_NAME,
					[
						'_sqlite_version' 	=> array(
								'type'		=> 	'switch',
								'label'		=> 	'SQLite Database Cache',
								'options'	=>	['Use SQLite Cache'=>'Enabled'],
								'default'	=>	$using,
								'title'		=> 	'SQLite Version '.\SQLite3::version()['versionString'],
								'info'		=>	($stats[1]) ?
												'<small>* The cache has '.
												'<output style="color:blue;">'.number_format($stats[1],0).'</output>'.
												' records using ~'.
												'<output style="color:blue;">'.number_format($stats[2] / MB_IN_BYTES, 1).'MB</output>'.
												' of storage in a '.
												'<output style="color:blue;">'.number_format($stats[3] / MB_IN_BYTES, 1).'MB</output>'.
												' database file.</small>'
												: '',
								'validate'	=>	[$this, 'validate_config_option'],
								'attributes'=> 	($disabled) ? ['disabled'=>$disabled] : [],
						),
					]
				);
			}

			$check = $this->checkForInstall('apcu');

			if ( $check !== true )
			{
				$this->registerExtensionOptions( self::TAB_NAME,
					[
						'_apcu_version' 	=> array(
								'type'		=> 	'display',
								'label'		=> 	'APCu Memory Cache',
								'default'	=> 	$check['message'],
						),
					]
				);
			//	return;
			}
			else
			{
				global $wp_object_cache;
				$using = (defined('EAC_OBJECT_CACHE_USE_APCU')) ? EAC_OBJECT_CACHE_USE_APCU : true;
				$using = ($using) ? 'Enabled' : '';
				$stats = (defined('EAC_OBJECT_CACHE_VERSION')) ? $wp_object_cache->getStatsAPCu() : [[0,0]];
				$stats = end($stats);
				$disabled  = (is_multisite() && !$this->plugin->is_network_admin()) ? 'disabled' : false;
				$this->registerExtensionOptions( self::TAB_NAME,
					[
						'_apcu_version' 	=> array(
								'type'		=> 	'switch',
								'label'		=> 	'APCu Memory Cache',
								'title'		=> 	'APCu Version '.phpversion('apcu'),
								'options'	=>	['Use APCu Cache'=>'Enabled'],
								'default'	=>	$using,
								'info'		=>	($stats[1]) ?
												'<small>* The cache has '.
												'<output style="color:blue;">'.number_format($stats[1],0).'</output>'.
												' records using ~'.
												'<output style="color:blue;">'.number_format($stats[2] / MB_IN_BYTES, 1).'MB</output>'.
												' of memory.</small>'
												: '',
								'validate'	=>	[$this, 'validate_config_option'],
								'attributes'=> 	($disabled) ? ['disabled'=>$disabled] : [],
						),
					]
				);
			}

			$check = $this->checkForInstall('cache');

			if ( $check !== true )
			{
				$this->registerExtensionOptions( self::TAB_NAME,
					[
						'_cache_missing' 		=> array(
								'type'		=> 	'display',
								'label'		=> 	'Object Cache',
								'default'	=> 	$check['message'],
						),
					]
				);
				return;
			}

			$check = $this->checkForInstall('existing');

			if ( $check !== true )
			{
				$this->registerExtensionOptions( self::TAB_NAME,
					[
						'_3rd_party' 		=> array(
								'type'		=> 	'display',
								'title'		=> 	$check['data']['Title'],
								'label'		=> 	'Object Cache',
								'default'	=> 	$check['message'],
						),
					]
				);
				return;
			}

			if ($this->checkForInstall('admin') === true && $this->checkForInstall('source') === true)
			{
				$default = $this->varPost('_btnCacheInstall') ?: ((defined('EAC_OBJECT_CACHE_VERSION')) ? 'Install' : 'Uninstall');
				$default = ($default=='Install') ? 'Uninstall' : 'Install';
				$this->registerExtensionOptions( self::TAB_NAME,
					[
						'_btnCacheInstall' 	=> array(
								'type'		=> 	'button',
								'label'		=> 	'Object Cache',
								'default'	=> 	$default,
								'info'		=>	$default.' the {eac}ObjectCache drop-in.'.
												"<br/>* Requires write access to wp-content folder.",
								'validate'	=>	[$this, 'install_object_cache'],
						),
					]
				);
			}

			if (defined('EAC_OBJECT_CACHE_VERSION'))
			{
				$this->registerExtensionOptions( self::TAB_NAME,
					[
						'_btnCacheFlush' 	=> array(
								'type'		=> 	'button',
								'label'		=> 	'Flush Objects',
								'default'	=> 	'Erase Cache',
								'tooltip'	=>	'Erase the persistent object cache.',
								'validate'	=>	[$this,'validate_config_option'],
						),
					]
				);

				if ($this->checkForInstall('admin') === true)
				{
					$schedules = ['Never' => ''];
					foreach ($this->cron->getIntervals('core+self') as $name => $interval) {
						$schedules[ $interval['display'] ] = $name;
					}
					$this->registerExtensionOptions( self::TAB_NAME,
						[
							'cache_rebuild' 	=> array(
									'type'		=> 	'select',
									'label'		=> 	'Rebuild Cache',
									'options'	=> 	$schedules,
									'info'		=>	'Invalidate and rebuild the persistent object cache on a regular schedule. '.
													'This keeps the cache at a reasonable size on high-volumn sites or mult-site networks.',
							),
						]
					);
				};

				$this->registerExtensionOptions( self::TAB_NAME,
					[
						'object_cache_stats'	=> array(
								'type'		=> 	'select',
								'label'		=> 	'Sampling',
								'options'	=>  [
													"Disabled"					=> 0,
													"Each Request"				=> 1,
													"Every 10th Request"		=> 10,
													"Every 25th Request"		=> 25,
													"Every 50th Request"		=> 50,
													"Every 100th Request"		=> 100,
													"Every 250th Request"		=> 250,
													"Every 500th Request"		=> 500,
													"Every 1,000th Request"		=> 1000,
													"Every 2,500th Request"		=> 2500,
													"Every 5,000th Request"		=> 5000,
												],
								'default'	=>	'',
								'info'		=> 	'Sample and display object cache counts in a notification block on administrator pages.',
						),
					]
				);


				if (method_exists($this->plugin,'isAdvancedMode') && $this->plugin->isAdvancedMode('settings'))
				{
					// updates to wp-config.php...
					if ($this->wpConfig) {
						$this->admin_options_settings_advanced();
					}
				}
			}
		}


		/**
		 * register advanced options on options_settings_page
		 *
		 * @return void
		 */
		public function admin_options_settings_advanced(): void
		{
			global $wp_object_cache;

			$this->registerExtensionOptions( self::TAB_NAME,
				[
					'_advanced'			=> array(
							'type'		=> 	'display',
							'label'		=> 	'<p><span class="dashicons dashicons-performance"></span></p>',
							'default'	=>	'<p><strong>Advanced options update settings in the wp-config.php file.</strong></p>',
					),
				]
			);
			$usingAPCu = (defined('EAC_OBJECT_CACHE_USE_APCU')) ? EAC_OBJECT_CACHE_USE_APCU : true;
			if ($usingAPCu && $this->checkForInstall('apcu') === true)
			{
				global $wp_object_cache;
				$using = (defined('EAC_OBJECT_CACHE_OPTIMIZE_MEMORY')) ? EAC_OBJECT_CACHE_OPTIMIZE_MEMORY : false;
				$using = ($using) ? 'Enabled' : '';
				$this->registerExtensionOptions( self::TAB_NAME,
					[
						'_opt_memory' 		=> array(
								'type'		=> 	'switch',
								'label'		=> 	'Memory Optimization',
								'options'	=>	['Optimize Memory'=>'Enabled'],
								'default'	=>	$using,
								'info'		=>	'Optimize memory usage between APCu shared memory and process memory, '.
												'reducing per-process memory use.',
								'help'		=> 	"When using APCu memory caching, optimize internal memory by not storing APCu data in the L1 memory cache. ".
												"This may slightly increase processing time as most cache hits will come through APCu ".
												"but will reduce the per-process memory usage.",
								'validate'	=>	[$this, 'validate_config_option'],
						),
					]
				);
			}

			$usingDB = (defined('EAC_OBJECT_CACHE_USE_DB')) ? EAC_OBJECT_CACHE_USE_DB : true;
			if ($usingDB && $this->checkForInstall('sqlite') === true)
			{
				$this->registerExtensionOptions( self::TAB_NAME,[
					'_mmap_size'			=> array(
							'type'		=> 	'select',
							'label'		=> 	'Memory Mapped I/O',
							'options'	=>  [
												"Disabled"				=>  0,
												"2MB"					=>  2 * MB_IN_BYTES,
												"4MB"					=>  4 * MB_IN_BYTES,
												"8MB"					=>  8 * MB_IN_BYTES,
												"12MB"					=> 12 * MB_IN_BYTES,
												"16MB"					=> 16 * MB_IN_BYTES,
												"24MB"					=> 24 * MB_IN_BYTES,
												"32MB"					=> 32 * MB_IN_BYTES,
												"48MB"					=> 48 * MB_IN_BYTES,
												"64MB"					=> 64 * MB_IN_BYTES,
												"128MB"					=> 128 * MB_IN_BYTES,
											],
							'default'	=>	(int)$wp_object_cache->mmap_size,
							'info'		=> 	'Sets the maximum number of bytes that are set aside for memory-mapped I/O.',
							'validate'	=>	[$this,'validate_config_option'],
					),

					'_timeout'			=> array(
							'type'		=> 	'number',
							'label'		=> 	'SQLite Timeout',
							'default'	=>	(int)$wp_object_cache->timeout,
							'after'		=> ' seconds',
							'info'		=> 	'Set the SQLite database timeout.',
							'attributes'=>	['min'=>'1','max'=>'8','step'=>'1'],
							'validate'	=>	[$this,'validate_config_option'],
					),

					'_retries'			=> array(
							'type'		=> 	'number',
							'label'		=> 	'SQLite Retries',
							'default'	=>	(int)$wp_object_cache->max_retries,
							'after'		=> ' attempts',
							'info'		=> 	'Set the number of retries to attempt on critical actions.',
							'attributes'=>	['min'=>'1','max'=>'8','step'=>'1'],
							'validate'	=>	[$this,'validate_config_option'],
					),

					'object_cache_delayed_writes'	=> array(
							'type'		=> 	'select',
							'label'		=> 	'Delayed Writes',
							'options'	=>  [
												"Disabled"				=> 0, 	// false
												"8 Records"				=> 8,
												"16 Records"			=> 16,
												"32 Records"			=> 32,
												"64 Records"			=> 64,
												"96 Records"			=> 96,
												"128 Records"			=> 128,
												"256 Records"			=> 256,
												"Unlimited"				=> 1,	// true
											],
							'default'	=>	(int)$wp_object_cache->delayed_writes,
							'info'		=> 	'Write-Back Caching - Set the number of records to hold in memory before writing to disk.',
							'help'		=> 	"[info] The lower the number, the more frequent physical disk writes, but greater integrity. ".
											"A Higher value means fewer disk writes and faster operation. ".
											"Records are always written at the end of the script process (page load).",
							'validate'	=>	[$this,'validate_config_option'],
					),

					'_default_expire'	=> array(
							'type'		=> 	'select',
							'label'		=> 	'Default Expiration',
							'options'	=>  [
												"Cache in memory only"		=> -1,
												"Expire after 1 Minute"		=> MINUTE_IN_SECONDS,
												"Expire after 5 Minutes"	=> MINUTE_IN_SECONDS * 5,
												"Expire after 30 Minutes"	=> MINUTE_IN_SECONDS * 30,
												"Expire after 1 Hour"		=> HOUR_IN_SECONDS,
												"Expire after 12 Hours"		=> HOUR_IN_SECONDS * 12,
												"Expire after 1 Day"		=> DAY_IN_SECONDS,
												"Expire after 1 Week"		=> WEEK_IN_SECONDS,
												"Expire after 1 Month"		=> MONTH_IN_SECONDS,
												"No expiration"				=> 0,
											],
							'default'	=>	$wp_object_cache->default_expire,
							'info'		=> 	'Set the default when an object key does not specify an expiration time.',
							'help'		=> 	"[info] Cache persistence may sometimes causes issues. Here we can set a default expiration ".
											"to alleviate problems and/or improve performance by limiting cache data.",
							'validate'	=>	[$this,'validate_config_option'],
					),

					'_prefetch_misses'	=> array(
							'type'		=> 	'switch',
							'label'		=> 	'Pre-fetch Misses',
							'options'	=>	['Enabled'=>1],
							'default'	=>	(int)$wp_object_cache->prefetch_misses,
							'info'		=> 	'Pre-fetching cache misses prevents repeated, unnecessary reads of the L2 cache (disabled with APCu).',
							'validate'	=>	[$this,'validate_config_option'],
					),

					'_probability'		=> array(
							'type'		=> 	'select',
							'label'		=> 	'Probablity Factor',
							'options'	=>  [
												"1 in 10 Requests"			=> 10,
												"1 in 25 Requests"			=> 25,
												"1 in 50 Requests"			=> 50,
												"1 in 100 Requests"			=> 100,
												"1 in 250 Requests"			=> 250,
												"1 in 500 Requests"			=> 500,
												"1 in 1,000 Requests"		=> 1000,
												"1 in 2,500 Requests"		=> 2500,
												"1 in 5,000 Requests"		=> 5000,
												"1 in 10,000 Requests"		=> 10000,
											],
							'default'	=>	$wp_object_cache->probability,
							'info'		=> 	'Determines how often expired objects are purged and the SQLite table is optimized.',
							'validate'	=>	[$this,'validate_config_option'],
					),

					'object_cache_prefetch_groups' 	=> array(
							'type'		=>	'textarea',
							'label'		=>	"Pre-fetch Groups ",
					//		'default'	=>	 (defined('EAC_OBJECT_CACHE_PREFETCH_GROUPS') && is_array(EAC_OBJECT_CACHE_PREFETCH_GROUPS))
					//							? implode(', ',EAC_OBJECT_CACHE_PREFETCH_GROUPS) : '',
							'info'		=>	"Pre-fetch specific object groups from L2 cache at startup (disabled with APCu).",
							'help'		=>	"[info] Pre-fretching a group of records may be much faster than loading each key individually, ".
											"but may load keys that are not neaded, using memory unnecessarily.",
							'height'	=>	'2',
					),
				]);
			}

			$this->registerExtensionOptions( self::TAB_NAME,
				[
					'object_cache_nonp_groups' 		=> array(
							'type'		=>	'textarea',
							'label'		=>	"Non-Persistent Groups ",
					//		'default'	=>	 (defined('EAC_OBJECT_CACHE_NON_PERSISTENT_GROUPS') && is_array(EAC_OBJECT_CACHE_NON_PERSISTENT_GROUPS))
					//							? implode(', ',EAC_OBJECT_CACHE_NON_PERSISTENT_GROUPS) : '',
							'info'		=>	"Cache groups that should not be stored in the persistent cache.",
							'help'		=>	"[info] Non-persistent groups are object groups that do not persist across page loads. ".
											"This may be another method to alleviate issues caused by cache persistence ".
											"or improve performance by limiting cache data.",
							'height'	=>	'2',
					),
				]
			);

			// reload page after submit so we show changes to wp-config constants
			$this->add_action('options_form_post', function($posted)
				{
					$this->page_reload(true);
				}
			);
		}


		/**
		 * validate/set config options
		 *
		 * @return	mixed
		 */
 		public function validate_config_option($value, $fieldName, $metaData, $priorValue)
		{
			global $wp_object_cache;
			switch ($fieldName)
			{
				case '_btnCacheFlush':
					wp_cache_flush_blog();
					break;
				case '_sqlite_version':
					if (is_multisite() && !$this->plugin->is_network_admin()) return $value;
					$value == ($value == 'Enabled');
					$current = defined('EAC_OBJECT_CACHE_USE_DB') ? EAC_OBJECT_CACHE_USE_DB : true;
					if ($value == $current) return $value; 	// no change
					if ($value) {	// enabled is default
						$this->wpConfig->remove( 'constant', 'EAC_OBJECT_CACHE_USE_DB' );
					} else {
						$this->wpConfig->update( 'constant', 'EAC_OBJECT_CACHE_USE_DB', "FALSE", ['raw'=>true] );
					}
					break;
				case '_apcu_version':
					if (is_multisite() && !$this->plugin->is_network_admin()) return $value;
					$value == ($value == 'Enabled');
					$current = defined('EAC_OBJECT_CACHE_USE_APCU') ? EAC_OBJECT_CACHE_USE_APCU : true;
					if ($value == $current) return $value; 	// no change
					if ($value) {	// enabled is default
						$this->wpConfig->remove( 'constant', 'EAC_OBJECT_CACHE_USE_APCU' );
					} else {
						$this->wpConfig->update( 'constant', 'EAC_OBJECT_CACHE_USE_APCU', "FALSE", ['raw'=>true] );
					}
					break;
				case '_opt_memory':
					if (is_multisite() && !$this->plugin->is_network_admin()) return $value;
					$value == ($value == 'Enabled');
					$current = defined('EAC_OBJECT_CACHE_OPTIMIZE_MEMORY') ? EAC_OBJECT_CACHE_OPTIMIZE_MEMORY : false;
					if ($value == $current) return $value; 	// no change
					if (!$value) {	// disabled is default
						$this->wpConfig->remove( 'constant', 'EAC_OBJECT_CACHE_OPTIMIZE_MEMORY' );
					} else {
						$this->wpConfig->update( 'constant', 'EAC_OBJECT_CACHE_OPTIMIZE_MEMORY', "TRUE", ['raw'=>true] );
					}
					break;
				case '_mmap_size':
					if ($value == $wp_object_cache->mmap_size) return $value; 	// no change
					$value = (is_numeric($value)) ? (int)$value : 0;
					if ($value === 0) {
						$this->wpConfig->remove( 'constant', 'EAC_OBJECT_CACHE_MMAP_SIZE' );
					} else {
						$this->wpConfig->update( 'constant', 'EAC_OBJECT_CACHE_MMAP_SIZE', "{$value}", ['raw'=>true] );
					}
					break;
				case '_timeout':
					if ($value == $wp_object_cache->timeout) return $value; 	// no change
					$value = (is_numeric($value)) ? (int)$value : 3;
					if ($value === 3) {
						$this->wpConfig->remove( 'constant', 'EAC_OBJECT_CACHE_TIMEOUT' );
					} else {
						$this->wpConfig->update( 'constant', 'EAC_OBJECT_CACHE_TIMEOUT', "{$value}", ['raw'=>true] );
					}
					break;
				case '_retries':
					if ($value == $wp_object_cache->max_retries) return $value; 	// no change
					$value = (is_numeric($value)) ? (int)$value : 3;
					if ($value === 3) {
						$this->wpConfig->remove( 'constant', 'EAC_OBJECT_CACHE_MAX_RETRIES' );
					} else {
						$this->wpConfig->update( 'constant', 'EAC_OBJECT_CACHE_MAX_RETRIES', "{$value}", ['raw'=>true] );
					}
					break;
				case 'object_cache_delayed_writes':
					if ($value == (int)$wp_object_cache->delayed_writes) return $value; 	// no change
					$value = ($value == 0) ? 'FALSE' : ( ($value == 1) ? 'TRUE' : (int)$value );
					if ($value === 32) {
						$this->wpConfig->remove( 'constant', 'EAC_OBJECT_CACHE_DELAYED_WRITES' );
					} else {
						$this->wpConfig->update( 'constant', 'EAC_OBJECT_CACHE_DELAYED_WRITES', "{$value}", ['raw'=>true] );
					}
					break;
				case '_default_expire':
					if ($value == $wp_object_cache->default_expire) return $value; 	// no change
					$value = (is_numeric($value)) ? (int)$value : -1;
					if ($value === 0) {
						$this->wpConfig->remove( 'constant', 'EAC_OBJECT_CACHE_DEFAULT_EXPIRE' );
					} else {
						$this->wpConfig->update( 'constant', 'EAC_OBJECT_CACHE_DEFAULT_EXPIRE', "{$value}", ['raw'=>true] );
					}
					break;
				case '_prefetch_misses':
					if ($value == (int)$wp_object_cache->prefetch_misses) return $value; 	// no change
					$value = ($value == 1) ? 'TRUE' : 'FALSE';
					if ($value === true) {
						$this->wpConfig->remove( 'constant', 'EAC_OBJECT_CACHE_PREFETCH_MISSES' );
					} else {
						$this->wpConfig->update( 'constant', 'EAC_OBJECT_CACHE_PREFETCH_MISSES', "{$value}", ['raw'=>true] );
					}
					break;
				case '_probability':
					if ($value == $wp_object_cache->probability) return $value; 	// no change
					$value = (is_numeric($value)) ? (int)$value : 1000;
					if ($value === 1000) {
						$this->wpConfig->remove( 'constant', 'EAC_OBJECT_CACHE_PROBABILITY' );
					} else {
						$this->wpConfig->update( 'constant', 'EAC_OBJECT_CACHE_PROBABILITY', "{$value}", ['raw'=>true] );
					}
					break;
/*
				case '_nonp_groups':
					$current = defined('EAC_OBJECT_CACHE_NON_PERSISTENT_GROUPS') ? EAC_OBJECT_CACHE_NON_PERSISTENT_GROUPS : [];
					$value = array_filter(array_map('trim', explode("\n", str_replace([',',' '],"\n",$value))));
					if ($value == $current) return $value;
					$value = (!empty($value)) ? "[ '".implode("', '",$value)."' ]" : '[]';
					$this->wpConfig->update( 'constant', 'EAC_OBJECT_CACHE_NON_PERSISTENT_GROUPS', "{$value}", ['raw'=>true] );
					break;
				case '_prefetch_groups':
					$current = defined('EAC_OBJECT_CACHE_PREFETCH_GROUPS') ? EAC_OBJECT_CACHE_PREFETCH_GROUPS : [];
					$value = array_filter(array_map('trim', explode("\n", str_replace([',',' '],"\n",$value))));
					if ($value == $current) return $value;
					$value = (!empty($value)) ? "[ '".implode("', '",$value)."' ]" : '[]';
					$this->wpConfig->update( 'constant', 'EAC_OBJECT_CACHE_PREFETCH_GROUPS', "{$value}", ['raw'=>true] );
					break;
*/
			}
			return $value;
		}


		/**
		 * Add help tab on admin page
		 *
		 * @return	void
		 */
 		public function admin_options_help()
		{
			if (!$this->plugin->isSettingsPage(self::TAB_NAME)) return;

			ob_start();
			?>
			The {eac}Doojigger Object Cache is a light-weight and very efficient drop-in persistent object cache that
			uses a fast SQLite database and even faster APCu shared memory to cache WordPress objects.

			See: <a href='https://developer.wordpress.org/reference/classes/wp_object_cache/' target='_blank'>The WordPress Object Cache</a>

			<details><summary>Configuration Options</summary>
			{eac}ObjectCache configuration options may be set by defining constants in the wp-config.php file.
			<ul>
			<li>To disable use of the SQLite Database  (default: true):<br>
				<code>define( 'EAC_OBJECT_CACHE_USE_DB', false );</code>

			<li>To disable use of the APCu memory cache  (default: true if APCu is installed):<br>
				<code>define( 'EAC_OBJECT_CACHE_USE_APCU', false );</code>

			<li>To optimize memory use when using APCu (default: false):<br>
				<code>define( 'EAC_OBJECT_CACHE_OPTIMIZE_MEMORY', true );</code>

			<li>To disable use of the `alloptions` array in WordPress (default: false):<br>
				<code>define( 'EAC_OBJECT_CACHE_DISABLE_ALLOPTIONS', true );</code>

			<li>To set the location of the SQLite database (default: '../wp-content/cache'):<br>
				<code>define( 'EAC_OBJECT_CACHE_DIR', '/full/path/to/folder' );</code>

			<li>To set the name of the SQLite database (default: '.eac_object_cache.sqlite'):<br>
				<code>define( 'EAC_OBJECT_CACHE_FILE', 'filename.sqlite' );</code>

			<li>To set SQLite journal mode (default: 'WAL', Write-Ahead Log):<br>
				<code>define( 'EAC_OBJECT_CACHE_JOURNAL_MODE', journal_mode )</code>
				<br><small>journal_mode is one of 'DELETE', 'TRUNCATE', 'PERSIST', 'MEMORY', 'WAL', or 'OFF'</small>

			<li>To set SQLite mapped memory I/O (default: 0):<br>
				<code>define( 'EAC_OBJECT_CACHE_MMAP_SIZE', int )</code>

			<li>To set SQLite page size (default: 4096):<br>
				<code>define( 'EAC_OBJECT_CACHE_PAGE_SIZE', int )</code>

			<li>To set SQLite cache size (default: -2000 [2,048,000]):<br>
				<code>define( 'EAC_OBJECT_CACHE_CACHE_SIZE', int )</code>

			<li>To set SQLite timeout in seconds (default: 3)<br>
				<code>define( 'EAC_OBJECT_CACHE_TIMEOUT', int );</code>

			<li>To set SQLite retries (default: 3)<br>
				<code>define( 'EAC_OBJECT_CACHE_MAX_RETRIES', int );</code>

			<li>To set delayed writes (default: 32):<br>
				<code>define( 'EAC_OBJECT_CACHE_DELAYED_WRITES', true|false|int );</code>
				<br><small>false = no delayed writes, true = write all records at end,
				<br>int = the number of records in memory before writing to disk.</small>

			<li>To set the default expiration time (in seconds, default: 0)<br>
				<code>define( 'EAC_OBJECT_CACHE_DEFAULT_EXPIRE', -1|0|int );</code>
				<br><small>-1 = don't cache to persistent database, 0 = never expire, int = number of seconds until expired.</small>

			<li>To set the default expiration time (in seconds) by group name<br>
				<code>define( 'EAC_OBJECT_CACHE_GROUP_EXPIRE', array( 'group' => -1|0|int, ... ) );</code>

			<li>To enable/disable pre-fetching of cache misses (default: true)<br>
				<code>define('EAC_OBJECT_CACHE_PREFETCH_MISSES', true | false);</code>

			<li>To set maintenance/sampling probability (default: 1000)<br>
				<code>define( 'EAC_OBJECT_CACHE_PROBABILITY', int );</code>

			<li>To set groups as global (not site-specific in multisite)<br>
				<code>define( 'EAC_OBJECT_CACHE_GLOBAL_GROUPS', [ 'groupA', 'groupB', ... ] );</code>
				<br><small>WordPress automatically loads a list of global groups.</small>

			<li>To set groups as non-persistant (not stored in the persisten cache)<br>
				<code>define( 'EAC_OBJECT_CACHE_NON_PERSISTENT_GROUPS', [ 'groupA', 'groupB', ... ] );</code>
				<br><small>WordPress automatically loads a list of non-persistent groups.</small>

			<li>To set groups that are allowed permanence (no expiration) in the persistent cache<br>
				<code>define( 'EAC_OBJECT_CACHE_PERMANENT_GROUPS', [ 'groupA', 'groupB', ... ] );</code>

			<li>To pre-fetch group(s) into memory at startup<br>
				<code>define( 'EAC_OBJECT_CACHE_PREFETCH_GROUPS', [ 'groupA', 'groupB', ... ] );</code>
			</ul>
			</details>
			<?php
			$content = ob_get_clean();

			$this->addPluginHelpTab(self::TAB_NAME,$content,[self::TAB_NAME,'open']);

			$this->addPluginSidebarLink(
				"<span class='dashicons dashicons-performance'></span>{eac}ObjectCache",
				"https://eacdoojigger.earthasylum.com/eacobjectcache/",
				"{eac}ObjectCache Extension Plugin"
			);
		}


		/**
		 * check installation criteria
		 *
		 * @return bool|array
		 */
		public function checkForInstall($check='all')
		{
			// check SQLite version
			if ($check == 'sqlite')
			{
				$version = (class_exists('\SQLite3')) ? \SQLite3::version()['versionString'] : '';
				if ( version_compare( $version, '3.24.0' ) < 0 )
				{
					return [
						'type'		=>	'version',
						'data'		=>	$version,
						'message'	=> 	'SQLite v3.24.0 or greater is required. '.
											($version ? "Version {$version} is currently installed." : '')
					];
				}
				if ( ! extension_loaded( 'pdo' ) )
				{
					return [
						'type'		=>	'pdo',
						'message'	=>	'The PHP PDO Extension is not loaded.'
					];
				}
				if ( ! extension_loaded( 'pdo_sqlite' ) )
				{
					return [
						'type'		=>	'pdo_sqlite',
						'message'	=>	'The PHP PDO Driver for SQLite is missing.'
					];
				}
			}

			// check APCu extensions
			if ($check == 'apcu')
			{
				if (! (function_exists('\apcu_enabled') && \apcu_enabled()))
				{
					return [
						'type'		=>	'apcu',
						'message'	=>	'The APCu PHP Extension is not loaded. '
					];
				}
			}

			if ($check == 'all' || $check == 'cache')
			{
				$usingDB   = (defined('EAC_OBJECT_CACHE_USE_DB')) ? EAC_OBJECT_CACHE_USE_DB : true;
				$usingAPCu = (defined('EAC_OBJECT_CACHE_USE_APCU')) ? EAC_OBJECT_CACHE_USE_APCU : true;
				if (
					(!$usingDB   || $this->checkForInstall('sqlite') !== true)  &&
					(!$usingAPCu || $this->checkForInstall('apcu') !== true )
				) {
					return [
						'type'		=>	'cache',
						'message'	=>	'Caching extensions (SQLite and/or APCu) are unavailable.'
					];
				}
			}

			// check 3rd-party object cache
			if ($check == 'all' || $check == 'existing')
			{
				if (file_exists(WP_CONTENT_DIR.'/object-cache.php') && !defined('EAC_OBJECT_CACHE_VERSION'))
				{
					$plugin_data = get_plugin_data( WP_CONTENT_DIR.'/object-cache.php', true );
					if ( ! $plugin_data['Title'] ) $plugin_data['Title'] = '3rd Party Object Cache';
					return [
						'type'		=>	'exists',
						'data'		=> 	$plugin_data,
						'message'	=> 	'a 3rd-party object cache drop-in is already installed '.
										'and must be removed before using {eac}ObjectCache.',

					];
				}
			}

			// check network admin
			if ($check == 'all' || $check == 'admin')
			{
				if (is_multisite() && !$this->plugin->is_network_admin())
				{
					return [
						'type'		=>	'admin',
						'message'	=>	'You must be a network administrator.'
					];
				}
			}

			// check source to install
			if ($check == 'all' || $check == 'source')
			{
				if ( !file_exists(dirname(__DIR__).'/src/object-cache.php') ||
					 !file_exists(dirname(__DIR__).'/src/wp-cache.php'))
				{
					return [
						'type'		=>	'source',
						'message'	=>	'The object-cache source file is missing.'
					];
				}
			}

			return true;
		}


		/**
		 * install/uninstall object cache
		 *
		 * @param $action button ('Install' | 'Uninstall') or ('update' | 'delete')
		 * @return string $action
		 */
		public function install_object_cache($action)
		{
			$FS_CHMOD_DIR = defined('FS_CHMOD_DIR') ? FS_CHMOD_DIR : (0755 & ~ umask());

			if ($this->checkForInstall() !== true)
			{
				return false;
			}

			$action = strtolower($action);

			if ($action == 'uninstall' || $action == 'delete')
			{
				$this->do_action('rebuild_object_cache');
			}
			else if ($fs = $this->fs->load_wp_filesystem())
			{
				$cache = (defined( 'EAC_OBJECT_CACHE_DIR' ) && is_string( EAC_OBJECT_CACHE_DIR ))
					? EAC_OBJECT_CACHE_DIR
					: $fs->wp_content_dir().'/cache';

				// since we write not using $fs, we need owner & group access
				if (!$fs->exists($cache)) {
					$fs->mkdir($cache,$FS_CHMOD_DIR|0660);
				} else {
					$fs->chmod($cache,$FS_CHMOD_DIR|0660);
				}
			}

			$this->installer->invoke($action,false,
				[
					'title'			=> 'The {eac}Doojigger Object Cache',
					'sourcePath'	=> dirname(__DIR__).'/src',
					'sourceFile'	=> 'object-cache.php',
					'targetPath'	=> WP_CONTENT_DIR,
					'targetFile'	=> 'object-cache.php',
					'return_url'	=> ($action != 'delete' && $action != 'update')
										? remove_query_arg('fs') : '',	// force reload after manual install
				]
			);
			return $action;
		}


		/**
		 * version updated
		 *
		 * @param	string	$curVersion currently installed version number
		 * @param	string	$newVersion version being installed/updated
		 * @return	bool
		 */
		public function adminVersionUpdate($curVersion,$newVersion)
		{
			if (defined('EAC_OBJECT_CACHE_VERSION'))
			{
				$this->install_object_cache('update');
			}
		}
	}
}
/**
 * return a new instance of this class
 */
if (isset($this)) return new object_cache_admin($this);
?>
