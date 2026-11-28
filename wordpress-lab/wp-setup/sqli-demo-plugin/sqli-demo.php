<?php
/**
 * Plugin Name: sqli demo
 * Description: Podatna na SQLi wtyczka na potrzeby labów
 * Version:     1.0
 * Author:      Dawid Pągowski
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lab_sqli_demo_handle' );

function lab_sqli_demo_handle() {
	// reagujemy tylko na sciezce /example , nie na kazdym ?id= w calym WP
	$path = trim( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( is_admin() || $path !== 'example' || ! isset( $_GET['id'] ) ) {
		return;
	}

	global $wpdb;

	// wordpress automatycznie escapuje apostrofy, więc trzeba je recznie usunac prez wp_unslash()
	$id = wp_unslash( $_GET['id'] );

	// specjalnie podatny kod który dołącza id prosto stringa zamiast jako parametr SQL
	$sql = "SELECT ID, post_title, post_status
	        FROM {$wpdb->posts}
	        WHERE ID = '{$id}'";

	$wpdb->show_errors();
	$wpdb->suppress_errors( false );

	$results = $wpdb->get_results( $sql, ARRAY_A );

	lab_sqli_demo_render( $id, $sql, $results, $wpdb->last_error );
	exit;
}

function lab_sqli_demo_render( $id, $sql, $results, $db_error ) {
	header( 'Content-Type: text/html; charset=utf-8' );

	$e = function ( $v ) {
		return htmlspecialchars( (string) $v, ENT_QUOTES, 'UTF-8' );
	};

	echo "<!doctype html><html lang=\"pl\"><head><meta charset=\"utf-8\">";
	echo "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">";
	echo "<title>Lab SQLi Demo</title>";
	echo "<style>
		body{font-family:system-ui,sans-serif;max-width:900px;margin:2rem auto;padding:0 1rem;color:#1a1a1a}
		.warn{background:#fde8e8;border:1px solid #f5a3a3;color:#8a1f1f;padding:.75rem 1rem;border-radius:8px}
		h1{font-size:1.25rem}
		code,pre{background:#f4f4f5;border-radius:6px}
		pre{padding:.75rem;overflow:auto;border:1px solid #e4e4e7}
		table{border-collapse:collapse;width:100%;margin-top:1rem}
		th,td{border:1px solid #d4d4d8;padding:.4rem .6rem;text-align:left;font-size:.9rem}
		th{background:#f4f4f5}
		.err{color:#8a1f1f;font-family:monospace}
		.hint{color:#555;font-size:.85rem}
	</style></head><body>";

	echo "<h1>Wyszukiwarka wpisow (lookup po ID)</h1>";

	echo "<p class=\"hint\">Parametr wejsciowy <code>id</code>: <code>" . $e( $id ) . "</code></p>";

	echo "<p>Wykonane zapytanie SQL:</p>";
	echo "<pre>" . $e( $sql ) . "</pre>";

	if ( $db_error ) {
		echo "<p>Blad bazy danych:</p>";
		echo "<pre class=\"err\">" . $e( $db_error ) . "</pre>";
	}

	if ( empty( $results ) ) {
		echo "<p><em>Brak wynikow.</em></p>";
	} else {
		echo "<table><thead><tr>";
		foreach ( array_keys( $results[0] ) as $col ) {
			echo "<th>" . $e( $col ) . "</th>";
		}
		echo "</tr></thead><tbody>";
		foreach ( $results as $row ) {
			echo "<tr>";
			foreach ( $row as $cell ) {
				echo "<td>" . $e( $cell ) . "</td>";
			}
			echo "</tr>";
		}
		echo "</tbody></table>";
	}

	echo "</body></html>";
}
