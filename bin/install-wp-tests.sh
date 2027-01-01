#!/usr/bin/env bash
# Install WordPress and the PHPUnit test library for local runs.
# Usage: bin/install-wp-tests.sh <db-name> <db-user> <db-pass> [db-host] [wp-version]
set -euo pipefail

if [ $# -lt 3 ]; then
	echo "Usage: $0 <db-name> <db-user> <db-pass> [db-host] [wp-version]"
	exit 1
fi

DB_NAME=$1
DB_USER=$2
DB_PASS=$3
DB_HOST=${4-127.0.0.1}
WP_VERSION=${5-latest}

if [[ ! $DB_NAME =~ ^[A-Za-z0-9_]+$ ]]; then
	echo "Database name must contain only letters, digits, and underscores."
	exit 1
fi

TMPDIR=${TMPDIR:-/tmp}
TMPDIR=${TMPDIR%/}
WP_TESTS_DIR=${WP_TESTS_DIR:-$TMPDIR/wordpress-tests-lib}
WP_CORE_DIR=${WP_CORE_DIR:-$TMPDIR/wordpress}

download() {
	curl -fsSL --retry 5 -o "$2" "$1"
}

if [ "$WP_VERSION" = "latest" ]; then
	download https://api.wordpress.org/core/version-check/1.7/ "$TMPDIR/wp-latest.json"
	WP_VERSION=$(php -r '$d=json_decode(file_get_contents($argv[1]), true); echo $d["offers"][0]["current"];' "$TMPDIR/wp-latest.json")
fi

if [[ $WP_VERSION =~ ^[0-9]+\.[0-9]+$ ]]; then
	WP_TESTS_TAG="${WP_VERSION}.0"
else
	WP_TESTS_TAG="$WP_VERSION"
fi

if [ ! -f "$WP_CORE_DIR/wp-settings.php" ]; then
	rm -rf "$WP_CORE_DIR"
	mkdir -p "$WP_CORE_DIR"
	download "https://wordpress.org/wordpress-${WP_VERSION}.tar.gz" "$TMPDIR/wordpress.tar.gz"
	tar --strip-components=1 -zxf "$TMPDIR/wordpress.tar.gz" -C "$WP_CORE_DIR"
fi

if [ ! -f "$WP_TESTS_DIR/includes/functions.php" ]; then
	rm -rf "$WP_TESTS_DIR"
	mkdir -p "$WP_TESTS_DIR"
	download "https://github.com/WordPress/wordpress-develop/archive/refs/tags/${WP_TESTS_TAG}.tar.gz" "$TMPDIR/wordpress-develop.tar.gz"
	tar -zxf "$TMPDIR/wordpress-develop.tar.gz" -C "$TMPDIR"
	mv "$TMPDIR/wordpress-develop-${WP_TESTS_TAG}/tests/phpunit/includes" "$WP_TESTS_DIR/"
	mv "$TMPDIR/wordpress-develop-${WP_TESTS_TAG}/tests/phpunit/data" "$WP_TESTS_DIR/"
	rm -rf "$TMPDIR/wordpress-develop-${WP_TESTS_TAG}" "$TMPDIR/wordpress-develop.tar.gz"
fi

if [ ! -f "$WP_TESTS_DIR/wp-tests-config.php" ]; then
	download "https://raw.githubusercontent.com/WordPress/wordpress-develop/${WP_TESTS_TAG}/wp-tests-config-sample.php" "$WP_TESTS_DIR/wp-tests-config.php"
	WP_CORE_DIR_ESCAPED=$(printf '%s' "$WP_CORE_DIR" | sed 's/[\\|&]/\\&/g')
	sed -i "s|dirname( __FILE__ ) . '/src/'|'${WP_CORE_DIR_ESCAPED}/'|" "$WP_TESTS_DIR/wp-tests-config.php"
	sed -i "s|__DIR__ . '/src/'|'${WP_CORE_DIR_ESCAPED}/'|" "$WP_TESTS_DIR/wp-tests-config.php"
fi

# Always write the credentials supplied on this run, including retries.
php -- "$WP_TESTS_DIR/wp-tests-config.php" "$DB_NAME" "$DB_USER" "$DB_PASS" "$DB_HOST" <<'PHP'
<?php
$path = $argv[1];
$contents = file_get_contents( $path );
$escape = static function( $value ) {
	return str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), $value );
};
$defines = array(
	'DB_NAME'     => $argv[2],
	'DB_USER'     => $argv[3],
	'DB_PASSWORD' => $argv[4],
	'DB_HOST'     => $argv[5],
);
foreach ( $defines as $name => $value ) {
	$pattern = "/^define\(\s*'" . preg_quote( $name, '/' ) . "',\s*.*\);$/m";
	$replacement = "define( '" . $name . "', '" . $escape( $value ) . "' );";
	$updated = preg_replace_callback(
		$pattern,
		static function() use ( $replacement ) {
			return $replacement;
		},
		$contents,
		1,
		$count
	);
	if ( 1 !== $count ) {
		fwrite( STDERR, "Could not update {$name} in {$path}\n" );
		exit( 1 );
	}
	$contents = $updated;
}
file_put_contents( $path, $contents );
PHP

if ! mysql --user="$DB_USER" --password="$DB_PASS" --host="$DB_HOST" --protocol=tcp --execute="CREATE DATABASE IF NOT EXISTS \`$DB_NAME\`;"; then
	rm -f "$WP_TESTS_DIR/wp-tests-config.php"
	exit 1
fi

echo "WordPress tests ready."
echo "WP_CORE_DIR=$WP_CORE_DIR"
echo "WP_TESTS_DIR=$WP_TESTS_DIR"
echo "WordPress $WP_VERSION"
