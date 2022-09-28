<?php
namespace EarthAsylumConsulting\Extensions;

if (! class_exists(__NAMESPACE__.'\readme_extension', false) )
{
	/**
	 * Extension: readme - parse readme.txt to shortcodes - {eac}Doojigger for WordPress
	 *
	 * @category	WordPress Plugin
	 * @package 	{eac}Readme\{eac}Doojigger Extensions
	 * @author		Kevin Burkholder <KBurkholder@EarthAsylum.com>
	 * @copyright	Copyright (c) 2022 EarthAsylum Consulting <www.EarthAsylum.com>
	 * @version		1.x
	 * @link		https://eacDoojigger.earthasylum.com/
	 * @see 		https://eacDoojigger.earthasylum.com/phpdoc/
	 * @uses		Parsedown 1.7.4, Copyright (c) 2013-2018 Emanuil Rusev, erusev.com
	 * @see 		http://parsedown.org/
	 * @uses 		Prism 1.27, Copyright (c) 2012 Lea Verou
	 * @see			https://prismjs.com/

	 */

	class readme_extension extends \EarthAsylumConsulting\abstract_extension
	{
		/**
		 * @trait methods for plugin upgrade notice
		 */
		use \EarthAsylumConsulting\Traits\plugin_update_notice;

		/**
		 * @var string extension version
		 */
		const VERSION	= '22.0913.1';


		/**
		 * constructor method
		 *
		 * @param 	object	$plugin main plugin object
		 * @return 	void
		 */
		public function __construct($plugin)
		{
			// set update_plugin_file to enable upgrade notice on the WordPress plugins screen
			$this->update_plugin_file = dirname(__DIR__).'/eacReadme.php';

			parent::__construct($plugin, self::DEFAULT_DISABLED | self::ALLOW_ADMIN);

			$this->registerExtension( $this->className );
			// additional options are registered with addShortcodes() (see additionalOptions()) so we can use those Shortcodes in the options
		}


		/**
		 * initialize method - called from main plugin
		 *
		 * @return 	void
		 */
		public function initialize()
		{
			if ( ! parent::initialize() ) return; // disabled
		}


		/**
		 * Add filters and actions - called from main plugin
		 *
		 * @return	void
		 */
		public function addActionsAndFilters()
		{
			parent::addActionsAndFilters();

			if ($this->is_option('readme_code_language'))
			{
				\add_action( \is_admin() ? 'admin_enqueue_scripts' : 'wp_enqueue_scripts', function()
				{
					$url_prefix = '/'.str_replace(ABSPATH,'',dirname(__FILE__));
					$cssFile 	= strtolower(str_replace(' ','_',$this->get_option('readme_code_style','default')));
			        // Register prism.css file
			        wp_register_style('prismCSS', $url_prefix . "/prism/prism_{$cssFile}.css");
			        // Register prism.js file
			        wp_register_script('prismJS', $url_prefix . "/prism/prism.js");
			        // Enqueue the registered style and script files
			        wp_enqueue_style('prismCSS');
			        wp_enqueue_script('prismJS');
				}, 99 );
			}

			// remove indent of code blocks
			\add_action( \is_admin() ? 'admin_print_styles' : 'wp_print_styles', function()
			{
				echo "\n<style type='text/css'>pre code {padding-left: 0;}</style>\n";
			}, 99 );
		}


		/**
		 * Add shortcodes - called from main plugin
		 *
		 * @return	void
		 */
		public function addShortcodes(): void
		{
			parent::addShortcodes();

			\add_shortcode( 'eacReadme', function( $atts = null, $sections = null, $tag = '' )
				{
					require_once 'class.readme_parser.php';

					$a = shortcode_atts( [
						'file' 			=> '',		// relative to WP document root
						'content' 		=> '',		// relative to WP_CONTENT_DIR
						'plugin' 		=> '',		// relative to WP_PLUGIN_DIR
						'theme' 		=> '',		// relative to get_theme_root
						'parse' 		=> null,	// boolean option
						'translate' 	=> null,	// translate section names
						'lang' 			=> $this->get_option('readme_code_language'),
					], $atts, $tag );

					if ($a['file'])
					{
						\eacParseReadme::loadFile(ABSPATH .'/'. ltrim($a['file'],'/'));
					}
					else if ($a['content'])
					{
						\eacParseReadme::loadFile(WP_CONTENT_DIR .'/'. ltrim($a['content'],'/'));
					}
					else if ($a['plugin'])
					{
						\eacParseReadme::loadFile(WP_PLUGIN_DIR .'/'. ltrim($a['plugin'],'/'));
					}
					else if ($a['theme'])
					{
						\eacParseReadme::loadFile(get_theme_root() .'/'. ltrim($a['theme'],'/'));
					}

					if (!is_null($a['parse']))
					{
						$a['parse'] = [\filter_var($a['parse'],FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE)];
					}

					if (!is_null($a['translate']))
					{
						\eacParseReadme::loadTranslations($a['translate']);
					}

					if ($a['lang'] && $a['lang'] != 'none') {
						\eacParseReadme::setCodeLanguage($a['lang']);
					}

					if ($sections)
					{
						$sections 	= array_map('trim', explode(',', $sections));
						$result 	= '';
						foreach ($sections as $section)
						{
							$section = str_replace(' ','',ucwords($section));
							if (method_exists('\eacParseReadme', "get{$section}")) {
								$section = "get{$section}";
							}
							if (is_bool($a['parse'])) {
								$result .=  \eacParseReadme::{$section}($a['parse']) ?: "<em>{$section} not found</em>";
							} else {
								$result .=  \eacParseReadme::{$section}() ?: "<em>{$section} not found</em>";
							}
						}
						return $this->apply_filters('eacReadme',$result);
					}
				}
			);

			// doing this here so we can use our shortcodes
			if ($this->plugin->isSettingsPage())
			{
				$this->additionalOptions();
			}
		}


		/**
		 * Add additional options
		 *
		 * @return	void
		 */
		private function additionalOptions(): void
		{
			$cssFiles = [];
			foreach(@glob(__DIR__."/prism/prism_*.css") as $css)
			{
				$cssFiles[] = ucwords( str_replace(['prism_','_'],['',' '],basename($css,'.css')) );
			}

			$this->registerExtensionOptions( $this->className,
				[
					'_readme1'				=> array(
								'type'		=> 	'display',
								'label'		=> 	'<span class="dashicons dashicons-info-outline"></span>',
								'default'	=> 	do_shortcode("[eacReadme plugin='eacreadme/readme.txt']Short Description[/eacReadme]"),
							),
					'readme_code_language'	=> array(
								'type'		=> 	'radio',
								'label'		=> 	'<span class="dashicons dashicons-editor-code"></span>',
								'options'	=>	[ 'disabled', 'PHP', 'JS', 'CSS', 'HTML', ['C-Like'=>'clike'], 'none'],
								'default'	=> 	'disabled',
								'title'		=> 	'Enable Prism code highlighting (for &lt;code&gt; blocks) by selecting the default coding language.',
								'info'		=>	"Language can be overriden with the 'lang=x' tag in the shortcode."
							),
					'readme_code_style'		=> array(
								'type'		=> 	'select',
								'label'		=> 	'<span class="dashicons dashicons-editor-code"></span>',
								'options'	=>	$cssFiles,
								'default'	=> 	'Default',
								'title'		=> 	'Select the style to use with Prism code highlighting.',
							),
					'_readme2'				=> array(
								'type'		=> 	'display',
								'label'		=> 	'<span class="dashicons dashicons-info-outline"></span>',
								'default'	=> 	"<details><summary>Shortcode Usage</summary>".do_shortcode("[eacReadme]Description/Shortcode Usage[/eacReadme]")."</details>".
												"<details><summary>Shortcode Examples</summary>".do_shortcode("[eacReadme]Description/Shortcode Examples[/eacReadme]")."</details>".
												"<details><summary>Other Options</summary>".do_shortcode("[eacReadme]Description/Other Options[/eacReadme]")."</details>",
							),
				]
			);

			// when our submit buttons post
			$this->add_filter( 'options_form_post_readme_code_language',	array($this, 'reload_for_style'), 10, 4 );
			$this->add_filter( 'options_form_post_readme_code_style',		array($this, 'reload_for_style'), 10, 4 );
		}


		/**
		 * filter for options_form_post_ reload page to force style setting effect
		 *
		 * @param string 	$value - the value POSTed
		 * @param string	$fieldName - the name of the field/option
		 * @param array		$metaData - the option metadata
		 * @param string	$priorValue - the prior option value
		 * @return string	$function
		 */
		public function reload_for_style($value, $fieldName=null, $metaData=null, $priorValue=null)
		{
			if ($value != $priorValue)
			{
				echo "<script>window.location.reload()</script>";
				$this->update_option($fieldName, $value);
				die();
			}
			return $value;
		}
	}
}
/**
 * return a new instance of this class
 */
if (isset($this)) return new readme_extension($this);
?>
