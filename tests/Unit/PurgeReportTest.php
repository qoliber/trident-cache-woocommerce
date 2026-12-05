<?php
/**
 * The Purge screen reports an answer Trident did not acknowledge as a failure.
 *
 * @package Qoliber\TridentWoo
 */

declare( strict_types=1 );

namespace Qoliber\TridentWoo\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Qoliber\Trident\Response\ClearResponse;
use Qoliber\Trident\Response\PurgeResponse;
use Qoliber\TridentWoo\Admin\Screens\Purge;

final class PurgeReportTest extends TestCase {

	public function test_an_acknowledged_purge_is_no_failure(): void {
		self::assertNull(
			Purge::failure(
				PurgeResponse::fromArray(
					array(
						'purged' => 2,
						'mode'   => 'hard',
					),
					200
				)
			)
		);
		self::assertNull(
			Purge::failure(
				ClearResponse::fromArray(
					array(
						'cleared'         => true,
						'entries_removed' => 3,
					),
					200
				)
			)
		);
	}

	public function test_a_refused_purge_is_a_failure(): void {
		$r = PurgeResponse::fromArray(
			array(
				'purged' => 0,
				'mode'   => 'soft',
				'state'  => 'refused',
			),
			200
		);
		self::assertNotNull( Purge::failure( $r ) );
	}

	public function test_an_unconfirmed_clear_is_a_failure(): void {
		self::assertSame( 'HTTP 200 — not an acknowledgement', Purge::failure( ClearResponse::fromArray( array( 'cleared' => false ), 200 ) ) );
	}

	/**
	 * 1.9.1 (final review of 1.9.0, V73): a url ban typed as a path was made
	 * absolute with `home_url( $path )`, which appends it to the home URL,
	 * subdirectory included: on a shop at https://example.com/store, the
	 * path /store/product/x became /store/store/product/x, a page that does
	 * not exist, and the ban reported success. A path is the path a browser
	 * requests; only the scheme and host come from the home URL.
	 */
	public function test_a_path_is_a_page_of_this_shop_as_a_browser_requests_it(): void {
		$this->assertSame( 'https://example.com/store/product/x', Purge::page_url( '/store/product/x', 'https://example.com/store' ) );
		$this->assertSame( 'https://example.com/product/x', Purge::page_url( '/product/x', 'https://example.com/' ) );
		$this->assertSame( 'http://shop.example:8080/a?b=1', Purge::page_url( '/a?b=1', 'http://Shop.Example:8080/store/' ) );
		$this->assertSame( 'https://example.com/x', Purge::page_url( '/x', 'example.com' ) );
	}
}
