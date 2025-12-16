<?php
if (!defined('ABSPATH')) exit;

/**
 * Handle AJAX submission: save submission and optionally email results
 */

add_action('wp_ajax_ia_submit', 'ia_handle_submit');
add_action('wp_ajax_nopriv_ia_submit', 'ia_handle_submit');

function ia_handle_submit() {
    check_ajax_referer('ia_ajax_nonce', 'nonce');

    // Logged-in user data
    $current_user = wp_get_current_user();
    $is_logged_in = is_user_logged_in();
    $user_ip      = $_SERVER['REMOTE_ADDR'] ?? '';
    $timestamp    = current_time('Y-m-d H:i:s');

    // Posted email
    $posted_email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $email = $posted_email;

    // If logged in AND email is empty → use user's WP email
    if ($is_logged_in && empty($posted_email)) {
        $email = $current_user->user_email;
    }

    // Build submission title with prefix "Submission -"
    if ($is_logged_in) {
        $submission_title = 'Submission - ' . $current_user->user_login . ' #' . $timestamp;
    } else {
        $submission_title = 'Submission - ' . $user_ip . ' #' . $timestamp;
    }


    $results_html = isset($_POST['results_html']) ? wp_kses_post($_POST['results_html']) : '';
    $total_score = isset($_POST['total_score']) ? intval($_POST['total_score']) : 0;
    $per_category_named = array();
    $answers_raw = array();
    if ( isset( $_POST['per_category_named'] ) ) {
        $decoded = json_decode( wp_unslash( $_POST['per_category_named'] ), true );
        if ( is_array( $decoded ) ) {
            $per_category_named = $decoded;
        }
    }

    // Decode raw answers (per-question values)
    if ( isset( $_POST['answers_raw'] ) ) {
        $decoded_answers = json_decode( wp_unslash( $_POST['answers_raw'] ), true );
        if ( is_array( $decoded_answers ) ) {
            $answers_raw = $decoded_answers;
        }
    }

    // Save submission as CPT for admin review
    // Use the registered CPT slug 'ia_submission' (see ia_register_cpt_tax in post-types.php)
    $post_id = wp_insert_post([
        'post_title'  => $submission_title,
        'post_type'   => 'ia_submission',
        'post_status' => 'publish',
    ]);

    if (!is_wp_error($post_id)) {
        update_post_meta($post_id, 'results_html', $results_html);
        update_post_meta($post_id, 'total_score', $total_score);

        // Store per-category scores both as array and as JSON for easy inspection
        if ( ! empty( $per_category_named ) ) {
            update_post_meta($post_id, 'per_category_named', $per_category_named);
            update_post_meta($post_id, 'per_category_named_json', wp_json_encode( $per_category_named ));
        }

        // Store raw answers (per-question) for admin review
        if ( ! empty( $answers_raw ) ) {
            update_post_meta( $post_id, 'answers_raw', $answers_raw );
            update_post_meta( $post_id, 'answers_raw_json', wp_json_encode( $answers_raw ) );
        }

        if ($email) {
            update_post_meta($post_id, 'user_email', $email);
        }
    }

    // Simple banding logic for overall score (same as frontend)
    $overall_band_label = '';
    if ( $total_score > 0 ) {
        if ( $total_score <= 50 ) {
            $overall_band_label = 'Low impostor feelings';
        } elseif ( $total_score <= 75 ) {
            $overall_band_label = 'Moderate impostor feelings';
        } elseif ( $total_score <= 100 ) {
            $overall_band_label = 'High impostor feelings';
        } else {
            $overall_band_label = 'Severe impostor feelings';
        }
    }

    // Build a short textual summary for email
    $summary_lines = array();
    if ( $overall_band_label ) {
        $summary_lines[] = sprintf(
            'Overall profile: %s (total score %d).',
            $overall_band_label,
            $total_score
        );
    }

    if ( ! empty( $per_category_named ) ) {
        // Sort categories by score descending
        arsort( $per_category_named );
        $top = array_slice( $per_category_named, 0, 3, true );
        $summary_lines[] = 'Areas where impostor patterns are strongest for you:';
        foreach ( $top as $name => $score ) {
            $summary_lines[] = sprintf( '- %s (score %d)', $name, $score );
        }
    }

    $summary_text = '';
    if ( ! empty( $summary_lines ) ) {
        $summary_text = implode( "<br>", array_map( 'esc_html', $summary_lines ) );
    }

    // If email provided, send it
    if ($email) {
        $subject = 'Your Impostor Syndrome Assessment Results';
        $headers = ['Content-Type: text/html; charset=UTF-8'];
        $body  = '<p>Thank you for completing the assessment. Here is a brief summary of your results:</p>';
        if ( $summary_text ) {
            $body .= '<p>' . $summary_text . '</p>';
        }
        $body .= '<p>Your detailed results are below:</p>';
        $body .= '<div>' . $results_html . '</div>';
        wp_mail($email, $subject, $body, $headers);
    }

    wp_send_json_success(['saved' => true]);
}

