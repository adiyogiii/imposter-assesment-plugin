<?php
if (! defined( 'ABSPATH' )) exit;

/**
 * Taxonomy term meta for assessment categories
 * Stores ranges and thresholds for each category
 */

/**
 * Default thresholds for each category (from prototype HTML)
 */
function ia_get_default_category_data() {
    return array(
        'Fear of Failure' => array(
            'min' => 6,
            'max' => 30,
            'thresholds' => array(
                array( 'max' => 15, 'label' => 'Low', 'class' => 'low' ),
                array( 'max' => 21, 'label' => 'Moderate', 'class' => 'moderate' ),
                array( 'max' => 27, 'label' => 'High', 'class' => 'high' ),
                array( 'max' => 30, 'label' => 'Severe', 'class' => 'severe' )
            )
        ),
        'Attributing Success to External Factors' => array(
            'min' => 4,
            'max' => 20,
            'thresholds' => array(
                array( 'max' => 9, 'label' => 'Low', 'class' => 'low' ),
                array( 'max' => 14, 'label' => 'Moderate', 'class' => 'moderate' ),
                array( 'max' => 18, 'label' => 'High', 'class' => 'high' ),
                array( 'max' => 20, 'label' => 'Severe', 'class' => 'severe' )
            )
        ),
        'Difficulty Internalizing Success' => array(
            'min' => 3,
            'max' => 15,
            'thresholds' => array(
                array( 'max' => 7, 'label' => 'Low', 'class' => 'low' ),
                array( 'max' => 11, 'label' => 'Moderate', 'class' => 'moderate' ),
                array( 'max' => 14, 'label' => 'High', 'class' => 'high' ),
                array( 'max' => 15, 'label' => 'Severe', 'class' => 'severe' )
            )
        ),
        'Fear of Being Exposed as a Fraud' => array(
            'min' => 6,
            'max' => 30,
            'thresholds' => array(
                array( 'max' => 15, 'label' => 'Low', 'class' => 'low' ),
                array( 'max' => 21, 'label' => 'Moderate', 'class' => 'moderate' ),
                array( 'max' => 27, 'label' => 'High', 'class' => 'high' ),
                array( 'max' => 30, 'label' => 'Severe', 'class' => 'severe' )
            )
        ),
        'Perfectionism & Overworking' => array(
            'min' => 6,
            'max' => 30,
            'thresholds' => array(
                array( 'max' => 15, 'label' => 'Low', 'class' => 'low' ),
                array( 'max' => 21, 'label' => 'Moderate', 'class' => 'moderate' ),
                array( 'max' => 27, 'label' => 'High', 'class' => 'high' ),
                array( 'max' => 30, 'label' => 'Severe', 'class' => 'severe' )
            )
        ),
        'Social Comparison & Sensitivity to Evaluation' => array(
            'min' => 3,
            'max' => 15,
            'thresholds' => array(
                array( 'max' => 7, 'label' => 'Low', 'class' => 'low' ),
                array( 'max' => 11, 'label' => 'Moderate', 'class' => 'moderate' ),
                array( 'max' => 14, 'label' => 'High', 'class' => 'high' ),
                array( 'max' => 15, 'label' => 'Severe', 'class' => 'severe' )
            )
        )
    );
}

/**
 * Set default category data for a term
 */
function ia_set_default_category_data( $term_id, $category_name ) {
    $defaults = ia_get_default_category_data();
    if ( isset( $defaults[ $category_name ] ) ) {
        $data = $defaults[ $category_name ];
        update_term_meta( $term_id, 'ia_range_min', $data['min'] );
        update_term_meta( $term_id, 'ia_range_max', $data['max'] );
        update_term_meta( $term_id, 'ia_thresholds', $data['thresholds'] );
    }
}

/**
 * Get category data (range and thresholds)
 */
function ia_get_category_data( $term_id ) {
    $min = get_term_meta( $term_id, 'ia_range_min', true );
    $max = get_term_meta( $term_id, 'ia_range_max', true );
    $thresholds = get_term_meta( $term_id, 'ia_thresholds', true );
    
    // If no data exists, return null (frontend will handle fallback)
    if ( empty( $min ) || empty( $max ) || empty( $thresholds ) ) {
        return null;
    }
    
    return array(
        'min' => intval( $min ),
        'max' => intval( $max ),
        'thresholds' => is_array( $thresholds ) ? $thresholds : array()
    );
}

/**
 * Add custom fields to taxonomy add form
 */
