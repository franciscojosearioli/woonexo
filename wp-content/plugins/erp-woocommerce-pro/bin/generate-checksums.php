#!/usr/bin/env php
<?php
/**
 * ERP WooCommerce PRO — Checksum Generator
 *
 * Run this script ONCE after finalizing your plugin code to generate
 * the integrity checksums. Then commit checksums.json to your repo.
 *
 * Usage:
 *   php bin/generate-checksums.php
 *
 * This generates checksums.json in the plugin root.
 */

$plugin_root = dirname( __DIR__ );
$output_file = $plugin_root . '/checksums.json';

// Files/dirs to include in integrity check
$include_patterns = [
    'erp-woocommerce-pro.php',
    'includes/**/*.php',
    'assets/js/erp-admin.js',
    'assets/css/erp-admin.css',
];

// Files/dirs to EXCLUDE
$exclude_patterns = [
    'checksums.json',
    'bin/',
    'vendor/',
    'node_modules/',
    '.git/',
    '*.log',
];

$checksums = [];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator( $plugin_root, RecursiveDirectoryIterator::SKIP_DOTS )
);

foreach ( $iterator as $file ) {
    if ( $file->isDir() ) continue;

    $full_path     = $file->getRealPath();
    $relative_path = ltrim( str_replace( $plugin_root, '', $full_path ), DIRECTORY_SEPARATOR );
    $relative_path = str_replace( '\\', '/', $relative_path ); // normalize

    // Skip excluded
    $skip = false;
    foreach ( $exclude_patterns as $pattern ) {
        if ( fnmatch( $pattern, $relative_path ) || strpos( $relative_path, rtrim( $pattern, '/' ) ) === 0 ) {
            $skip = true;
            break;
        }
    }
    if ( $skip ) continue;

    // Only PHP, JS, CSS files
    $ext = strtolower( pathinfo( $relative_path, PATHINFO_EXTENSION ) );
    if ( ! in_array( $ext, [ 'php', 'js', 'css' ], true ) ) continue;

    $checksums[ $relative_path ] = hash_file( 'sha256', $full_path );
}

ksort( $checksums );

file_put_contents( $output_file, json_encode( $checksums, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );

echo "✓ Generated checksums.json with " . count( $checksums ) . " files.\n";
echo "  Path: {$output_file}\n";
