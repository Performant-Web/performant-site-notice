<?php
/**
 * The REST route the settings screen uses.
 *
 * @package Performant\SiteNotice
 */

namespace Performant\SiteNotice;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * GET and POST performant-notice/v1/settings, for administrators only (SPEC §9).
 */
final class Rest {

	const NAMESPACE_ = 'performant-notice/v1';

	/**
	 * Hook the route; it costs nothing on a request that is not REST.
	 */
	public static function register_hooks(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	/**
	 * Register the one route.
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE_,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( self::class, 'get' ),
					'permission_callback' => array( self::class, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'post' ),
					'permission_callback' => array( self::class, 'can_manage' ),
					'args'                => self::args(),
				),
			)
		);
	}

	/**
	 * Administrators only. 401 when signed out, 403 when signed in without the capability.
	 *
	 * @return true|WP_Error
	 */
	public static function can_manage() {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		return new WP_Error(
			'rest_forbidden',
			'Sorry, you are not allowed to change the site notice.',
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * The stored values, for display, and the preview of them.
	 *
	 * @return WP_REST_Response
	 */
	public static function get(): WP_REST_Response {
		$values            = Settings::for_display();
		$values['preview'] = Admin\Preview::html();
		$values['css']     = Styles::css( Settings::get() );
		return new WP_REST_Response( $values );
	}

	/**
	 * Validate and save; answer with what is stored, or WordPress's own error shape.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function post( WP_REST_Request $request ) {
		$input = array();
		foreach ( array_keys( self::args() ) as $key ) {
			if ( $request->has_param( $key ) ) {
				$input[ $key ] = $request->get_param( $key );
			}
		}
		$result = Settings::save( $input );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$caches = $result['clear_caches'] ? CacheClear::run() : null;
		do_action( 'perfnotice_saved', $result );

		$response       = self::get();
		$data           = $response->get_data();
		$data['caches'] = $caches;
		$response->set_data( $data );
		return $response;
	}

	/**
	 * The accepted fields; each is optional, and a missing one keeps its stored value.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function args(): array {
		return array(
			'message'               => array( 'type' => 'string' ),
			'link_url'              => array( 'type' => 'string' ),
			'link_label'            => array( 'type' => 'string' ),
			'start'                 => array( 'type' => 'string' ),
			'end'                   => array( 'type' => 'string' ),
			'hide_on_cart_checkout' => array( 'type' => 'boolean' ),
			'keep_data'             => array( 'type' => 'boolean' ),
			'clear_caches'          => array( 'type' => 'boolean' ),
			'bg'                    => array( 'type' => 'string' ),
			'fg'                    => array( 'type' => 'string' ),
			'font'                  => array( 'type' => 'string' ),
			'hide_pages'            => array(
				'type'  => 'array',
				'items' => array( 'type' => 'integer' ),
			),
		);
	}
}
