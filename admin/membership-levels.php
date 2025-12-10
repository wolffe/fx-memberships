<?php
/**
 * FX Memberships - Membership Levels Page
 *
 * Admin page for managing membership levels.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Handle form submissions early (before headers sent)
add_action( 'admin_init', 'fxm_handle_levels_form_submission' );

/**
 * Handle form submissions before page renders
 */
function fxm_handle_levels_form_submission() {
    // Only on our page
    if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'fxm-levels' ) {
        return;
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    if ( $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
        return;
    }

    if ( isset( $_POST['fxm_save_level_nonce'] ) ) {
        fxm_handle_save_level();
    } elseif ( isset( $_POST['fxm_delete_level_nonce'] ) ) {
        fxm_handle_delete_level();
    }
}

/**
 * Render membership levels page
 */
function fxm_render_levels_page() {
    // Check permissions
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'You do not have permission to access this page.', 'fx-memberships' ) );
    }

    $action     = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : 'list';
    $level_slug = isset( $_GET['level'] ) ? sanitize_key( $_GET['level'] ) : '';

    ?>
    <div class="wrap fxm-admin-wrap">
        <h1>
            <?php echo esc_html__( 'Membership Levels', 'fx-memberships' ); ?>
            <?php if ( $action === 'list' ) { ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=fxm-levels&action=add' ) ); ?>" class="page-title-action">
                    <?php echo esc_html__( 'Add New', 'fx-memberships' ); ?>
                </a>
            <?php } ?>
        </h1>
        
        <div class="fxm-admin-content">
            <?php
            switch ( $action ) {
                case 'add':
                case 'edit':
                    fxm_render_level_form( $level_slug );
                    break;
                default:
                    fxm_render_levels_list();
                    break;
            }
            ?>
        </div>
    </div>
    <?php
}

/**
 * Render levels list
 */
