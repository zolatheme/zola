// Serves the throwaway store on http://127.0.0.1:8899 with gzip and browser caching, as a
// production server would; PHP's own server (on 8897) has neither.
import { spawn } from 'node:child_process';
import os from 'node:os';
import path from 'node:path';

const root = process.env.SHOP_DIR || path.join( os.tmpdir(), 'zola-shop' );
const php = spawn( process.env.PHP || 'php', [ '-S', '127.0.0.1:8897', '-t', root, path.join( import.meta.dirname, 'router.php' ) ], { cwd: root, stdio: 'ignore', env: { ...process.env, PHP_CLI_SERVER_WORKERS: '4' } } );
process.on( 'exit', () => php.kill() );
process.on( 'SIGINT', () => process.exit() );
console.log( 'http://127.0.0.1:8899/shop/' );
import http from 'node:http';
import zlib from 'node:zlib';
http.createServer( ( req, res ) => {
	const up = http.request( { host: '127.0.0.1', port: 8897, path: req.url, method: req.method, headers: req.headers }, ( r ) => {
		const headers = { ...r.headers };
		const type = String( headers[ 'content-type' ] || '' );
		const isStatic = /\.(css|js|jpg|png|webp|svg|woff2?)(\?|$)/.test( req.url );
		if ( isStatic ) headers[ 'cache-control' ] = 'public, max-age=31536000';
		if ( /text|javascript|json|svg/.test( type ) && /gzip/.test( req.headers[ 'accept-encoding' ] || '' ) ) {
			delete headers[ 'content-length' ];
			headers[ 'content-encoding' ] = 'gzip';
			res.writeHead( r.statusCode, headers );
			r.pipe( zlib.createGzip() ).pipe( res );
		} else {
			res.writeHead( r.statusCode, headers );
			r.pipe( res );
		}
	} );
	req.pipe( up );
} ).listen( 8899, '127.0.0.1' );
