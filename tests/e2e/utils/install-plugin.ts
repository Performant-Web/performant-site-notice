import { run } from './lab';

// wordpress.org plugins for the conflict spec (SPEC §11), through WP-CLI on the site under test.
// CI has internet, so a missing plugin is installed at its latest version; a plugin that is already
// there (the sandbox pre-installs them, having no internet) is used as it is. A failed install throws,
// so the test fails: it never skips.

const DROP_INS = [ 'advanced-cache.php', 'object-cache.php', 'db.php' ];
let dropInsBefore: string[] = [];

/** The page-cache drop-ins present in wp-content now. */
function dropIns(): string[] {
	return DROP_INS.filter( ( file ) => run( `[ -f wp-content/${ file } ] && echo yes || true` ).trim() === 'yes' );
}

/** Install the plugin if it is not there yet, and activate it next to ours. */
export function activateOrgPlugin( slug: string ): void {
	dropInsBefore = dropIns();
	run( `wp plugin is-installed ${ slug } || wp plugin install ${ slug }` );
	run( `wp plugin activate ${ slug }` );
}

/**
 * Deactivate the plugin and remove only the drop-ins it added, so later specs and the query budget
 * see the site as it was.
 */
export function deactivateOrgPlugin( slug: string ): void {
	run( `wp plugin deactivate ${ slug } || true` );
	const added = dropIns().filter( ( file ) => ! dropInsBefore.includes( file ) );
	if ( added.length ) {
		run( `rm -f ${ added.map( ( file ) => `wp-content/${ file }` ).join( ' ' ) }` );
	}
}
