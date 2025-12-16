<?php
if (! defined( 'ABSPATH' ) ) exit;

/**
 * Enqueue front-end assets
 */
function ia_enqueue_frontend_assets() {
    wp_enqueue_style( 'ia-style', IA_URL . 'assets/ia-styles.css', array(), '1.0' );
    
    // Enqueue external libraries
    wp_enqueue_script( 'jspdf', IA_URL . 'assets/jspdf.umd.min.js', array(), '2.5.1', true );
    wp_enqueue_script( 'html2canvas', IA_URL . 'assets/html2canvas.min.js', array(), '1.4.1', true );
    
    // Enqueue main plugin script (depends on jsPDF and html2canvas)
    wp_enqueue_script( 'ia-frontend', IA_URL . 'assets/ia-frontend.js', array( 'jspdf', 'html2canvas','jquery' ), '1.0', true );

    // Localize AJAX data for frontend JS
    wp_localize_script(
        'ia-frontend',
        'iaAjax',
        array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'ia_ajax_nonce' ),
        )
    );
}
add_action( 'wp_enqueue_scripts', 'ia_enqueue_frontend_assets' );


/**
 * Shortcode renderer
 */
function ia_render_assessment_form( $atts = array() ) {

    // Build term map id => name and category data
    $terms = get_terms( array( 'taxonomy' => 'assessment_category', 'hide_empty' => false ) );
    $term_map = array();
    $category_data = array(); // name => { min, max, thresholds }
    
    if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
        foreach ( $terms as $t ) {
            $term_map[ $t->term_id ] = $t->name;
            
            // Get category data (ranges and thresholds)
            if ( function_exists( 'ia_get_category_data' ) ) {
                $data = ia_get_category_data( $t->term_id );
                if ( $data ) {
                    $category_data[ $t->name ] = $data;
                }
            }
        }
    }

    // Get questions (freshly inserted by activation)
    $questions = get_posts( array(
        'post_type' => 'assessment_question',
        'posts_per_page' => -1,
        'orderby' => 'menu_order',
        'order' => 'ASC'
    ) );

    if ( empty( $questions ) ) {
        return '<p>No assessment questions found. Activate plugin to seed defaults.</p>';
    }

    ob_start();
    ?>
    <div class="ia-wrapper">
        <h2>Impostor Syndrome Assessment</h2>
        <p class="ia-subtitle">Rate how true each statement is for you. This questionnaire will estimate your overall impostor syndrome level and highlight specific patterns like fear of failure, perfectionism, and difficulty internalizing success.</p>

        <div class="ia-info-box">
        <strong>How to answer:</strong> For each statement, choose a number from <strong>1</strong> (Not at all true of me) to <strong>5</strong> (Very true of me). Try to answer based on how you have <em>typically</em> felt in professional or performance settings over the past 6-12 months.
        </div>

        <form id="ia-form" onsubmit="return false;">
            <?php foreach ( $questions as $index => $q ) :
                $assigned = wp_get_post_terms( $q->ID, 'assessment_category', array( 'fields' => 'ids' ) );
                $cats_attr = ! empty( $assigned ) ? implode( ',', $assigned ) : '';
            ?>
                <div class="ia-question" data-qid="<?php echo esc_attr( $q->ID ); ?>" data-cats="<?php echo esc_attr( $cats_attr ); ?>">
                    <h4><?php echo esc_html( ( $index + 1 ) . '. ' . wp_strip_all_tags( $q->post_title ) ); ?></h4>

                    <div class="ia-desc">
                        1 = Not at all true of me, 3 = Somewhat true, 5 = Very true of me
                    </div>

                    <div class="ia-options">

                        <?php for ( $i = 1; $i <= 5; $i++ ) : ?>
                            <label><input type="radio" name="q_<?php echo esc_attr( $q->ID ); ?>" value="<?php echo esc_attr( $i ); ?>"> <?php echo esc_html( $i ); ?></label>
                        <?php endfor; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div style="margin-top:1rem;">
                <label for="ia-email" style="font-size:0.9rem;color:#444;display:block;margin-bottom:4px;">
                    Email (optional)
                </label>
                <input
                    type="email"
                    id="ia-email"
                    name="ia-email"
                    style="max-width:320px;width:100%;padding:8px 10px;border-radius:6px;border:1px solid #d1d5db;font-size:0.95rem;"
                    placeholder="you@example.com"
                />
                <p style="font-size:0.8rem;color:#6b7280;margin-top:4px;">
                    If you add your email, a copy of your results can be sent to you.
                </p>
            </div>

            <div style="margin-top:1rem;">
                <button type="button" id="ia-calc" class="ia-btn">Calculate Results</button>
                <button type="button" id="ia-pdf" class="ia-btn">Download PDF</button>
            </div>
        </form>

        <div id="ia-results" class="ia-results" style="display:none;"></div>
    </div>

    <script type="text/javascript">
        // expose term map for frontend JS (id => name)
        window.ia_term_map = <?php echo wp_json_encode( $term_map ); ?>;
        // expose category data (ranges and thresholds) for frontend JS
        window.ia_category_data = <?php echo wp_json_encode( $category_data ); ?>;
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode( 'impostor_assessment', 'ia_render_assessment_form' );
