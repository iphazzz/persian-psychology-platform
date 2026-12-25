<?php
/**
 * Cross-platform ZIP builder using PHP's ZipArchive.
 *
 * Usage: php bin/package.php
 *
 * @package PsychologyPlatform\Build
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

if ( ! class_exists( 'ZipArchive' ) ) {
    fwrite( STDERR, "The ZipArchive extension is required. Use bin/build-zips.sh with the zip utility instead.\n" );
    exit( 1 );
}

$root = dirname( __DIR__ );
$dist = $root . '/dist';
if ( ! is_dir( $dist ) && ! mkdir( $dist, 0755, true ) ) {
    fwrite( STDERR, "Could not create dist/.\n" );
    exit( 1 );
}

$targets = array(
    'psychology-platform'     => $root . '/theme/psychology-platform',
    'psychology-assessments'  => $root . '/plugins/psychology-assessments',
    'psychology-reports'      => $root . '/plugins/psychology-reports',
    'psychology-couples'      => $root . '/plugins/psychology-couples',
);

$hashes = array();

foreach ( $targets as $slug => $source ) {
    $zip_path = $dist . '/' . $slug . '.zip';
    if ( file_exists( $zip_path ) ) {
        unlink( $zip_path );
    }
    $zip = new ZipArchive();
    if ( true !== $zip->open( $zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
        fwrite( STDERR, "Could not create {$zip_path}\n" );
        exit( 1 );
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator( $source, FilesystemIterator::SKIP_DOTS )
    );
    foreach ( $iterator as $file ) {
        if ( ! $file->isFile() ) {
            continue;
        }
        $relative = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $source ) + 1 ) );
        if ( '.DS_Store' === $file->getFilename() ) {
            continue;
        }
        $zip->addFile( $file->getPathname(), $slug . '/' . $relative );
    }
    $zip->close();
    $hashes[ $slug . '.zip' ] = hash_file( 'sha256', $zip_path );
    echo "Built dist/{$slug}.zip\n";
}

$lines = '';
foreach ( $hashes as $name => $hash ) {
    $lines .= $hash . '  ' . $name . "\n";
}
file_put_contents( $dist . '/SHA256SUMS.txt', $lines );
echo "Checksums written to dist/SHA256SUMS.txt\n";
