<?php
namespace EarthAsylumConsulting;

defined( 'ABSPATH' ) || exit;

/**
 * {eac}ObjectCache - a light-weight and efficient persistent object cache using APCu & SQLite to cache WordPress objects.
 *
 * @category	WordPress Plugin
 * @package		{eac}ObjectCache\{eac}Doojigger Extensions
 * @author		Kevin Burkholder <KBurkholder@EarthAsylum.com>
 * @copyright	Copyright (c) 2026 EarthAsylum Consulting <www.earthasylum.com>
 * @link		https://eacdoojigger.earthasylum.com/eacobjectcache/
 * @link 		https://wordpress.org/plugins/eacobjectcache
 * @link 		https://github.com/EarthAsylum/eacObjectCache
 *
 * @wordpress-plugin
 * Plugin Name:			{eac}ObjectCache
 * Description:			{eac}ObjectCache - a light-weight and efficient persistent object cache using APCu & SQLite to cache WordPress objects.
 * Version:				2.1.7
 * Requires at least:	5.9
 * Requires PHP:		8.2
 * Plugin URI:			https://eacdoojigger.earthasylum.com/eacobjectcache/
 * Author:				EarthAsylum Consulting
 * Author URI:			http://www.earthasylum.com
 * License:				GPLv3 or later
 * License URI:			https://www.gnu.org/licenses/gpl.html
 */

if (!defined('EACDOOJIGGER_VERSION'))
{
	/*
	 * Detached installer. Installs object-cache.php to /wp-content.
	 */
	include 'detached-install.php';
	return;
}

class eacObjectCache
{
	/**
	 * constructor method
	 *
	 * @return	void
	 */
	public function __construct()
	{
		/**
		 * {pluginname}_load_extensions - get the extensions directory to load
		 *
		 * @param	array	$extensionDirectories - array of [plugin_slug => plugin_directory]
		 * @return	array	updated $extensionDirectories
		 */
		add_filter( 'eacDoojigger_load_extensions', function($extensionDirectories)
			{
				if (is_admin())
				{
					/*
					 * Enable update notice (self hosted or wp hosted)
					 */
					eacDoojigger::loadPluginUpdater(__FILE__,'wp');

					/*
					 * Add links on plugins page
					 */
					add_filter( (is_network_admin() ? 'network_admin_' : '').'plugin_action_links_' . plugin_basename( __FILE__ ),
						function($pluginLinks, $pluginFile, $pluginData) {
							return array_merge(
								[
									'settings'		=> eacDoojigger::getSettingsLink($pluginData,'object-cache'),
									'documentation'	=> eacDoojigger::getDocumentationLink($pluginData),
									'support'		=> eacDoojigger::getSupportLink($pluginData),
								],
								$pluginLinks
							);
						},20,3
					);
				}

				/*
    			 * Add our extension to load
    			 */
				$extensionDirectories[ plugin_basename( __FILE__ ) ] = [plugin_dir_path( __FILE__ )];
				return $extensionDirectories;
			}
		);
	}
}
new \EarthAsylumConsulting\eacObjectCache();
?>