function fxm_render_levels_list() {
    $levels = fxm_get_membership_levels();

    // Sort by order
    uasort(
        $levels,
        function ( $a, $b ) {
            return ( $a['order'] ?? 0 ) <=> ( $b['order'] ?? 0 );
        }
    );

    ?>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th><?php echo esc_html__( 'Name', 'fx-memberships' ); ?></th>
                <th><?php echo esc_html__( 'Slug', 'fx-memberships' ); ?></th>
                <th><?php echo esc_html__( 'Stripe Price ID', 'fx-memberships' ); ?></th>
                <th><?php echo esc_html__( 'PayPal Plan ID', 'fx-memberships' ); ?></th>
                <th><?php echo esc_html__( 'Order', 'fx-memberships' ); ?></th>
                <th><?php echo esc_html__( 'Actions', 'fx-memberships' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if ( empty( $levels ) ) { ?>
                <tr>
                    <td colspan="6"><?php echo esc_html__( 'No membership levels found.', 'fx-memberships' ); ?></td>
                </tr>
            <?php } else { ?>
                <?php foreach ( $levels as $slug => $level ) { ?>
                    <tr>
                        <td>
                            <strong><?php echo esc_html( $level['name'] ); ?></strong>
                            <?php if ( ! empty( $level['description'] ) ) { ?>
                                <br><span class="description"><?php echo esc_html( $level['description'] ); ?></span>
                            <?php } ?>
                        </td>
                        <td><code><?php echo esc_html( $slug ); ?></code></td>
                        <td>
                            <?php if ( ! empty( $level['stripe_price_id'] ) ) { ?>
                                <code><?php echo esc_html( $level['stripe_price_id'] ); ?></code>
                            <?php } else { ?>
                                <span class="fxm-not-configured">—</span>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if ( ! empty( $level['paypal_plan_id'] ) ) { ?>
                                <code><?php echo esc_html( $level['paypal_plan_id'] ); ?></code>
                            <?php } else { ?>
                                <span class="fxm-not-configured">—</span>
                            <?php } ?>
                        </td>
                        <td><?php echo esc_html( $level['order'] ?? 0 ); ?></td>
                        <td>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=fxm-levels&action=edit&level=' . $slug ) ); ?>" class="button button-secondary">
                                <?php echo esc_html__( 'Edit', 'fx-memberships' ); ?>
                            </a>
                            <form method="post" style="display: inline;">
                                <?php wp_nonce_field( 'fxm_delete_level', 'fxm_delete_level_nonce' ); ?>
                                <input type="hidden" name="level_slug" value="<?php echo esc_attr( $slug ); ?>">
                                <button type="submit" class="button button-secondary fxm-delete-level" onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to delete this level?', 'fx-memberships' ) ); ?>');">
                                    <?php echo esc_html__( 'Delete', 'fx-memberships' ); ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            <?php } ?>
        </tbody>
    </table>
    
    <div class="fxm-levels-info" style="margin-top: 20px;">
        <h3><?php echo esc_html__( 'Shortcode Usage', 'fx-memberships' ); ?></h3>
        <p><?php echo esc_html__( 'Use these shortcodes to restrict content or show subscribe buttons:', 'fx-memberships' ); ?></p>
        <ul>
            <li><code>[fxm_restricted level="basic"]Content for basic members[/fxm_restricted]</code></li>
            <li><code>[fxm_subscribe_button level="premium"]</code></li>
            <li><code>[fxm_if_member level="premium"]Premium member content[/fxm_if_member]</code></li>
            <li><code>[fxm_if_not_member]Non-member content[/fxm_if_not_member]</code></li>
        </ul>
    </div>
    <?php
}

/**
 * Render level form
 */
function fxm_render_level_form( $slug = '' ) {
    $is_edit = ! empty( $slug );
    $level   = $is_edit ? fxm_get_membership_level( $slug ) : [];

    $defaults = [
        'name'            => '',
        'description'     => '',
        'stripe_price_id' => '',
        'paypal_plan_id'  => '',
        'capabilities'    => [],
        'order'           => 0,
    ];

    $level = wp_parse_args( $level, $defaults );

    ?>
    <form method="post" action="">
        <?php wp_nonce_field( 'fxm_save_level', 'fxm_save_level_nonce' ); ?>
        <input type="hidden" name="original_slug" value="<?php echo esc_attr( $slug ); ?>">
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="level_name"><?php echo esc_html__( 'Name', 'fx-memberships' ); ?> <span class="required">*</span></label>
                </th>
                <td>
                    <input type="text" id="level_name" name="level_name" value="<?php echo esc_attr( $level['name'] ); ?>" class="regular-text" required>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="level_slug"><?php echo esc_html__( 'Slug', 'fx-memberships' ); ?> <span class="required">*</span></label>
                </th>
                <td>
                    <input type="text" id="level_slug" name="level_slug" value="<?php echo esc_attr( $slug ); ?>" class="regular-text" required <?php echo $is_edit ? 'readonly' : ''; ?>>
                    <p class="description"><?php echo esc_html__( 'Unique identifier used in shortcodes. Cannot be changed after creation.', 'fx-memberships' ); ?></p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="level_description"><?php echo esc_html__( 'Description', 'fx-memberships' ); ?></label>
                </th>
                <td>
                    <textarea id="level_description" name="level_description" rows="3" class="large-text"><?php echo esc_textarea( $level['description'] ); ?></textarea>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="stripe_price_id"><?php echo esc_html__( 'Stripe Price ID', 'fx-memberships' ); ?></label>
                </th>
                <td>
                    <input type="text" id="stripe_price_id" name="stripe_price_id" value="<?php echo esc_attr( $level['stripe_price_id'] ); ?>" class="regular-text" placeholder="price_xxxxx">
                    <p class="description"><?php echo esc_html__( 'The Price ID from your Stripe Dashboard. Example: price_1ABC123', 'fx-memberships' ); ?></p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="paypal_plan_id"><?php echo esc_html__( 'PayPal Plan ID', 'fx-memberships' ); ?></label>
                </th>
                <td>
                    <input type="text" id="paypal_plan_id" name="paypal_plan_id" value="<?php echo esc_attr( $level['paypal_plan_id'] ); ?>" class="regular-text" placeholder="P-xxxxx">
                    <p class="description"><?php echo esc_html__( 'The Plan ID from your PayPal Dashboard. Example: P-1AB23456CD789012E', 'fx-memberships' ); ?></p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="level_capabilities"><?php echo esc_html__( 'Capabilities', 'fx-memberships' ); ?></label>
                </th>
                <td>
                    <input type="text" id="level_capabilities" name="level_capabilities" value="<?php echo esc_attr( implode( ', ', $level['capabilities'] ) ); ?>" class="large-text" placeholder="basic_content, premium_content, downloads">
                    <p class="description"><?php echo esc_html__( 'Comma-separated list of capabilities for this level. Used for fine-grained content access.', 'fx-memberships' ); ?></p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="level_order"><?php echo esc_html__( 'Order', 'fx-memberships' ); ?></label>
                </th>
                <td>
                    <input type="number" id="level_order" name="level_order" value="<?php echo esc_attr( $level['order'] ); ?>" class="small-text" min="0">
                    <p class="description"><?php echo esc_html__( 'Higher order levels include access to lower order levels.', 'fx-memberships' ); ?></p>
                </td>
            </tr>
        </table>
        
        <p class="submit">
            <button type="submit" class="button button-primary">
                <?php echo $is_edit ? esc_html__( 'Update Level', 'fx-memberships' ) : esc_html__( 'Add Level', 'fx-memberships' ); ?>
            </button>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=fxm-levels' ) ); ?>" class="button button-secondary">
                <?php echo esc_html__( 'Cancel', 'fx-memberships' ); ?>
            </a>
        </p>
    </form>
    <?php
}

/**
 * Handle save level
 */
function fxm_handle_save_level() {
    // Verify nonce
    if ( ! wp_verify_nonce( sanitize_text_field( $_POST['fxm_save_level_nonce'] ), 'fxm_save_level' ) ) {
        add_action(
            'admin_notices',
            function () {
                fxm_admin_notice( __( 'Security check failed.', 'fx-memberships' ), 'error' );
            }
        );
        return;
    }

    $original_slug = sanitize_key( $_POST['original_slug'] ?? '' );
    $slug          = fxm_sanitize_slug( $_POST['level_slug'] ?? '' );
    $name          = sanitize_text_field( $_POST['level_name'] ?? '' );

    if ( empty( $slug ) || empty( $name ) ) {
        add_action(
            'admin_notices',
            function () {
                fxm_admin_notice( __( 'Name and slug are required.', 'fx-memberships' ), 'error' );
            }
        );
        return;
    }

    // Check if slug already exists (for new levels)
    if ( empty( $original_slug ) ) {
        $existing = fxm_get_membership_level( $slug );

        if ( $existing !== null ) {
            add_action(
                'admin_notices',
                function () {
                    fxm_admin_notice( __( 'A level with this slug already exists.', 'fx-memberships' ), 'error' );
                }
            );
            return;
        }
    }

    // Parse capabilities
    $capabilities_raw = sanitize_text_field( $_POST['level_capabilities'] ?? '' );
    $capabilities     = array_filter( array_map( 'trim', explode( ',', $capabilities_raw ) ) );

    $level_data = [
        'name'            => $name,
        'description'     => sanitize_textarea_field( $_POST['level_description'] ?? '' ),
        'stripe_price_id' => sanitize_text_field( $_POST['stripe_price_id'] ?? '' ),
        'paypal_plan_id'  => sanitize_text_field( $_POST['paypal_plan_id'] ?? '' ),
        'capabilities'    => $capabilities,
        'order'           => absint( $_POST['level_order'] ?? 0 ),
    ];

    // Use original slug if editing
    $save_slug = ! empty( $original_slug ) ? $original_slug : $slug;

    fxm_save_membership_level( $save_slug, $level_data );

    // Redirect to list
    wp_redirect( admin_url( 'admin.php?page=fxm-levels&saved=1' ) );
    exit;
}

/**
 * Handle delete level
 */
function fxm_handle_delete_level() {
    // Verify nonce
    if ( ! wp_verify_nonce( sanitize_text_field( $_POST['fxm_delete_level_nonce'] ), 'fxm_delete_level' ) ) {
        add_action(
            'admin_notices',
            function () {
                fxm_admin_notice( __( 'Security check failed.', 'fx-memberships' ), 'error' );
            }
        );
        return;
    }

    $slug = sanitize_key( $_POST['level_slug'] ?? '' );

    if ( ! empty( $slug ) ) {
        fxm_delete_membership_level( $slug );
    }

    // Redirect to list
    wp_redirect( admin_url( 'admin.php?page=fxm-levels&deleted=1' ) );
    exit;
}

// Show success notices
add_action(
    'admin_notices',
    function () {
        if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'fxm-levels' ) {
            return;
        }

        if ( isset( $_GET['saved'] ) ) {
            fxm_admin_notice( __( 'Level saved successfully.', 'fx-memberships' ), 'success' );
        }

        if ( isset( $_GET['deleted'] ) ) {
            fxm_admin_notice( __( 'Level deleted successfully.', 'fx-memberships' ), 'success' );
        }
    }
);

