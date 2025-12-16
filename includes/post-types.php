<?php
if (! defined( 'ABSPATH' )) exit;

/**
 * Register CPT + taxonomy and insert default data.
 * This file will CLEANUP any existing 'assessment_question' posts
 * and re-insert the canonical 25 questions with correct term assignments.
 */

/**
 * Register CPT and taxonomy
 */
function ia_register_cpt_tax() {
    // Questions CPT (20 chars, OK)
    register_post_type('assessment_question', array(
        'labels' => array(
            'name' => 'Assessment Questions',
            'singular_name' => 'Assessment Question',
        ),
        'public' => false,
        'show_ui' => true,
        'supports' => array('title','editor'),
        'menu_icon' => 'dashicons-editor-help',
    ));

    // Submissions CPT (short name)
    register_post_type('ia_submission', array(
        'labels' => array(
            'name' => 'Assessment Submissions',
            'singular_name' => 'Assessment Submission',
        ),
        'public' => false,
        'show_ui' => true,
        'supports' => array('title','custom-fields'),
    ));

    // Categories taxonomy
    register_taxonomy('assessment_category', 'assessment_question', array(
        'labels' => array(
            'name' => 'Assessment Categories',
            'singular_name' => 'Assessment Category',
        ),
        'public' => false,
        'show_ui' => true,
        'hierarchical' => false,
    ));
}
add_action('init', 'ia_register_cpt_tax', 1); // early priority

add_action( 'init', 'ia_add_page_attributes_support' );
function ia_add_page_attributes_support()
{
	add_post_type_support( 'assessment_question', 'page-attributes' );
}

/**
 * Display advanced TinyMCE editor in taxonomy page
 */
function wpse_7156_enqueue_category() {
    global $pagenow, $current_screen;

    if( $pagenow == 'edit-tags.php' ) {
        require_once(ABSPATH . 'wp-admin/includes/post.php');
        require_once(ABSPATH . 'wp-admin/includes/template.php');

        wp_tiny_mce( false, array( 'editor_selector' => 'description', 'elements' => 'description', 'mode' => 'exact' ));
    } 
}
add_action( 'init', 'wpse_7156_enqueue_category' );
/**
 * Insert default categories + questions (force clean state)
 * Call this from activation handler (ia_on_activation in main plugin file).
 */
