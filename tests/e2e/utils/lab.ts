import { testsCli } from './debug-log';

// The lab (SPEC §11): two test-only classic themes, a consent-bar stand-in, and helpers that
// later specs use to switch theme, toggle the consent bar and set or clear the notice.
const FIXTURES = 'wp-content/plugins/performant-site-notice/tests/e2e/fixtures';
const LAB_THEMES = [ 'perfnotice-lab-no-body-open', 'perfnotice-lab-sticky-header' ];
const PREVIOUS_THEME = 'wp-content/perfnotice-lab-previous-theme';

/** Run a command on the tests site; a failure throws with what the command printed. */
export function run( script: string ): string {
	const marker = '__perfnotice_exit__';
	const out = testsCli( `( ${ script } ) 2>&1; echo ${ marker }$?` );
	const at = out.lastIndexOf( marker );
	if ( out.slice( at + marker.length ).trim() !== '0' ) {
		throw new Error( `Lab command failed: ${ script }\n${ out.slice( 0, at ) }` );
	}
	return out.slice( 0, at );
}

/** Quote a value for the shell. */
function quote( value: string ): string {
	return `'${ value.replace( /'/g, `'\\''` ) }'`;
}

/** Switch to a lab theme, or back to the theme that was active before ('default'). */
export function labTheme( name: string ): void {
	if ( name === 'default' ) {
		// Activating a theme makes WordPress save theme_mods_<slug>; those options carry our prefix, so
		// they go with the lab themes, after the switch back (the active theme's mods must stay).
		run(
			`if [ -f ${ PREVIOUS_THEME } ]; then wp theme activate "$(cat ${ PREVIOUS_THEME })" && rm -f ${ PREVIOUS_THEME }; fi; rm -rf ${ LAB_THEMES.map( ( t ) => `wp-content/themes/${ t }` ).join( ' ' ) }; ${ LAB_THEMES.map( ( t ) => `wp option delete theme_mods_${ t } || true` ).join( '; ' ) }`
		);
		return;
	}
	if ( ! LAB_THEMES.includes( name ) ) {
		throw new Error( `Unknown lab theme: ${ name }` );
	}
	run(
		`[ -f ${ PREVIOUS_THEME } ] || wp theme list --status=active --field=name > ${ PREVIOUS_THEME }; cp -r ${ FIXTURES }/themes/${ name } wp-content/themes/ && wp theme activate ${ name }`
	);
}

/** The consent-bar stand-in, as an mu-plugin. */
export function consentBar( action: 'on' | 'off' ): void {
	run(
		action === 'on'
			? `mkdir -p wp-content/mu-plugins && cp ${ FIXTURES }/consent-bar.php wp-content/mu-plugins/perfnotice-lab-consent-bar.php`
			: 'rm -f wp-content/mu-plugins/perfnotice-lab-consent-bar.php'
	);
}

/** The right-to-left stand-in, as an mu-plugin: WordPress's text direction becomes rtl (SPEC §12). */
export function rtlSite( action: 'on' | 'off' ): void {
	run(
		action === 'on'
			? `mkdir -p wp-content/mu-plugins && cp ${ FIXTURES }/rtl.php wp-content/mu-plugins/perfnotice-lab-rtl.php`
			: 'rm -f wp-content/mu-plugins/perfnotice-lab-rtl.php'
	);
}

/** Write the settings option the way Settings will: JSON, autoloaded. */
export function setNotice( values: Record< string, unknown > ): void {
	run( `wp option update perfnotice_settings ${ quote( JSON.stringify( values ) ) } --format=json --autoload=yes` );
}

export function clearNotice(): void {
	run( 'wp option delete perfnotice_settings || true' );
}

/** A published page titled "Lab page", long enough to scroll; returns its URL. */
export function labPage(): string {
	const paragraphs = Array.from( { length: 40 }, ( _, i ) => `<p>Lab paragraph ${ i + 1 }. Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>` ).join( '' );
	const id = run( `wp post create --post_type=page --post_status=publish --post_title='Lab page' --post_content=${ quote( paragraphs ) } --porcelain` ).trim();
	return run( `wp post list --post__in=${ id } --post_type=page --field=url` ).trim().split( '\n' ).pop() as string;
}

/** A published page with the given title; returns its id and URL. Delete it with `wp post delete <id> --force`. */
export function labNamedPage( title: string ): { id: number; url: string } {
	const id = run( `wp post create --post_type=page --post_status=publish --post_title=${ quote( title ) } --post_content='Measured.' --porcelain` ).trim();
	const url = run( `wp post list --post__in=${ id } --post_type=page --field=url` ).trim().split( '\n' ).pop() as string;
	return { id: Number( id ), url };
}

export function deletePages( ids: number[] ): void {
	if ( ids.length ) {
		run( `wp post delete ${ ids.join( ' ' ) } --force` );
	}
}
