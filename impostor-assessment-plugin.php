<?php
/**
 * Plugin Name: Impostor Assessment
 * Description: Simple assessment plugin — CPT for questions, categories, frontend shortcode, client-side PDF. 
 * Version: 1.0
 * Author:  WSS 
 */

if (! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IA_DIR', plugin_dir_path( __FILE__ ) );
define( 'IA_URL', plugin_dir_url( __FILE__ ) );

// Include necessary files (these define functions used on activation and AJAX handlers)
require_once IA_DIR . 'includes/post-types.php';
require_once IA_DIR . 'includes/taxonomy-meta.php';
require_once IA_DIR . 'includes/frontend-render.php';
require_once IA_DIR . 'includes/email-handler.php';

// Activation hook: ensure CPT/taxonomy registered then insert defaults
register_activation_hook( __FILE__, 'ia_on_activation' );
function ia_on_activation() {
	// Ensure the CPT and taxonomy are registered before inserting terms/posts
	if ( function_exists( 'ia_register_cpt_tax' ) ) {
		ia_register_cpt_tax();
	}

	// Insert default categories and questions (idempotent)
	if ( function_exists( 'ia_insert_default_data' ) ) {
		ia_insert_default_data();
	}

	// Flush rewrite rules (safe)
	flush_rewrite_rules();
}
