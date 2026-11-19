<?php
/**
 * BLOCK: team
 *
 * Gutenberg team Block assets.
 *
 * @since   5.0.4
 * @package CBS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue the block's assets for the editor.
 *
 * `wp-blocks`: Includes block type registration and related functions.
 * `wp-element`: Includes the WordPress Element abstraction for describing the structure of your blocks.
 * `wp-i18n`: To internationalize the block's text.
 *
 * @since 1.0.0
 */
function cbs_team_block() {
	wp_register_script( 'cbs-team-block-script', plugins_url( 'block.js', __FILE__ ), array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components', 'wp-i18n' ), filemtime( plugin_dir_path( __FILE__ ) . 'block.js' ), true );
	wp_register_style( 'cbs-team-block-style', plugins_url( 'style.css', __FILE__ ), array(), filemtime( plugin_dir_path( __FILE__ ) . 'style.css' ) );

	register_block_type( 'course-booking-system/team', array(
		'api_version'     => 3,
		'supports'        => array( 'align' => true, 'alignWide' => true ),
		'editor_script'   => 'cbs-team-block-script',
		'style'           => 'cbs-team-block-style',
		'render_callback' => 'cbs_shortcode_team',
		'attributes'      => array(
			'category'    => array(
				'type'    => 'array',
				'default' => array()
			)
		)
	) );
}
add_action( 'init', 'cbs_team_block' );


/* if ( function_exists( 'register_block_type' ) )
	new CBS_Team_Block();

class CBS_Team_Block {
	public function __construct() {
		add_action( 'init', [ $this, 'gutenberg_block_register_block' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'gutenberg_block_editor_scripts' ] );
	}

	public function gutenberg_block_register_block() {
		register_block_type( 'course-booking-system/team', [
			'editor_script'   => 'cbs-team-block-script',
			'editor_style'    => 'cbs-team-block-editor-style',
			// 'style'           => 'cbs-team-block-style',
			'render_callback' => [ $this, 'cbs_shortcode_team' ],
			'attributes'      => [
				'category'    => [
					'type'    => 'array'
				]
			]
		] );
	}

	public function gutenberg_block_editor_scripts() {
		wp_enqueue_script( 'cbs-team-block-script', plugins_url( 'block.js', __FILE__ ), array( 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n', 'wp-editor' ), filemtime( plugin_dir_path( __FILE__ ) . 'block.js' ), true );
		wp_register_style( 'cbs-team-block-editor-style', plugins_url( 'editor.css', __FILE__ ), array( 'wp-edit-blocks' ), filemtime( plugin_dir_path( __FILE__ ) . 'editor.css' ) );
		// wp_register_style( 'cbs-team-block-style', plugins_url( 'style.css', __FILE__ ), array(), filemtime( plugin_dir_path( __FILE__ ) . 'style.css' ) );
	}
} */