function ia_add_category_fields( $taxonomy ) {
    ?>
    <div class="form-field term-range-min-wrap">
        <label for="ia-range-min"><?php _e( 'Range Minimum', 'impostor-assessment' ); ?></label>
        <input type="number" name="ia-range-min" id="ia-range-min" value="" />
        <p class="description"><?php _e( 'Minimum possible score for this category.', 'impostor-assessment' ); ?></p>
    </div>
    <div class="form-field term-range-max-wrap">
        <label for="ia-range-max"><?php _e( 'Range Maximum', 'impostor-assessment' ); ?></label>
        <input type="number" name="ia-range-max" id="ia-range-max" value="" />
        <p class="description"><?php _e( 'Maximum possible score for this category.', 'impostor-assessment' ); ?></p>
    </div>
    <div class="form-field term-thresholds-wrap">
        <label><?php _e( 'Severity Thresholds', 'impostor-assessment' ); ?></label>
        <div id="ia-thresholds-container">
            <p class="description"><?php _e( 'Add thresholds for Low, Moderate, High, and Severe classifications. Each threshold represents the maximum score for that level.', 'impostor-assessment' ); ?></p>
            <table class="form-table" id="ia-thresholds-table">
                <thead>
                    <tr>
                        <th><?php _e( 'Level', 'impostor-assessment' ); ?></th>
                        <th><?php _e( 'Max Score', 'impostor-assessment' ); ?></th>
                        <th><?php _e( 'Label', 'impostor-assessment' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><input type="text" name="ia-threshold-class[]" value="low" readonly class="readonly" /></td>
                        <td><input type="number" name="ia-threshold-max[]" value="" /></td>
                        <td><input type="text" name="ia-threshold-label[]" value="Low" /></td>
                    </tr>
                    <tr>
                        <td><input type="text" name="ia-threshold-class[]" value="moderate" readonly class="readonly" /></td>
                        <td><input type="number" name="ia-threshold-max[]" value="" /></td>
                        <td><input type="text" name="ia-threshold-label[]" value="Moderate" /></td>
                    </tr>
                    <tr>
                        <td><input type="text" name="ia-threshold-class[]" value="high" readonly class="readonly" /></td>
                        <td><input type="number" name="ia-threshold-max[]" value="" /></td>
                        <td><input type="text" name="ia-threshold-label[]" value="High" /></td>
                    </tr>
                    <tr>
                        <td><input type="text" name="ia-threshold-class[]" value="severe" readonly class="readonly" /></td>
                        <td><input type="number" name="ia-threshold-max[]" value="" /></td>
                        <td><input type="text" name="ia-threshold-label[]" value="Severe" /></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <style>
        .readonly { background: #f0f0f0; cursor: not-allowed; }
        #ia-thresholds-table { width: 100%; margin-top: 10px; }
        #ia-thresholds-table th, #ia-thresholds-table td { padding: 8px; }
        #ia-thresholds-table input[type="text"], #ia-thresholds-table input[type="number"] { width: 100%; }
    </style>
    <?php
}
add_action( 'assessment_category_add_form_fields', 'ia_add_category_fields' );

/**
 * Add custom fields to taxonomy edit form
 */
function ia_edit_category_fields( $term, $taxonomy ) {
    $data = ia_get_category_data( $term->term_id );
    $min = $data ? $data['min'] : '';
    $max = $data ? $data['max'] : '';
    $thresholds = $data ? $data['thresholds'] : array();
    
    // Ensure we have 4 thresholds
    while ( count( $thresholds ) < 4 ) {
        $thresholds[] = array( 'max' => '', 'label' => '', 'class' => '' );
    }
    
    $default_classes = array( 'low', 'moderate', 'high', 'severe' );
    $default_labels = array( 'Low', 'Moderate', 'High', 'Severe' );
    ?>
    <tr class="form-field term-range-min-wrap">
        <th scope="row">
            <label for="ia-range-min"><?php _e( 'Range Minimum', 'impostor-assessment' ); ?></label>
        </th>
        <td>
            <input type="number" name="ia-range-min" id="ia-range-min" value="<?php echo esc_attr( $min ); ?>" />
            <p class="description"><?php _e( 'Minimum possible score for this category.', 'impostor-assessment' ); ?></p>
        </td>
    </tr>
    <tr class="form-field term-range-max-wrap">
        <th scope="row">
            <label for="ia-range-max"><?php _e( 'Range Maximum', 'impostor-assessment' ); ?></label>
        </th>
        <td>
            <input type="number" name="ia-range-max" id="ia-range-max" value="<?php echo esc_attr( $max ); ?>" />
            <p class="description"><?php _e( 'Maximum possible score for this category.', 'impostor-assessment' ); ?></p>
        </td>
    </tr>
    <tr class="form-field term-thresholds-wrap">
        <th scope="row">
            <label><?php _e( 'Severity Thresholds', 'impostor-assessment' ); ?></label>
        </th>
        <td>
            <p class="description"><?php _e( 'Thresholds for Low, Moderate, High, and Severe classifications. Each threshold represents the maximum score for that level.', 'impostor-assessment' ); ?></p>
            <table class="form-table" id="ia-thresholds-table" style="width: 100%; margin-top: 10px;">
                <thead>
                    <tr>
                        <th style="padding: 8px;"><?php _e( 'Level', 'impostor-assessment' ); ?></th>
                        <th style="padding: 8px;"><?php _e( 'Max Score', 'impostor-assessment' ); ?></th>
                        <th style="padding: 8px;"><?php _e( 'Label', 'impostor-assessment' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ( $i = 0; $i < 4; $i++ ) : 
                        $threshold = isset( $thresholds[ $i ] ) ? $thresholds[ $i ] : array();
                        $class = isset( $threshold['class'] ) ? $threshold['class'] : ( isset( $default_classes[ $i ] ) ? $default_classes[ $i ] : '' );
                        $max_val = isset( $threshold['max'] ) ? $threshold['max'] : '';
                        $label = isset( $threshold['label'] ) ? $threshold['label'] : ( isset( $default_labels[ $i ] ) ? $default_labels[ $i ] : '' );
                    ?>
                    <tr>
                        <td style="padding: 8px;">
                            <input type="text" name="ia-threshold-class[]" value="<?php echo esc_attr( $class ); ?>" readonly class="readonly" style="background: #f0f0f0; cursor: not-allowed; width: 100%;" />
                        </td>
                        <td style="padding: 8px;">
                            <input type="number" name="ia-threshold-max[]" value="<?php echo esc_attr( $max_val ); ?>" style="width: 100%;" />
                        </td>
                        <td style="padding: 8px;">
                            <input type="text" name="ia-threshold-label[]" value="<?php echo esc_attr( $label ); ?>" style="width: 100%;" />
                        </td>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </td>
    </tr>
    <?php
}
add_action( 'assessment_category_edit_form_fields', 'ia_edit_category_fields', 10, 2 );

/**
 * Save custom fields
 */
function ia_save_category_fields( $term_id ) {
    // Check if this is a new term being created
    $term = get_term( $term_id );
    $is_new = ( isset( $_POST['action'] ) && $_POST['action'] === 'add-tag' );
    
    // If new term and no data provided, try to set defaults based on name
    if ( $is_new && ( ! isset( $_POST['ia-range-min'] ) || empty( $_POST['ia-range-min'] ) ) ) {
        if ( $term && ! is_wp_error( $term ) ) {
            $existing_data = ia_get_category_data( $term_id );
            if ( ! $existing_data && function_exists( 'ia_set_default_category_data' ) ) {
                ia_set_default_category_data( $term_id, $term->name );
            }
        }
    }
    
    // Save form data if provided
    if ( isset( $_POST['ia-range-min'] ) && isset( $_POST['ia-range-max'] ) ) {
        $min = intval( $_POST['ia-range-min'] );
        $max = intval( $_POST['ia-range-max'] );
        
        update_term_meta( $term_id, 'ia_range_min', $min );
        update_term_meta( $term_id, 'ia_range_max', $max );
        
        // Save thresholds
        if ( isset( $_POST['ia-threshold-class'] ) && isset( $_POST['ia-threshold-max'] ) && isset( $_POST['ia-threshold-label'] ) ) {
            $classes = $_POST['ia-threshold-class'];
            $maxes = $_POST['ia-threshold-max'];
            $labels = $_POST['ia-threshold-label'];
            
            $thresholds = array();
            for ( $i = 0; $i < count( $classes ); $i++ ) {
                if ( ! empty( $maxes[ $i ] ) ) {
                    $thresholds[] = array(
                        'class' => sanitize_text_field( $classes[ $i ] ),
                        'max' => intval( $maxes[ $i ] ),
                        'label' => sanitize_text_field( $labels[ $i ] )
                    );
                }
            }
            
            update_term_meta( $term_id, 'ia_thresholds', $thresholds );
        }
    }
}
add_action( 'created_assessment_category', 'ia_save_category_fields' );
add_action( 'edited_assessment_category', 'ia_save_category_fields' );

