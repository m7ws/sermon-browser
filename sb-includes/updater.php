<?php
/**
* Dashboard updates from GitHub
*
* WordPress asks the 'update_plugins_{hostname}' filter about any plugin whose header has a matching Update URI.
* Each GitHub release carries two files, built by .github/workflows/release.yml:
*   update.json         - the version number and requirements
*   sermon-browser.zip  - the plugin
* These are plain downloads, so they aren't subject to GitHub's API rate limits.
*
* @package updater
*/
if (!defined('ABSPATH'))
	exit;

define('SB_UPDATE_REPO', 'https://github.com/m7ws/sermon-browser');

add_filter('update_plugins_github.com', 'sb_check_for_update', 10, 3);
add_filter('plugins_api', 'sb_plugin_information', 20, 3);

/**
* Gets details of the latest release, or false if they're not available
*
* @return array|false
*/
function sb_get_latest_release() {
	$release = get_site_transient('sermon_browser_release');
	if ($release === false || (is_admin() && isset($_GET['force-check']) && current_user_can('update_plugins'))) {
		$release = array();
		$response = wp_remote_get(SB_UPDATE_REPO.'/releases/latest/download/update.json', array('timeout' => 10));
		if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) == 200) {
			$data = json_decode(wp_remote_retrieve_body($response), true);
			if (is_array($data) && isset($data['version']) && is_string($data['version']) && preg_match('/^\d+(\.\d+){1,3}$/', $data['version'])) {
				$release['version'] = $data['version'];
				foreach (array('requires', 'requires_php', 'tested') as $key)
					$release[$key] = isset($data[$key]) && is_string($data[$key]) ? sanitize_text_field($data[$key]) : '';
			}
		}
		// Remember failures too, but not for as long
		set_site_transient('sermon_browser_release', $release, $release ? HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS);
	}
	return $release ? $release : false;
}

/**
* Download address of a release
*/
function sb_release_package($version) {
	return SB_UPDATE_REPO.'/releases/download/v'.$version.'/sermon-browser.zip';
}

/**
* Tells WordPress about the latest release. WordPress compares the version numbers itself.
*/
function sb_check_for_update($update, $plugin_data, $plugin_file) {
	if ($plugin_file !== plugin_basename(dirname(__DIR__).'/sermon.php'))
		return $update;
	$release = sb_get_latest_release();
	if (!$release)
		return $update;
	return array(
		'id' => SB_UPDATE_REPO,
		'slug' => 'sermon-browser',
		'version' => $release['version'],
		'url' => SB_UPDATE_REPO.'/releases',
		'package' => sb_release_package($release['version']),
		'tested' => $release['tested'],
		'requires' => $release['requires'],
		'requires_php' => $release['requires_php'],
	);
}

/**
* Supplies the 'View details' window, which would otherwise look for the plugin on WordPress.org
*/
function sb_plugin_information($result, $action, $args) {
	if ($action !== 'plugin_information' || !isset($args->slug) || $args->slug !== 'sermon-browser')
		return $result;
	$release = sb_get_latest_release();
	if (!$release)
		return $result;
	return (object) array(
		'name' => 'Sermon Browser',
		'slug' => 'sermon-browser',
		'version' => $release['version'],
		'author' => 'Mark Barnes (maintained by M7)',
		'homepage' => SB_UPDATE_REPO,
		'requires' => $release['requires'],
		'requires_php' => $release['requires_php'],
		'tested' => $release['tested'],
		'download_link' => sb_release_package($release['version']),
		'sections' => array(
			'description' => '<p>A maintained copy of Sermon Browser that works with PHP 7.4 to 8.5.</p>',
			'changelog' => '<p><a href="'.esc_url(SB_UPDATE_REPO.'/releases').'" target="_blank">'.esc_html__('Release notes on GitHub', 'sermon-browser').'</a></p>',
		),
	);
}