function ia_insert_default_data() {

    // --- 1) Create categories and map name => term_id ---
    $cat_names = array(
        'Fear of Failure',
        'Attributing Success to External Factors',
        'Difficulty Internalizing Success',
        'Fear of Being Exposed as a Fraud',
        'Perfectionism & Overworking',
        'Social Comparison & Sensitivity to Evaluation'
    );

    $term_map = array();
    foreach ( $cat_names as $name ) {
        $term = term_exists( $name, 'assessment_category' );
        $term_id = null;
        if ( ! $term ) {
            $inserted = wp_insert_term( $name, 'assessment_category' );
            if ( ! is_wp_error( $inserted ) && isset( $inserted['term_id'] ) ) {
                $term_id = intval( $inserted['term_id'] );
                $term_map[ $name ] = $term_id;
            }
        } else {
            if ( is_array( $term ) && isset( $term['term_id'] ) ) {
                $term_id = intval( $term['term_id'] );
                $term_map[ $name ] = $term_id;
            } else {
                $term_id = intval( $term );
                $term_map[ $name ] = $term_id;
            }
        }
        
        // Set default category data if term was created or if data doesn't exist
        if ( $term_id && function_exists( 'ia_set_default_category_data' ) ) {
            $existing_data = ia_get_category_data( $term_id );
            if ( ! $existing_data ) {
                ia_set_default_category_data( $term_id, $name );
            }
        }
    }

    // --- 2) Remove existing questions to avoid duplicates / old titles ---
    $existing = get_posts( array(
        'post_type' => 'assessment_question',
        'posts_per_page' => -1,
        'fields' => 'ids',
    ) );
    if ( ! empty( $existing ) ) {
        foreach ( $existing as $pid ) {
            // force delete
            wp_delete_post( $pid, true );
        }
    }

    // --- 3) Prepare canonical questions array (25 items) ---
    $questions = array(
        "Before starting a new project or task, I worry I might fail - even if I've done well on similar tasks before.",
        "I sometimes give the impression that I'm more competent than I really am - I feel like I'm `faking it` at times.",
        "I tend to avoid performance evaluations or reviews because I dread being judged or not meeting others’ expectations.",
        "When I’m praised for an accomplishment, I often worry I won’t live up to that praise next time.",
        "I believe I achieved my current success partly because I was in the right place at the right time or knew the right people - not purely due to my own abilities.",
        "I'm afraid that people important to me will find out I'm not as capable as they think - that eventually I'll be exposed as a fraud.",
        "I remember my failures and mistakes much more than I remember my successes.",
        "No matter how well I do, I rarely feel I've done a task as well as I ideally wanted to - I can always see ways it could be better.",
        "At times I feel like my successes might just be due to some fluke or error.",
        "It's difficult for me to truly accept compliments or praise about my work - I often feel people are just being nice or overestimating me.",
        "I often feel that my successes are due to luck.",
        "I feel I should have accomplished much more than I have - I'm often dissatisfied with my current achievements.",
        "I sometimes worry that others will discover how much knowledge or skill I really lack.",
        "Even when I generally do well, I still fear that I might fail when I face a new challenge.",
        "After I succeed at something, I often doubt I can repeat that success or continue to perform at that level.",
        "When I receive a lot of praise or recognition, I tend to discount it - I convince myself that what I did wasn't really that important or special.",
        "I compare my abilities to those of my colleagues and often feel they are more competent or intelligent than I am.",
        "I worry about not succeeding even when others around me are confident I will do well.",
        "If I'm up for a promotion or award, I hesitate to talk about it until it's certain - part of me feels it might not really happen or that I might not truly deserve it.",
        "I feel discouraged if I'm not the very best or at least `special` in competitive situations - being average feels like failure to me.",
        "Deep down, I sometimes feel that I don`t deserve the success I`ve achieved.",
        "I often over-prepare or work extra hard on tasks to cover up any gaps in my abilities - I believe I must not leave any room for failure or flaws.",
        "I feel I must be perfect in my work; even a small mistake could make others realize I`m not as capable as they think.",
        "I hesitate to ask for help or clarification at work because I worry it will make me look incompetent or reveal my ignorance.",
        "I tend to credit my accomplishments to having a great team or external support rather than to my own skills or effort."
    );

    // --- 4) Mapping of question index (1-based) -> category names (some multiple) ---
    $mapping = array(
        1 => array('Fear of Failure'),
        2 => array('Fear of Being Exposed as a Fraud'),
        3 => array('Fear of Being Exposed as a Fraud','Social Comparison & Sensitivity to Evaluation'),
        4 => array('Fear of Failure'),
        5 => array('Attributing Success to External Factors'),
        6 => array('Fear of Being Exposed as a Fraud'),
        7 => array('Perfectionism & Overworking'),
        8 => array('Perfectionism & Overworking'),
        9 => array('Attributing Success to External Factors'),
        10 => array('Difficulty Internalizing Success'),
        11 => array('Attributing Success to External Factors'),
        12 => array('Perfectionism & Overworking'),
        13 => array('Fear of Being Exposed as a Fraud'),
        14 => array('Fear of Failure'),
        15 => array('Fear of Failure'),
        16 => array('Difficulty Internalizing Success'),
        17 => array('Social Comparison & Sensitivity to Evaluation'),
        18 => array('Fear of Failure'),
        19 => array('Fear of Being Exposed as a Fraud'),
        20 => array('Perfectionism & Overworking'),
        21 => array('Fear of Failure','Perfectionism & Overworking'),
        22 => array('Fear of Being Exposed as a Fraud','Social Comparison & Sensitivity to Evaluation'),
        23 => array('Attributing Success to External Factors'),
        24 => array('Difficulty Internalizing Success'),
        25 => array('Perfectionism & Overworking')
    );

    // Insert posts and attach taxonomy terms
    foreach ( $questions as $idx => $q_text ) {
        $post_title = trim( $q_text );

        $postarr = array(
            'post_title'   => $post_title,
            'post_content' => '',
            'post_status'  => 'publish',
            'post_type'    => 'assessment_question'
        );

        $new_id = wp_insert_post( $postarr );

        if ( $new_id && ! is_wp_error( $new_id ) ) {
            // find mapping categories for this question (mapping is 1-based)
            $m_idx = $idx + 1;
            $cats_for_q = array();
            if ( isset( $mapping[ $m_idx ] ) ) $cats_for_q = $mapping[ $m_idx ];

            $term_ids = array();
            foreach ( $cats_for_q as $cname ) {
                if ( isset( $term_map[ $cname ] ) ) {
                    $term_ids[] = intval( $term_map[ $cname ] );
                } else {
                    $t = term_exists( $cname, 'assessment_category' );
                    if ( $t ) $term_ids[] = is_array( $t ) ? intval( $t['term_id'] ) : intval( $t );
                }
            }

            if ( ! empty( $term_ids ) ) {
                wp_set_object_terms( $new_id, $term_ids, 'assessment_category', false );
            }
        }
    }

    // mark created so this isn't run again
    update_option( 'ia_defaults_created', 1 );
}