/**
 * ADMIN: Show a preview of the results HTML on Assessment Submissions edit screen
 */
add_action( 'add_meta_boxes', 'ia_add_submission_metabox' );
function ia_add_submission_metabox() {
    add_meta_box(
        'ia_submission_results',
        __( 'Assessment Results Preview', 'impostor-assessment' ),
        'ia_render_submission_metabox',
        'ia_submission',
        'normal',
        'high'
    );
}

function ia_render_submission_metabox( $post ) {
    $results_html = get_post_meta( $post->ID, 'results_html', true );
    $total_score  = get_post_meta( $post->ID, 'total_score', true );
    $email        = get_post_meta( $post->ID, 'user_email', true );
    $per_cat      = get_post_meta( $post->ID, 'per_category_named', true );
    $answers_raw  = get_post_meta( $post->ID, 'answers_raw', true );

    echo '<p><strong>' . esc_html__( 'Total score:', 'impostor-assessment' ) . '</strong> ' . esc_html( $total_score ) . '</p>';
    if ( $email ) {
        echo '<p><strong>' . esc_html__( 'User email:', 'impostor-assessment' ) . '</strong> ' . esc_html( $email ) . '</p>';
    }
    // Show per-category scores as a table instead of raw JSON
    if ( ! empty( $per_cat ) && is_array( $per_cat ) ) {
        echo '<hr />';
        echo '<p><strong>' . esc_html__( 'Per-category scores', 'impostor-assessment' ) . '</strong></p>';
        echo '<table class="widefat striped" style="margin-bottom:16px;">';
        echo '<thead><tr>';
        echo '<th style="width:70%;">' . esc_html__( 'Category', 'impostor-assessment' ) . '</th>';
        echo '<th style="width:30%;">' . esc_html__( 'Score', 'impostor-assessment' ) . '</th>';
        echo '</tr></thead><tbody>';

        foreach ( $per_cat as $cat_name => $score ) {
            echo '<tr>';
            echo '<td>' . esc_html( $cat_name ) . '</td>';
            echo '<td>' . esc_html( $score ) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    // Show per-question answers in a table (Question -> Selected answer)
    if ( ! empty( $answers_raw ) && is_array( $answers_raw ) ) {
        echo '<hr />';
        echo '<p><strong>' . esc_html__( 'Question answers', 'impostor-assessment' ) . '</strong></p>';
        echo '<table class="widefat striped" style="margin-bottom:16px;">';
        echo '<thead><tr>';
        echo '<th style="width:70%;">' . esc_html__( 'Question', 'impostor-assessment' ) . '</th>';
        echo '<th style="width:30%;">' . esc_html__( 'Selected answer', 'impostor-assessment' ) . '</th>';
        echo '</tr></thead><tbody>';

        foreach ( $answers_raw as $row ) {
            $question_text = '';
            $value         = '';

            if ( is_array( $row ) ) {
                if ( isset( $row['question'] ) ) {
                    $question_text = $row['question'];
                }
                if ( isset( $row['value'] ) ) {
                    $value = $row['value'];
                }
            }

            echo '<tr>';
            echo '<td>' . esc_html( $question_text ) . '</td>';
            echo '<td>' . esc_html( $value ) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    echo '<hr />';
    echo '<p><strong>' . esc_html__( 'Results HTML preview:', 'impostor-assessment' ) . '</strong></p>';
    echo '<div style="border:1px solid #e5e7eb;padding:16px;border-radius:8px;background:#ffffff;">';
    // Safe to echo because we sanitized when saving
    echo $results_html;
    echo '</div>';
}

?>