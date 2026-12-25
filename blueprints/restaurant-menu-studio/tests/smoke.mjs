import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { chromium } from 'playwright';

const url = new URL( process.argv[2] || 'http://127.0.0.1:9400/' );
assert.ok( [ '127.0.0.1', 'localhost' ].includes( url.hostname ), 'Use a local Playground.' );

const browser = await chromium.launch( { executablePath: process.env.CHROMIUM_PATH } );
const page = await browser.newPage();
const styles = [ 'Pub', 'Brunch', 'Coffee house', 'Vegan', 'Classic', 'Modern' ];

const offline = await browser.newPage( { offline: true, viewport: { width: 390, height: 844 } } );
const requests = [];
offline.on( 'request', request => requests.push( request.url() ) );

async function download( link ) {
	const result = page.waitForEvent( 'download' );
	await link.click();
	const file = await result;
	assert.match( file.suggestedFilename(), /\.html$/ );
	return readFile( await file.path(), 'utf8' );
}

try {
	await page.goto( url.href );
	const tiles = await page.locator( '.tile-bar h2' ).allTextContents();
	assert.deepEqual( tiles.slice( 0, 6 ), styles );
	const editors = await page.locator( '.tile-bar > a:first-of-type' ).evaluateAll( links => links.map( link => link.href ) );
	const previews = await page.locator( '.poster' ).evaluateAll( links => links.map( link => link.href ) );

	const galleryMenu = await download( page.locator( '.tile-bar a[download]' ).first() );
	for ( const [ index, style ] of styles.entries() ) {
		await page.goto( editors[ index ], { waitUntil: 'domcontentloaded' } );
		await page.waitForFunction( () => window.wp?.data?.select( 'core/block-editor' )?.getBlocks()?.length );
		const errors = await page.evaluate( () => {
			const flatten = blocks => blocks.flatMap( block => [ block, ...flatten( block.innerBlocks ) ] );
			const blocks = flatten( wp.data.select( 'core/block-editor' ).getBlocks() );
			return blocks.filter( block => ! block.name.startsWith( 'core/' ) ||
				! block.isValid || ! wp.blocks.validateBlock( block )[0] ).map( block => block.name );
		} );
		assert.deepEqual( errors, [], style );
		if ( ! index ) {
			const patterns = await page.evaluate( async () => {
				const result = await wp.apiFetch( { path: '/wp/v2/block-patterns/patterns' } );
				return result.filter( pattern => pattern.name.startsWith( 'menu-studio/' ) ).map( pattern => pattern.title );
			} );
			assert.deepEqual( patterns.sort(), styles.map( label => label + ' menu' ).sort() );
			const editorMenu = await download( page.getByText( 'Download HTML', { exact: true } ) );
			assert.equal( editorMenu, galleryMenu, 'Gallery and editor should download the same menu' );
		}

		await page.goto( previews[ index ] );
		const html = await download( page.locator( '.studio-top a[download]' ) );
		assert.match( html, /data:font\/woff2;base64,/ );
		assert.match( html, /data:image\/svg\+xml;base64,/ );
		assert.doesNotMatch( html, /<script|wp-admin|localhost|127\.0\.0\.1/ );
		await offline.setContent( html );
		await offline.evaluate( () => document.fonts.ready );
		const fields = '.ms-head h1, .ms-tagline, .ms-section h2, .ms-dish, .ms-price, .ms-note, .ms-footer';
		const saved = await page.locator( fields ).allTextContents();
		assert.ok( saved.length > 0, style );
		assert.deepEqual( await offline.locator( fields ).allTextContents(), saved, style );
		assert.ok( await offline.evaluate( () => document.documentElement.scrollWidth <= innerWidth ), style );
		assert.deepEqual( requests, [], 'Static menus must work without network requests' );
		console.log( style, 'passed editor validation and offline download' );
	}
} finally {
	await browser.close();
}
