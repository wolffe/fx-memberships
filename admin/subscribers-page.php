<?php
/**
 * FX Memberships - Subscribers Page
 *
 * Admin page for viewing and managing subscribers.
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Render subscribers page
 */
function fxm_render_subscribers_page() {
    // Check permissions
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'You do not have permission to access this page.', 'fx-memberships' ) );
    }

    // Handle actions
    if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['fxm_subscriber_action_nonce'] ) ) {
        fxm_handle_subscriber_action();
    }

    // Get filters
    $current_status   = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
    $current_level    = isset( $_GET['level'] ) ? sanitize_key( $_GET['level'] ) : '';
    $current_provider = isset( $_GET['provider'] ) ? sanitize_key( $_GET['provider'] ) : '';
    $paged            = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
    $per_page         = 20;

    // Get subscribers
    $subscribers = fxm_get_subscribers(
        [
            'status'   => $current_status,
            'level'    => $current_level,
            'provider' => $current_provider,
            'number'   => $per_page,
            'offset'   => ( $paged - 1 ) * $per_page,
        ]
    );

    $total_subscribers = fxm_count_subscribers(
        [
            'status'   => $current_status,
            'level'    => $current_level,
            'provider' => $current_provider,
        ]
    );

    $total_pages = ceil( $total_subscribers / $per_page );

    // Get filter options
    $statuses = fxm_get_subscription_statuses();
    $levels   = fxm_get_membership_levels();

    ?>
    <div class="wrap fxm-admin-wrap">
        <h1><?php echo esc_html__( 'Subscribers', 'fx-memberships' ); ?></h1>
        
        <!-- Stats -->
        <div class="fxm-stats-row">
            <div class="fxm-stat-box">
                <span class="fxm-stat-number"><?php echo esc_html( fxm_count_subscribers( [ 'status' => 'active' ] ) ); ?></span>
                <span class="fxm-stat-label"><?php echo esc_html__( 'Active', 'fx-memberships' ); ?></span>
            </div>
            <div class="fxm-stat-box">
                <span class="fxm-stat-number"><?php echo esc_html( fxm_count_subscribers( [ 'status' => 'canceled' ] ) ); ?></span>
                <span class="fxm-stat-label"><?php echo esc_html__( 'Canceled', 'fx-memberships' ); ?></span>
            </div>
            <div class="fxm-stat-box">
                <span class="fxm-stat-number"><?php echo esc_html( fxm_count_subscribers( [ 'status' => 'past_due' ] ) ); ?></span>
                <span class="fxm-stat-label"><?php echo esc_html__( 'Past Due', 'fx-memberships' ); ?></span>
            </div>
            <div class="fxm-stat-box">
                <span class="fxm-stat-number"><?php echo esc_html( fxm_count_subscribers() ); ?></span>
                <span class="fxm-stat-label"><?php echo esc_html__( 'Total', 'fx-memberships' ); ?></span>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="fxm-filters">
            <form method="get" action="">
                <input type="hidden" name="page" value="fxm-subscribers">
                
                <select name="status">
                    <option value=""><?php echo esc_html__( 'All Statuses', 'fx-memberships' ); ?></option>
                    <?php foreach ( $statuses as $status_key => $status_label ) { ?>
                        <option value="<?php echo esc_attr( $status_key ); ?>" <?php selected( $current_status, $status_key ); ?>>
                            <?php echo esc_html( $status_label ); ?>
                        </option>
                    <?php } ?>
                </select>
                
                <select name="level">
                    <option value=""><?php echo esc_html__( 'All Levels', 'fx-memberships' ); ?></option>
                    <?php foreach ( $levels as $level_slug => $level ) { ?>
                        <option value="<?php echo esc_attr( $level_slug ); ?>" <?php selected( $current_level, $level_slug ); ?>>
                            <?php echo esc_html( $level['name'] ); ?>
                        </option>
                    <?php } ?>
                </select>
                
                <select name="provider">
                    <option value=""><?php echo esc_html__( 'All Providers', 'fx-memberships' ); ?></option>
                    <option value="stripe" <?php selected( $current_provider, 'stripe' ); ?>><?php echo esc_html__( 'Stripe', 'fx-memberships' ); ?></option>
                    <option value="paypal" <?php selected( $current_provider, 'paypal' ); ?>><?php echo esc_html__( 'PayPal', 'fx-memberships' ); ?></option>
                </select>
                
                <button type="submit" class="button"><?php echo esc_html__( 'Filter', 'fx-memberships' ); ?></button>
                
                <?php if ( ! empty( $current_status ) || ! empty( $current_level ) || ! empty( $current_provider ) ) { ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=fxm-subscribers' ) ); ?>" class="button">
                        <?php echo esc_html__( 'Clear', 'fx-memberships' ); ?>
                    </a>
                <?php } ?>
            </form>
            
            <!-- Export -->
            <form method="post" action="" style="display: inline; margin-left: 10px;">
                <?php wp_nonce_field( 'fxm_export_subscribers', 'fxm_export_nonce' ); ?>
                <input type="hidden" name="fxm_action" value="export">
                <button type="submit" class="button"><?php echo esc_html__( 'Export CSV', 'fx-memberships' ); ?></button>
            </form>
        </div>
        
        <!-- Subscribers table -->
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php echo esc_html__( 'User', 'fx-memberships' ); ?></th>
                    <th><?php echo esc_html__( 'Email', 'fx-memberships' ); ?></th>
                    <th><?php echo esc_html__( 'Level', 'fx-memberships' ); ?></th>
                    <th><?php echo esc_html__( 'Status', 'fx-memberships' ); ?></th>
                    <th><?php echo esc_html__( 'Provider', 'fx-memberships' ); ?></th>
                    <th><?php echo esc_html__( 'Started', 'fx-memberships' ); ?></th>
                    <th><?php echo esc_html__( 'Renews', 'fx-memberships' ); ?></th>
                    <th><?php echo esc_html__( 'Actions', 'fx-memberships' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $subscribers ) ) { ?>
                    <tr>
                        <td colspan="8"><?php echo esc_html__( 'No subscribers found.', 'fx-memberships' ); ?></td>
                    </tr>
                <?php } else { ?>
                    <?php foreach ( $subscribers as $user ) { ?>
                        <?php $subscription = fxm_get_user_subscription_data( $user->ID ); ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html( $user->display_name ); ?></strong>
                                <br><small><?php echo esc_html( $user->user_login ); ?></small>
                            </td>
                            <td>
                                <a href="mailto:<?php echo esc_attr( $user->user_email ); ?>">
                                    <?php echo esc_html( $user->user_email ); ?>
                                </a>
                            </td>
                            <td>
                                <?php
                                $level = fxm_get_membership_level( $subscription['membership_level'] );
                                echo esc_html( $level['name'] ?? $subscription['membership_level'] ?? '—' );
                                ?>
                            </td>
                            <td>
                                <span class="fxm-status fxm-status-<?php echo esc_attr( $subscription['subscription_status'] ); ?>">
                                    <?php echo esc_html( fxm_get_status_label( $subscription['subscription_status'] ) ); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo esc_html( ucfirst( $subscription['subscription_provider'] ?? '—' ) ); ?>
                            </td>
                            <td>
                                <?php echo esc_html( fxm_format_date( $subscription['subscription_start'], get_option( 'date_format' ) ) ); ?>
                            </td>
                            <td>
                                <?php echo esc_html( fxm_format_date( $subscription['subscription_end'], get_option( 'date_format' ) ) ); ?>
                            </td>
                            <td>
                                <a href="<?php echo esc_url( admin_url( 'user-edit.php?user_id=' . $user->ID ) ); ?>" class="button button-secondary">
                                    <?php echo esc_html__( 'Edit User', 'fx-memberships' ); ?>
                                </a>
                                
                                <?php if ( $subscription['subscription_status'] === 'active' ) { ?>
                                    <form method="post" style="display: inline;">
                                        <?php wp_nonce_field( 'fxm_subscriber_action', 'fxm_subscriber_action_nonce' ); ?>
                                        <input type="hidden" name="user_id" value="<?php echo esc_attr( $user->ID ); ?>">
                                        <input type="hidden" name="fxm_action" value="cancel">
                                        <button type="submit" class="button button-secondary" onclick="return confirm('<?php echo esc_js( __( 'Cancel this subscription locally? (Does not affect payment provider)', 'fx-memberships' ) ); ?>');">
                                            <?php echo esc_html__( 'Cancel', 'fx-memberships' ); ?>
                                        </button>
                                    </form>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
        
        <!-- Pagination -->
        <?php if ( $total_pages > 1 ) { ?>
            <div class="tablenav bottom">
                <div class="tablenav-pages">
                    <span class="displaying-num">
                        <?php
                        /* translators: %s: number of items. */
                        echo esc_html( sprintf( _n( '%s item', '%s items', $total_subscribers, 'fx-memberships' ), number_format_i18n( $total_subscribers ) ) );
                        ?>
                    </span>
                    <span class="pagination-links">
                        <?php
                        $base_url = admin_url( 'admin.php?page=fxm-subscribers' );

                        if ( ! empty( $current_status ) ) {
                            $base_url .= '&status=' . $current_status;
                        }

                        if ( ! empty( $current_level ) ) {
                            $base_url .= '&level=' . $current_level;
                        }

                        if ( ! empty( $current_provider ) ) {
                            $base_url .= '&provider=' . $current_provider;
                        }

                        // First page
                        if ( $paged > 1 ) {
                            echo '<a class="first-page button" href="' . esc_url( $base_url ) . '">«</a>';
                            echo '<a class="prev-page button" href="' . esc_url( $base_url . '&paged=' . ( $paged - 1 ) ) . '">‹</a>';
                        } else {
                            echo '<span class="first-page button disabled">«</span>';
                            echo '<span class="prev-page button disabled">‹</span>';
                        }

                        echo '<span class="paging-input">' . esc_html( $paged ) . ' / ' . esc_html( $total_pages ) . '</span>';

                        // Last page
                        if ( $paged < $total_pages ) {
                            echo '<a class="next-page button" href="' . esc_url( $base_url . '&paged=' . ( $paged + 1 ) ) . '">›</a>';
                            echo '<a class="last-page button" href="' . esc_url( $base_url . '&paged=' . $total_pages ) . '">»</a>';
                        } else {
                            echo '<span class="next-page button disabled">›</span>';
                            echo '<span class="last-page button disabled">»</span>';
                        }
                        ?>
                    </span>
                </div>
            </div>
        <?php } ?>
    </div>
    <?php
}

/**
 * Handle subscriber actions
 */
function fxm_handle_subscriber_action() {
    // Verify nonce
    if ( ! wp_verify_nonce( sanitize_text_field( $_POST['fxm_subscriber_action_nonce'] ), 'fxm_subscriber_action' ) ) {
        return;
    }

    $action  = sanitize_key( $_POST['fxm_action'] ?? '' );
    $user_id = absint( $_POST['user_id'] ?? 0 );

    if ( $action === 'cancel' && $user_id > 0 ) {
        fxm_cancel_user_subscription( $user_id );

        add_action(
            'admin_notices',
            function () {
                fxm_admin_notice( __( 'Subscription canceled locally.', 'fx-memberships' ), 'success' );
            }
        );
    }
}

/**
 * Handle CSV export
 */
add_action(
    'admin_init',
    function () {
        if ( ! isset( $_POST['fxm_export_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $_POST['fxm_export_nonce'] ), 'fxm_export_subscribers' ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $subscribers = fxm_get_subscribers( [ 'number' => -1 ] );

        // Set headers for CSV download
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=subscribers-' . gmdate( 'Y-m-d' ) . '.csv' );

        $output = fopen( 'php://output', 'w' );

        // Add BOM for Excel
        fwrite( $output, "\xEF\xBB\xBF" );

        // Header row
        fputcsv(
            $output,
            [
                'User ID',
                'Username',
                'Email',
                'Display Name',
                'Level',
                'Status',
                'Provider',
                'Subscription ID',
                'Customer ID',
                'Start Date',
                'Renewal Date',
                'Last Updated',
            ]
        );

        // Data rows
        foreach ( $subscribers as $user ) {
            $subscription = fxm_get_user_subscription_data( $user->ID );

            fputcsv(
                $output,
                [
                    $user->ID,
                    $user->user_login,
                    $user->user_email,
                    $user->display_name,
                    $subscription['membership_level'],
                    $subscription['subscription_status'],
                    $subscription['subscription_provider'],
                    $subscription['subscription_id'],
                    $subscription['customer_id'],
                    $subscription['subscription_start'] ? gmdate( 'Y-m-d H:i:s', $subscription['subscription_start'] ) : '',
                    $subscription['subscription_end'] ? gmdate( 'Y-m-d H:i:s', $subscription['subscription_end'] ) : '',
                    $subscription['subscription_updated'] ? gmdate( 'Y-m-d H:i:s', $subscription['subscription_updated'] ) : '',
                ]
            );
        }

        fclose( $output );
        exit;
    }
);

