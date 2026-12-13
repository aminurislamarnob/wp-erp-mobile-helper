<?php
namespace WeLabs\WpErpAppHelper;

use WP_REST_Server;
use WP_REST_Response;

/**
 * Read-only list of WP ERP Pro modules for the mobile app.
 *
 * ERP Pro's own `erp_pro/v1/admin/modules` route requires `manage_options`,
 * so employees got a 403 and the app treated every module as inactive
 * (hiding Attendance, the clock card and Reimbursement). This route exposes
 * only which modules exist and are active, to any logged-in user.
 */
class ModulesController {

    protected $namespace = 'erp-app/v1';
    protected $rest_base = 'modules';

    public function register_routes() {
        register_rest_route(
            $this->namespace, '/' . $this->rest_base, [
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_items' ],
					'permission_callback' => [ $this, 'check_permission' ],
				],
			]
        );
    }

    public function check_permission() {
        return is_user_logged_in();
    }

    public function get_items() {
        if ( ! function_exists( 'wp_erp_pro' ) || ! isset( wp_erp_pro()->module ) ) {
            return new WP_REST_Response( [], 200 );
        }

        $modules = wp_erp_pro()->module->get_all_modules();
        $active  = (array) wp_erp_pro()->module->get_active_modules();
        $data    = [];

        foreach ( $modules as $module ) {
            $data[] = [
                'id'          => $module['id'],
                'name'        => $module['name'],
                'description' => $module['description'],
                'active'      => in_array( $module['id'], $active, true ),
                'available'   => file_exists( $module['module_file'] ),
            ];
        }

        return new WP_REST_Response( $data, 200 );
    }
}
