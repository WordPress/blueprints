<?php
/**
 * Plugin Name: Catalog CSV Review
 * Description: Review catalog identifiers, selling units, and specification links locally in your browser.
 * Version: 1.0.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: MIT
 */

defined( 'ABSPATH' ) || exit;

function catalog_csv_review_capability() {
	return current_user_can( 'manage_woocommerce' ) ? 'manage_woocommerce' : 'manage_options';
}

add_action( 'admin_menu', function () {
	add_management_page(
		'Catalog CSV Review',
		'Catalog CSV Review',
		catalog_csv_review_capability(),
		'catalog-csv-review',
		'catalog_csv_review_page'
	);
} );

add_action( 'admin_enqueue_scripts', function ( $hook_suffix ) {
	if ( 'tools_page_catalog-csv-review' !== $hook_suffix ) {
		return;
	}
	wp_enqueue_style( 'catalog-csv-review', plugins_url( 'assets/catalog-review.css', __FILE__ ), array(), '1.0.1' );
	wp_enqueue_script( 'catalog-csv-review', plugins_url( 'assets/catalog-review.js', __FILE__ ), array(), '1.0.1', true );
} );

function catalog_csv_review_page() {
	if ( ! current_user_can( catalog_csv_review_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.' ) );
	}
	$template_path = __DIR__ . '/assets/catalog-template.csv';
	$template_csv  = is_readable( $template_path ) ? file_get_contents( $template_path ) : false;
	?>
	<div class="wrap catalog-csv-review">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<p>Choose a catalog CSV or try the fictional sample. Your browser reads the file on this device and generates the report without uploading any records.</p>

		<section class="ccr-panel" aria-labelledby="ccr-sample-heading">
			<h2 id="ccr-sample-heading">Check a catalog</h2>
			<p id="ccr-file-help">Use a UTF-8 CSV with a header and up to 500 data rows. The maximum file size is 512 KiB.</p>
			<label for="ccr-sample-file">Catalog CSV</label>
			<input id="ccr-sample-file" type="file" accept=".csv,text/csv" aria-describedby="ccr-file-help">
			<div class="ccr-actions">
				<button type="button" class="button" id="ccr-try-example" data-csv="<?php echo esc_attr( (string) $template_csv ); ?>" <?php disabled( false === $template_csv ); ?>>Try a fictional sample</button>
				<a href="<?php echo esc_url( plugins_url( 'assets/catalog-template.csv', __FILE__ ) ); ?>" download="catalog-template.csv">Download the CSV template</a>
			</div>
			<details>
				<summary>Which columns can I include?</summary>
				<p>Include a selling SKU. Optional columns are <code>gtin</code>, <code>uom</code>, <code>spec_url</code>, <code>card_mpn</code> and <code>destination_mpn</code>. Supply both part numbers to compare a related item's displayed number with its destination. After opening a file, you can match columns with different headings.</p>
			</details>
			<div id="ccr-column-mapping" hidden>
				<label for="ccr-sample-sku">SKU column</label>
				<select id="ccr-sample-sku"></select>
				<button type="button" class="button" id="ccr-clear-sample">Clear sample</button>
				<details id="ccr-optional-mapping">
					<summary>Match optional columns</summary>
					<p>Choose the matching column from your file, or select “Skip this field”.</p>
					<div class="ccr-columns">
						<div><label for="ccr-sample-gtin">Barcode (GTIN, UPC or EAN)</label><select id="ccr-sample-gtin"></select></div>
						<div><label for="ccr-sample-uom">Selling unit</label><select id="ccr-sample-uom"></select></div>
						<div><label for="ccr-sample-spec">Specification link</label><select id="ccr-sample-spec"></select></div>
						<div><label for="ccr-sample-card">Part number on the related card</label><select id="ccr-sample-card"></select></div>
						<div><label for="ccr-sample-target">Part number at the destination</label><select id="ccr-sample-target"></select></div>
					</div>
				</details>
			</div>
			<p id="ccr-sample-status" role="status"></p>
			<noscript><p>Enable JavaScript to review the CSV on this device.</p></noscript>
		</section>

		<section id="ccr-sample-results" class="ccr-panel" aria-labelledby="ccr-report-heading" hidden>
			<h2 id="ccr-report-heading">Catalog report</h2>
			<p id="ccr-finding-count"></p>
			<p><strong>Checks run</strong><br><span id="ccr-checks-run"></span></p>
			<p id="ccr-skipped-checks"></p>
			<ol id="ccr-findings"></ol>
			<p>Record 1 is the first data row. Verify flagged values against the approved source. The specification link check examines the address format only.</p>
			<div class="ccr-actions">
				<button type="button" class="button button-primary" id="ccr-download-review">Download review worksheet (.csv)</button>
				<button type="button" class="button" id="ccr-download-report">Download report (.txt)</button>
			</div>
			<p>The worksheet includes one row per finding, with space for a reviewer and a decision. Open the SKU and value columns as text to retain leading zeros.</p>
		</section>
	</div>
	<?php
}
