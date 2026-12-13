<?php

/**
 * @package ThemePlate
 */

declare(strict_types=1);

namespace Tests;

use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger as BaseLogger;
use PHPUnit\Framework\Attributes\DataProvider;
use ThemePlate\Logger;
use PHPUnit\Framework\TestCase;

final class LoggerTest extends TestCase {
	public function test_default_path_is_at_wp_content_dir_named_logs(): void {
		$logger = new Logger();

		$this->assertSame( WP_CONTENT_DIR . DIRECTORY_SEPARATOR . 'logs', $logger->path );
	}

	/** @return array<string, array<int, int|bool>> */
	public static function for_path_is_correctly_slashed_even_if_wrongly_supplied(): array {
		return array(
			'with 1 slash prefixed on folder name'     => array( -1 ),
			'with 1 slash suffixed on folder name'     => array( 1 ),
			'with 1 slash on both ends of folder name' => array( 0 ),
			'with 1 slash prefixed on folder name and trailing slash in base_path' => array( -1, true ),
			'with 1 slash suffixed on folder name and trailing slash in base_path' => array( 1, true ),
			'with 1 slash on both ends of folder name and trailing slash in base_path' => array( 0, true ),
		);
	}

	#[DataProvider( 'for_path_is_correctly_slashed_even_if_wrongly_supplied' )]
	public function test_path_is_correctly_slashed_even_if_wrongly_supplied( int $slashed_folder_name, bool $trailing_slashed_base_path = false ): void {
		$folder_name = 'mylogs';
		$base_path   = 'path/to/save';
		$expect      = $base_path . '/' . $folder_name;

		if ( 0 <= $slashed_folder_name ) {
			$folder_name .= '/';
		}

		if ( 0 >= $slashed_folder_name ) {
			$folder_name = '/' . $folder_name;
		}

		if ( $trailing_slashed_base_path ) {
			$base_path .= '/';
		}

		$logger = new Logger( $folder_name, $base_path );

		$this->assertSame( $expect, $logger->path );
	}

	/** @return array<string, array<int, ?string>> */
	public static function for_path_empty_strings(): array {
		return array(
			'with empty folder name' => array( '', null, WP_CONTENT_DIR . '/' ),
			'with empty base path'   => array( 'test', '', '/test' ),
			'with empty both params' => array( '', '', '/' ),
		);
	}

	#[DataProvider( 'for_path_empty_strings' )]
	public function test_path_empty_strings( string $folder_name, ?string $base_path, string $expected ): void {
		$logger = null === $base_path ? new Logger( $folder_name ) : new Logger( $folder_name, $base_path );

		$this->assertSame( $expected, $logger->path );
	}

	/** @return array<int, array<int, string>> */
	public static function for_every_channel_instances_are_cached(): array {
		return array(
			array( '' ),
			array( 'api' ),
			array( 'app' ),
		);
	}

	#[DataProvider( 'for_every_channel_instances_are_cached' )]
	public function test_every_channel_instances_are_cached( string $name ): void {
		$logger = new Logger();

		$channel = $logger->channel( $name );

		$this->assertInstanceOf( BaseLogger::class, $channel );
		$this->assertSame( $channel, $logger->channel( $name ) );
	}

	/** @return array<string, array{bool, array<int|string, mixed>, array<int|string, mixed>, bool}> */
	public static function for_context_is_logged_without_only_the_wp_marker(): array {
		return array(
			'list on context-enabled channel'           => array( true, array( 'first', 'second' ), array( 'first', 'second' ), true ),
			'key 0 and string key on context-enabled channel' => array(
				true,
				array(
					0   => 'x',
					'k' => 'v',
				),
				array(
					0   => 'x',
					'k' => 'v',
				),
				true,
			),
			'string keys on context-enabled channel'    => array(
				true,
				array(
					'a' => 1,
					'b' => 2,
				),
				array(
					'a' => 1,
					'b' => 2,
				),
				true,
			),
			'wp key marker on context-disabled channel' => array(
				false,
				array(
					'wp' => true,
					'a'  => 1,
				),
				array( 'a' => 1 ),
				true,
			),
			'wp value marker at key 1 on context-disabled channel' => array( false, array( 'first', 'wp' ), array( 'first' ), true ),
			'wp value marker at key 0 on context-enabled channel' => array( true, array( 'wp', 'first' ), array( 1 => 'first' ), true ),
			'wp value under string key on context-enabled channel' => array(
				true,
				array(
					'platform' => 'wp',
					'a'        => 1,
				),
				array(
					'platform' => 'wp',
					'a'        => 1,
				),
				true,
			),
			'wp value under string key on context-disabled channel' => array(
				false,
				array(
					'platform' => 'wp',
					'a'        => 1,
				),
				array(
					'platform' => 'wp',
					'a'        => 1,
				),
				false,
			),
			'wp key marker wins over wp value on context-disabled channel' => array(
				false,
				array(
					'wp' => true,
					'x'  => 'wp',
				),
				array( 'x' => 'wp' ),
				true,
			),
		);
	}

	/**
	 * @param array<int|string, mixed> $context
	 * @param array<int|string, mixed> $expected
	 */
	#[DataProvider( 'for_context_is_logged_without_only_the_wp_marker' )]
	public function test_context_is_logged_without_only_the_wp_marker( bool $channel_context, array $context, array $expected, bool $has_extra ): void {
		$handler = new TestHandler( Level::Debug, false );
		$channel = ( new Logger() )->channel( 'test', $channel_context );

		$channel->pushHandler( $handler );
		$channel->info( 'message', $context );

		$record = $handler->getRecords()[0];

		$this->assertSame( $expected, $record->context );
		$this->assertSame( $has_extra ? array( 'doing_cron', 'doing_ajax', 'is_admin' ) : array(), array_keys( $record->extra ) );
	}
}
