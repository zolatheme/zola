// Lighthouse scores: node speed.mjs [address ...]. Fails below 95 in any category.
import { launch as launchChrome } from 'chrome-launcher';
import lighthouse, { desktopConfig } from 'lighthouse';
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { check, finish, dir } from './lib.mjs';

const urls = process.argv.slice( 2 );
if ( ! urls.length ) {
	urls.push( execFileSync( 'php', [ '-r', `require '${ path.join( dir, 'bootstrap.php' ) }'; echo home_url( '/' );` ], { encoding: 'utf8' } ) );
}
const chrome = await launchChrome( { chromeFlags: [ '--headless=new', '--ignore-certificate-errors' ] } );
for ( const url of urls ) {
	for ( const device of [ 'mobile', 'desktop' ] ) {
		const { lhr } = await lighthouse( url, { port: chrome.port, logLevel: 'error' }, 'desktop' === device ? desktopConfig : undefined );
		const scores = Object.values( lhr.categories ).map( ( category ) => `${ category.title } ${ Math.round( category.score * 100 ) }` );
		const failed = Object.values( lhr.categories ).flatMap( ( category ) => category.auditRefs ).filter( ( ref ) => ref.weight && null !== lhr.audits[ ref.id ].score && lhr.audits[ ref.id ].score < 0.9 ).map( ( ref ) => ref.id );
		check( `${ device }  ${ url }  ${ scores.join( ', ' ) }`, Object.values( lhr.categories ).every( ( category ) => category.score >= 0.95 ), failed.join( ', ' ) );
	}
}
chrome.kill();
finish();
