<?php
/**
 * Rewrite the literal core text domain to this plugin's slug after Strauss.
 *
 * Usage: php bin/rewrite-core-domain.php vendor-prefixed
 *
 * @package Cokama\Smtp
 */

$cokama_root   = dirname( __DIR__ );
$cokama_target = isset( $argv[1] ) ? (string) $argv[1] : 'vendor-prefixed';
$cokama_dir    = $cokama_root . '/' . $cokama_target;
$cokama_slug   = 'cokama-smtp';

if ( ! is_dir( $cokama_dir ) ) {
	fwrite( STDERR, "Target directory missing: {$cokama_dir}\n" );
	exit( 1 );
}

$cokama_changed = 0;
$cokama_files   = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $cokama_dir, FilesystemIterator::SKIP_DOTS )
);

foreach ( $cokama_files as $cokama_file ) {
	if ( ! $cokama_file->isFile() ) {
		continue;
	}
	$cokama_ext = strtolower( $cokama_file->getExtension() );
	if ( 'php' !== $cokama_ext && 'js' !== $cokama_ext ) {
		continue;
	}
	$cokama_path = $cokama_file->getPathname();
	$cokama_raw  = file_get_contents( $cokama_path );
	if ( false === $cokama_raw ) {
		continue;
	}
	$cokama_new = str_replace(
		array( "'cokama-tools-core'", '"cokama-tools-core"' ),
		array( "'" . $cokama_slug . "'", '"' . $cokama_slug . '"' ),
		$cokama_raw
	);
	if ( $cokama_new !== $cokama_raw ) {
		file_put_contents( $cokama_path, $cokama_new );
		$cokama_changed++;
	}
}

echo "Rewrote core text domain in {$cokama_changed} bundled file(s)\n";
