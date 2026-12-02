<?php
/**
 * Builds the installable plugin zip: dist/banner-for-espa-<version>.zip
 *
 * Files listed in .distignore are left out. Works with the zip extension
 * (ZipArchive) or, when it is missing, with the built-in Phar extension.
 *
 * Usage: php bin/build-zip.php
 *
 * @package ESPA_Banner
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$root = dirname( __DIR__ );
$slug = 'banner-for-espa';

$main = file_get_contents( $root . '/' . $slug . '.php' );
if ( ! preg_match( '/^\s*\*\s*Version:\s*(\S+)/m', $main, $match ) ) {
	fwrite( STDERR, "Could not read the plugin version.\n" );
	exit( 1 );
}
$version = $match[1];

// Check that the version is the same everywhere.
$readme = file_get_contents( $root . '/readme.txt' );
preg_match( '/^Stable tag:\s*(\S+)/mi', $readme, $stable );
preg_match( "/define\(\s*'ESPA_BANNER_VERSION',\s*'([^']+)'/", $main, $constant );
$problems = array();
if ( empty( $stable[1] ) || $stable[1] !== $version ) {
	$problems[] = 'readme.txt "Stable tag" does not match the plugin version ' . $version;
}
if ( empty( $constant[1] ) || $constant[1] !== $version ) {
	$problems[] = 'ESPA_BANNER_VERSION does not match the plugin version ' . $version;
}
if ( $problems ) {
	fwrite( STDERR, implode( "\n", $problems ) . "\n" );
	exit( 1 );
}

// Patterns to exclude.
$ignore = array();
if ( is_file( $root . '/.distignore' ) ) {
	foreach ( file( $root . '/.distignore', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) as $line ) {
		$line = trim( $line );
		if ( '' !== $line && '#' !== $line[0] ) {
			$ignore[] = trim( $line, '/' );
		}
	}
}

/**
 * Whether a relative path matches one of the ignore patterns.
 *
 * @param string $path    Relative path with forward slashes.
 * @param array  $ignore  Patterns.
 * @return bool
 */
function espa_banner_build_is_ignored( $path, array $ignore ) {
	$parts = explode( '/', $path );
	foreach ( $ignore as $pattern ) {
		// Match the full path, or any leading directory.
		$prefix = '';
		foreach ( $parts as $part ) {
			$prefix = '' === $prefix ? $part : $prefix . '/' . $part;
			if ( fnmatch( $pattern, $prefix ) ) {
				return true;
			}
		}
		// Patterns without a slash also match a file or folder name anywhere.
		if ( false === strpos( $pattern, '/' ) ) {
			foreach ( $parts as $part ) {
				if ( fnmatch( $pattern, $part ) ) {
					return true;
				}
			}
		}
	}
	return false;
}

$files    = array();
$iterator = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ),
	RecursiveIteratorIterator::SELF_FIRST
);
foreach ( $iterator as $file ) {
	if ( ! $file->isFile() ) {
		continue;
	}
	$relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) + 1 ) );
	if ( ! espa_banner_build_is_ignored( $relative, $ignore ) ) {
		$files[ $relative ] = $file->getPathname();
	}
}
ksort( $files );

$dist = $root . '/dist';
if ( ! is_dir( $dist ) ) {
	mkdir( $dist, 0755, true );
}
$zip_path = $dist . '/' . $slug . '-' . $version . '.zip';
if ( is_file( $zip_path ) ) {
	unlink( $zip_path );
}

if ( class_exists( 'ZipArchive' ) ) {
	$zip = new ZipArchive();
	if ( true !== $zip->open( $zip_path, ZipArchive::CREATE ) ) {
		fwrite( STDERR, "Could not create $zip_path\n" );
		exit( 1 );
	}
	foreach ( $files as $relative => $absolute ) {
		$zip->addFile( $absolute, $slug . '/' . $relative );
	}
	$zip->close();
} else {
	$zip = new PharData( $zip_path, 0, null, Phar::ZIP );
	foreach ( $files as $relative => $absolute ) {
		$zip->addFile( $absolute, $slug . '/' . $relative );
	}
	unset( $zip );
}

echo 'Built ' . str_replace( '\\', '/', substr( $zip_path, strlen( $root ) + 1 ) ) . ' with ' . count( $files ) . " files:\n";
foreach ( array_keys( $files ) as $relative ) {
	echo '  ' . $slug . '/' . $relative . "\n";
}
