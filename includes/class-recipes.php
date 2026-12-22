<?php
/**
 * Recipes: type "?name" in a CSS editor (Bricks element CSS) or
 * "?name;" in an input, and it expands into a ready-made snippet (auto grid,
 * clickable parent, breakpoints, a colour with editable alpha …).
 *
 * The built-in recipes are written for TokenForge (names match the
 * Automatic.css recipes so muscle memory carries over); add your own in the
 * dashboard. "%root%" is the element's own selector in Bricks. "{{cursor}}" marks where the caret lands after expanding.
 *
 * @package TokenForge
 */

namespace TokenForge;

defined( 'ABSPATH' ) || exit;

/**
 * Recipe library.
 */
class Recipes {

	const OPTION = 'tokenforge_recipes';

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return \TokenForge\Factory::merge( 'recipes', self::builtin_defaults() );
	}

	/**
	 * Built-in defaults (the factory settings in data/defaults.json are laid over them).
	 *
	 * @return array
	 */
	public static function builtin_defaults() {
		return array(
			'enabled' => true,   // expand ?recipes in the builder.
			'inputs'  => true,   // also in builder text inputs (value recipes like ?primary-clr;).
		);
	}

	/**
	 * Settings.
	 *
	 * @return array
	 */
	public static function settings() {
		$s = get_option( self::OPTION, array() );
		$s = wp_parse_args( is_array( $s ) ? $s : array(), self::defaults() );
		// This build has no custom recipes: drop any code an older version stored.
		unset( $s['custom'] );
		return Modules::apply( 'recipes', $s );
	}

	/**
	 * Save settings.
	 *
	 * @param array $in Raw input.
	 * @return void
	 */
	public static function save_settings( $in ) {
		update_option(
			self::OPTION,
			array(
				'enabled' => ! empty( $in['enabled'] ),
				'inputs'  => ! empty( $in['inputs'] ),
			),
			false
		);
	}

	/**
	 * A recipe name: lowercase letters, digits and dashes.
	 *
	 * @param string $n Raw name.
	 * @return string
	 */
	public static function name( $n ) {
		return trim( preg_replace( '/[^a-z0-9\-]+/', '-', strtolower( ltrim( trim( (string) $n ), '?' ) ) ), '-' );
	}

	/**
	 * Built-in recipes: name => [ category, code, scss-variant|null, inline ].
	 *
	 * @return array
	 */
	public static function builtin() {
		$r = array();

		// ---- Colours: a colour with its alpha ready to edit.
		$shades = array(
			''            => '',
			'ultra-light' => '-ultra-light',
			'light'       => '-light',
			'semi-light'  => '-semi-light',
			'semi-dark'   => '-semi-dark',
			'dark'        => '-dark',
			'ultra-dark'  => '-ultra-dark',
			'hover'       => '-hover',
		);
		foreach ( Components::FAMILIES as $fam ) {
			foreach ( $shades as $sfx ) {
				$r[ $fam . $sfx . '-clr' ] = array( 'Color', 'oklch(from var(--' . $fam . $sfx . ') l c h / 1)', null, true );
			}
		}

		// ---- Grids.
		$r['auto-grid']            = array( 'Grid', "/* Auto grid: starts at --column-count columns, stacks as space runs out */\n%root% {\n\t--column-count: 4; /* columns on wide screens */\n\t--auto-grid-aggressiveness: 0.7; /* lower = columns hold on longer */\n\t--min: calc((var(--content-width) - (var(--column-count) - 1) * var(--grid-gap)) / var(--column-count) * var(--auto-grid-aggressiveness));\n\t--min-formula: min(100%, max(var(--min), (100% - (var(--column-count) - 1) * var(--grid-gap)) / var(--column-count)));\n\t--grid-template-columns: repeat(auto-fit, minmax(var(--min-formula), 1fr));\n\t/* even columns only: repeat(auto-fit, minmax(var(--min-formula), 1fr) minmax(var(--min-formula), 1fr)) */\n\tdisplay: grid !important;\n\tgrid-template-columns: var(--grid-template-columns);\n\tgap: var(--grid-gap);\n}\n%root% > * {\n\tmin-width: 0;\n\tmax-width: 100%;\n\toverflow-wrap: break-word;\n}{{cursor}}", '@include auto-grid(4{{cursor}});', false );
		$r['auto-grid-deprecated'] = $r['auto-grid'];
		$r['variable-grid']        = array( 'Grid', "/* Variable grid: items keep --min wide and fill the row */\n%root% {\n\t--min: calc(var(--content-width) / 2 - var(--space-xxl));\n\tdisplay: grid !important;\n\tgrid-template-columns: repeat(auto-fit, minmax(min(var(--min), 100%), 1fr));\n\tgap: var(--gap, var(--grid-gap));\n}{{cursor}}", null, false );
		for ( $i = 1; $i <= 12; $i++ ) {
			$r[ "grid-$i" ] = array( 'Grid', "display: grid;\ngrid-template-columns: var(--grid-$i);\ngrid-template-rows: 1fr;{{cursor}}", null, false );
		}
		foreach ( array( '1-2', '1-3', '2-1', '2-3', '3-1', '3-2' ) as $ratio ) {
			$r[ "grid-$ratio" ] = array( 'Grid', "display: grid;\ngrid-template-columns: var(--grid-$ratio);\ngrid-template-rows: 1fr;{{cursor}}", null, false );
		}
		$r['flex-row']     = array( 'Grid', "display: flex;\nflex-direction: row;{{cursor}}", null, false );
		$r['flex-column']  = array( 'Grid', "display: flex;\nflex-direction: column;{{cursor}}", null, false );
		$r['flex-grid']    = array( 'Grid', "/* Flex grid: wraps --columns per row; a short last row stays centred */\n%root% {\n\t--columns: 3;\n\t--gap: var(--grid-gap);\n\tdisplay: flex;\n\tflex-wrap: wrap;\n\tjustify-content: center;\n\tgap: var(--gap);\n}\n%root% > * {\n\tflex: 0 1 calc((100% - (var(--columns) - 1) * var(--gap)) / var(--columns));\n\tmin-width: 0;\n}{{cursor}}", null, false );
		$r['masonry']      = array( 'Grid', "/* Masonry with CSS columns (items flow top to bottom, then across) */\n%root% {\n\t--masonry-min: 260px;\n\tcolumns: auto var(--masonry-min);\n\tcolumn-gap: var(--grid-gap);\n\tdisplay: block !important;\n}\n%root% > * {\n\tbreak-inside: avoid;\n\tmargin-block-end: var(--grid-gap);\n}{{cursor}}", null, false );
		$r['content-grid'] = array( 'Grid', "/* Content grid: children in the content column; break out with grid-column: feature | feature-max | full */\n%root% {\n\t--feature-width: 50px;\n\t--feature-max-width: 100px;\n\t--full: minmax(var(--gutter), 1fr);\n\tdisplay: grid !important;\n\tcolumn-gap: 0 !important;\n\tpadding-inline: 0;\n\tgrid-template-columns:\n\t\t[full-start] var(--full)\n\t\t[feature-max-start] minmax(0, var(--feature-max-width))\n\t\t[feature-start] minmax(0, var(--feature-width))\n\t\t[content-start] min(var(--content-width), 100% - var(--gutter) * 2)\n\t\t[content-end] minmax(0, var(--feature-width))\n\t\t[feature-end] minmax(0, var(--feature-max-width))\n\t\t[feature-max-end] var(--full)\n\t\t[full-end];\n}\n%root% > :where(:not(.content--feature, .content--feature-max, .content--full, .content--full-safe)) {\n\tgrid-column: content;\n\tinline-size: 100%;\n}\n%root% > .is-bg {\n\tgrid-column: full;\n}{{cursor}}", '@include content-grid;{{cursor}}', false );

		// ---- Text.
		$r['ipsum-short'] = array( 'Text', 'Placeholder copy: this paragraph stands in for the real text while the design takes shape. It is long enough to show how a few lines wrap, and it will be replaced once the final wording is ready.', null, true );
		$r['ipsum']       = array( 'Text', 'Placeholder copy: this paragraph holds the place of the real text while the page is being designed. It runs a little longer than the short version, so you can see how a normal paragraph sits next to headings, images and buttons. Swap it for the final words once they are written, and check that the layout still breathes with the real length.', null, true );
		$r['ipsum-long']  = array( 'Text', 'Placeholder copy: this long paragraph stands in for a full block of real text while the design takes shape. Use it where an article, an about section or a detailed description will go, so you can judge line length, spacing and rhythm before the final wording exists. Long paragraphs show problems that short ones hide: lines that run too wide to read comfortably, gaps that feel too tight between paragraphs, and images that drift away from the words they belong to. Read it through once at each screen size, adjust the content width or the text size where it feels heavy, and then replace it with the real copy. When the final text arrives, keep an eye on headings and lists too, since real content is rarely as even as this.', null, true );
		$r['script']      = array( 'Code', "<script type=\"module\">\n\t{{cursor}}\n</script>", null, false );

		// ---- Breakpoints and container queries.
		foreach ( Scss::breakpoints() as $bp => $px ) {
			$r[ "breakpoint-$bp" ]    = array( 'Media queries', "@media (max-width: {$px}px) {\n\t%root% {\n\t\t{{cursor}}\n\t}\n}", "@include breakpoint($bp) {\n\t{{cursor}}\n}", false );
			$r[ "breakpoint-up-$bp" ] = array( 'Media queries', "@media (min-width: {$px}px) {\n\t%root% {\n\t\t{{cursor}}\n\t}\n}", "@include breakpoint-up($bp) {\n\t{{cursor}}\n}", false );
		}
		$r['card-container'] = array( 'Media queries', "/* When the nearest card container is wide enough */\n@container card (inline-size > {{cursor}}480px) {\n\t%root% {\n\t\t\n\t}\n}", "@include card-container(\"inline-size > {{cursor}}480px\") {\n\t\n}", false );
		$r['container']      = array( 'Media queries', "/* Container query (the parent needs container-type: inline-size) */\n@container (inline-size > {{cursor}}480px) {\n\t%root% {\n\t\t\n\t}\n}", "@include container(\"inline-size > {{cursor}}480px\") {\n\t\n}", false );

		// ---- Interaction.
		$r['clickable-parent'] = array( 'Interaction', "/* Clickable parent: the link's click area covers this element */\n%root% {\n\tposition: relative;\n}\n%root% a {\n\tposition: static;\n}\n/* one link per card: point this at it if there are several */\n%root% a::after {\n\tcontent: \"\";\n\tposition: absolute;\n\tinset: 0;\n\tz-index: 1;\n\tcursor: pointer;\n}\n/* keep the builder canvas clickable */\n.bricks-area %root% a::after,\n.iframe %root% a::after {\n\tcontent: none;\n}{{cursor}}", "position: relative;\n\na {\n\t@include clickable-parent;\n}{{cursor}}", false );
		$r['clickable-card']   = array( 'Interaction', "/* Clickable card: the heading link covers the whole card and a screen reader hears one link (same as the .is-clickable class) */\n%root% {\n\tposition: relative;\n}\n%root% :is(h1, h2, h3, h4, h5, h6) a::after {\n\tcontent: \"\";\n\tposition: absolute;\n\tinset: 0;\n\tborder-radius: var(--card-radius, var(--radius));\n}\n/* a second link or a button in the card needs .is-above (or this) to stay clickable; text in the card cannot be selected with the mouse */\n%root% .is-above {\n\tposition: relative;\n\tz-index: 1;\n}\n/* the focus ring is drawn just inside the card edge, so a card with overflow: clip or hidden does not cut it off */\n%root% :is(h1, h2, h3, h4, h5, h6) a:focus-visible {\n\toutline: none;\n}\n%root% :is(h1, h2, h3, h4, h5, h6) a:focus-visible::after {\n\toutline: var(--focus-width, 2px) solid var(--focus-color, currentColor);\n\toutline-offset: calc(-1 * var(--focus-width, 2px));\n}\n/* keep the builder canvas clickable */\n.bricks-area %root% :is(h1, h2, h3, h4, h5, h6) a::after {\n\tcontent: none;\n}{{cursor}}", "position: relative;\n\n:is(h1, h2, h3, h4, h5, h6) a {\n\t@include clickable-parent;\n}{{cursor}}", false );
		$r['focus-parent']     = array( 'Interaction', "/* Focus parent: the whole card shows the focus ring when its link is focused */\n%root%:focus-within {\n\toutline: var(--focus-width) solid var(--focus-color);\n\toutline-offset: var(--focus-offset);\n}\n%root%:focus-within:not(:has(:focus-visible)) {\n\toutline: none;\n}\n%root% :focus {\n\toutline: none !important;\n\tbox-shadow: none !important;\n}{{cursor}}", '@include focus-parent(outline);{{cursor}}', false );
		$r['btn']              = array( 'Interaction', "/* Custom button colours (use with a btn--* class) */\n%root% {\n\t--btn-background: var(--primary);\n\t--btn-background-hover: var(--primary-hover);\n\t--btn-text-color: var(--primary-ultra-light);\n\t--btn-text-color-hover: var(--primary-ultra-light);\n\t--btn-border-color: var(--primary);\n\t--btn-border-color-hover: var(--primary-hover);\n\t--btn-border-width: 1px;\n\t--focus-color: var(--primary-light);\n}{{cursor}}", '@include btn(primary{{cursor}});', false );

		// ---- Layout helpers.
		$r['columns']           = array( 'Layout', "/* Newspaper columns that add/remove themselves with the width */\n%root% {\n\t--col-count: auto;\n\t--col-min-width: 250px;\n\t--col-gap: var(--grid-gap);\n\t--col-rule: 1px solid var(--border-color, currentColor);\n\t--row-gap: var(--grid-gap);\n\tdisplay: block !important;\n\tcolumns: var(--col-count) var(--col-min-width);\n\tcolumn-gap: var(--col-gap);\n\tcolumn-rule: var(--col-rule);\n}\n%root% > * {\n\tbreak-inside: avoid;\n\tmargin-block-end: var(--row-gap);\n}{{cursor}}", null, false );
		$r['divider-all']       = array( 'Layout', "/* A divider between every child (tokens: --divider, --divider-gap, --divider-size, --divider-inline-size) */\n%root% {\n\trow-gap: 0 !important;\n}\n%root% > :not(:last-child) {\n\tposition: relative;\n\toverflow: visible;\n\tmargin-block-end: calc(var(--divider-gap) * 2);\n}\n%root% > :not(:last-child)::after {\n\tcontent: \"\";\n\tposition: absolute;\n\tinset-inline-start: 0;\n\tinset-block-end: calc(-1 * var(--divider-gap) - var(--divider-size, 1px));\n\tinline-size: var(--divider-inline-size, 100%);\n\tborder-block-end: var(--divider);\n}{{cursor}}", null, false );
		$r['divider-bottom']    = array( 'Layout', "/* A divider under this element (not after the last one) */\n:has(> %root%) {\n\tgap: 0 !important;\n}\n%root% {\n\tposition: relative;\n\toverflow: visible;\n\tmargin-block-end: calc(var(--divider-gap) * 2);\n}\n%root%:not(:last-child)::before {\n\tcontent: \"\";\n\tposition: absolute;\n\tinset-inline-start: 0;\n\tinset-block-end: calc(-1 * var(--divider-gap) - var(--divider-size, 1px));\n\tinline-size: var(--divider-inline-size, 100%);\n\tborder-block-end: var(--divider);\n}{{cursor}}", null, false );
		$r['divider-top']       = array( 'Layout', "/* A divider above this element (not before the first one) */\n:has(> %root%) {\n\tgap: 0 !important;\n}\n%root% {\n\tposition: relative;\n\toverflow: visible;\n\tmargin-block-start: calc(var(--divider-gap) * 2);\n}\n%root%:not(:first-child)::before {\n\tcontent: \"\";\n\tposition: absolute;\n\tinset-inline-start: 0;\n\tinset-block-start: calc(-1 * var(--divider-gap) - var(--divider-size, 1px));\n\tinline-size: var(--divider-inline-size, 100%);\n\tborder-block-end: var(--divider);\n}{{cursor}}", null, false );
		$r['line-clamp']        = array( 'Layout', "/* Cut the text after --line-count lines */\n%root% {\n\t--line-count: 3;\n\tdisplay: -webkit-box;\n\t-webkit-box-orient: vertical;\n\t-webkit-line-clamp: var(--line-count);\n\tline-clamp: var(--line-count);\n\toverflow: hidden;\n}{{cursor}}", '@include line-clamp(3{{cursor}});', false );
		$r['concentric-radius'] = array( 'Layout', "/* Concentric corners: the outer radius = inner radius + half the padding */\n%root% {\n\t--padding: var(--space-m);\n\tpadding: var(--padding);\n\tborder-radius: calc(var(--radius) + var(--padding) / 2);\n}\n/* the child that gets the inner radius */\n%root% > * {\n\tborder-radius: var(--radius);\n\toverflow: hidden;\n}{{cursor}}", null, false );
		$r['list-none']         = array( 'Layout', "/* A list without bullets or indent (use %root% > ul on a wrapper) */\n%root% {\n\tlist-style: none;\n\tpadding-inline-start: 0;\n\tmargin-block: 0;\n}{{cursor}}", null, false );
		$r['border']            = array( 'Layout', "/* Border + radius from the tokens (on the img inside figures) */\n%root%:where(:not(figure, picture)),\n%root%:where(figure, picture) > img {\n\tborder: var(--border);\n\tborder-radius: var(--radius);\n}{{cursor}}", '@include border;{{cursor}}', false );
		$r['overlap']           = array( 'Layout', "/* This section's background stops short so the next one overlaps it */\n%root% {\n\t--overlap-background: var(--bg-ultra-light);\n\t--overlap-foreground: inherit;\n\t--overlap-amount: 8vmin;\n\t--overlap-overlay: linear-gradient(transparent, transparent);\n\tposition: relative;\n\tisolation: isolate;\n}\n%root% :is(h1, h2, h3, h4, h5, h6, p) {\n\tcolor: var(--overlap-foreground);\n}\n%root%::before {\n\tcontent: \"\";\n\tposition: absolute;\n\tinset-block-start: 0;\n\tinset-inline: 0;\n\tblock-size: calc(100% - var(--overlap-amount));\n\tbackground: var(--overlap-background);\n\tborder-image: fill 1 var(--overlap-overlay);\n\tz-index: -1;\n}{{cursor}}", null, false );
		$r['overlap-alt']       = array( 'Layout', "/* The NEXT section's background extends up behind this one */\n%root% + * {\n\t--overlap-background: var(--bg-ultra-light);\n\t--overlap-foreground: inherit;\n\t--overlap-amount: 100px;\n\t--overlap-overlay: linear-gradient(transparent, transparent);\n\tposition: relative;\n}\n%root% + * :is(h1, h2, h3, h4, h5, h6, p) {\n\tcolor: var(--overlap-foreground);\n}\n%root% + *::before {\n\tcontent: \"\";\n\tposition: absolute;\n\tinset-block-end: 0;\n\tinset-inline: 0;\n\tblock-size: calc(100% + var(--overlap-amount));\n\tbackground: var(--overlap-background);\n\tborder-image: fill 1 var(--overlap-overlay);\n\tz-index: -1;\n}{{cursor}}", null, false );

		// ---- Fades (mask).
		$fades = array(
			'block'  => 'to bottom, transparent 0%, #000 var(--fade-amount), #000 calc(100% - var(--fade-amount)), transparent 100%',
			'inline' => 'to right, transparent 0%, #000 var(--fade-amount), #000 calc(100% - var(--fade-amount)), transparent 100%',
			'top'    => 'to bottom, transparent 0%, #000 var(--fade-amount)',
			'right'  => 'to left, transparent 0%, #000 var(--fade-amount)',
			'bottom' => 'to top, transparent 0%, #000 var(--fade-amount)',
			'left'   => 'to right, transparent 0%, #000 var(--fade-amount)',
		);
		foreach ( $fades as $axis => $g ) {
			$r[ "fade-$axis" ] = array( 'Fades', "/* Fade out: $axis */\n%root% {\n\t--fade-amount: 25%;\n\t-webkit-mask-image: linear-gradient($g);\n\tmask-image: linear-gradient($g);\n}{{cursor}}", "@include fade($axis, 25%{{cursor}});", false );
		}

		// ---- Code snippets.
		$r['query-children'] = array( 'Code', "return [\n\t'post_type'           => 'page', /* the post type */\n\t'post_parent__not_in' => [ 0 ],  /* only child posts */\n\t'posts_per_page'      => -1,\n\t'post_status'         => 'publish',\n];{{cursor}}", null, false );
		$r['property']       = array( 'Code', "@property --{{cursor}}name {\n\tsyntax: \"<length>\";\n\tinherits: false;\n\tinitial-value: 0px;\n}", null, false );
		$r['font-face']      = array( 'Code', "/* A font from your own site: point src at your .woff2 file; swap shows a fallback font while it loads */\n@font-face {\n\tfont-family: \"{{cursor}}My Font\";\n\tsrc: url(\"/wp-content/uploads/fonts/my-font.woff2\") format(\"woff2\");\n\tfont-weight: 400;\n\tfont-style: normal;\n\tfont-display: swap;\n}", null, false );

		// ---- Gradients: values for a background (or any image) property; text and border are declarations.
		$r['linear-gradient']   = array( 'Gradients', 'linear-gradient(180deg, var(--primary), var(--primary-dark))', null, true );
		$r['gradient-radial']   = array( 'Gradients', 'radial-gradient(circle, var(--primary-light), var(--primary-dark))', null, true );
		$r['gradient-conic']    = array( 'Gradients', 'conic-gradient(from 0deg, var(--primary), var(--primary-dark), var(--primary))', null, true );
		$r['gradient-sharp']    = array( 'Gradients', 'linear-gradient(180deg, var(--primary) 50%, var(--primary-dark) 50%)', null, true );
		$r['gradient-fade']     = array( 'Gradients', 'linear-gradient(180deg, var(--primary), transparent)', null, true );
		$r['gradient-vignette'] = array( 'Gradients', 'radial-gradient(circle, transparent 50%, var(--black-trans-60))', null, true );
		$r['gradient-text']     = array( 'Gradients', "/* Gradient text: the letters show the gradient */\nbackground-image: linear-gradient(90deg, var(--primary), var(--primary-dark));\n-webkit-background-clip: text;\nbackground-clip: text;\ncolor: transparent;{{cursor}}", null, false );
		$r['gradient-border']   = array( 'Gradients', "/* Gradient border: the inside keeps the surface colour, the border shows the gradient */\nborder: 2px solid transparent;\nbackground: linear-gradient(var(--bg), var(--bg)) padding-box, linear-gradient(90deg, var(--primary), var(--primary-dark)) border-box;{{cursor}}", null, false );

		// ---- Pseudo-classes and pseudo-elements on the element itself.
		$r['before']              = array( 'Pseudo', "%root%::before {\n\tcontent: \"\";\n\t{{cursor}}\n}", null, false );
		$r['after']               = array( 'Pseudo', "%root%::after {\n\tcontent: \"\";\n\t{{cursor}}\n}", null, false );
		$r['before-after']        = array( 'Pseudo', "%root%::before,\n%root%::after {\n\tcontent: \"\";\n\t{{cursor}}\n}", null, false );
		$r['hover']               = array( 'Pseudo', "%root%:hover {\n\t{{cursor}}\n}", null, false );
		$r['focus-visible']       = array( 'Pseudo', "%root%:focus-visible {\n\t{{cursor}}\n}", null, false );
		$r['hover-focus']         = array( 'Pseudo', "%root%:hover,\n%root%:focus-visible {\n\t{{cursor}}\n}", null, false );
		$r['hover-exclude-touch'] = array( 'Pseudo', "/* Hover only with a mouse or trackpad: touch screens skip it, so a tap never leaves it stuck on */\n@media (hover: hover) and (pointer: fine) {\n\t%root%:hover {\n\t\t{{cursor}}\n\t}\n}", null, false );

		// ---- Colour mixing (values).
		$r['color-mix']    = array( 'Color', 'color-mix(in oklch, var(--primary) 50%, var(--bg))', null, true );
		$r['transparency'] = array( 'Color', 'color-mix(in oklch, var(--primary) 10%, transparent)', null, true );

		// ---- More helpers.
		$r['tooltip']                   = array( 'Interaction', "/* Tooltip: the text of data-tooltip=\"Your text\" shows above on hover and keyboard focus (make the element focusable, e.g. a button) */\n%root% {\n\t--tooltip-background: var(--text-dark);\n\t--tooltip-color: var(--bg-ultra-light);\n\t--tooltip-gap: 0.5em;\n\tposition: relative;\n\ttext-decoration: underline dashed 1px;\n\ttext-underline-offset: 0.25em;\n}\n%root%::after {\n\tcontent: attr(data-tooltip);\n\tposition: absolute;\n\tinset-block-end: calc(100% + var(--tooltip-gap));\n\tinset-inline-start: 50%;\n\ttranslate: -50% 0;\n\tinline-size: max-content;\n\tmax-inline-size: 30ch;\n\tpadding: 0.25em 0.5em;\n\tborder-radius: var(--radius);\n\tbackground: var(--tooltip-background);\n\tcolor: var(--tooltip-color);\n\tfont-size: var(--text-s);\n\tline-height: 1.3;\n\ttext-align: center;\n\tpointer-events: none;\n\topacity: 0;\n\tvisibility: hidden;\n\ttransition: opacity 0.15s, visibility 0.15s;\n\tz-index: 10;\n}\n%root%:is(:hover, :focus-visible)::after {\n\topacity: 1;\n\tvisibility: visible;\n}{{cursor}}", null, false );
		$r['skip-link']                 = array( 'Interaction', "/* Skip link: waits above the page and slides in on keyboard focus */\n%root% {\n\tposition: absolute !important;\n\tinset-block-start: 1rem;\n\tinset-inline-start: 1rem;\n\tz-index: 100;\n\ttransform: translateY(-250%);\n}\n%root%:focus-visible {\n\ttransform: translateY(0);\n}{{cursor}}", null, false );
		$r['footer-reveal']             = array( 'Layout', "/* Footer reveal: the page slides up and uncovers this footer (the footer comes right after main) */\n%root% {\n\tposition: sticky;\n\tinset-block-end: 0;\n\tz-index: 0;\n}\nmain:has(+ %root%) {\n\tposition: relative;\n\tz-index: 1;\n\tbackground: var(--body-bg-color, var(--bg-ultra-light, #fff));\n\tbox-shadow: 0 1em 1em -0.5em var(--black-trans-10);\n}{{cursor}}", null, false );
		$r['concentric-radius-reverse'] = array( 'Layout', "/* Concentric corners, the other way round: the inner radius = outer radius minus the padding */\n%root% {\n\t--padding: var(--space-m);\n\tpadding: var(--padding);\n\tborder-radius: var(--radius);\n}\n/* the child that gets the inner radius (never below 4px) */\n%root% > * {\n\tborder-radius: max(4px, var(--radius) - var(--padding));\n\toverflow: hidden;\n}{{cursor}}", null, false );
		$r['is-bg']                     = array( 'Layout', "/* Background element: fills its parent behind the content (an image, a video, a shape) */\n:has(> %root%) {\n\tposition: relative;\n\tisolation: isolate;\n}\n%root% {\n\tposition: absolute !important;\n\tinset: 0;\n\tinline-size: 100%;\n\tblock-size: 100%;\n\tobject-fit: cover;\n\tz-index: -2; /* overlays sit at -1 */\n\tpointer-events: none;\n}\n%root% > img {\n\tinline-size: 100%;\n\tblock-size: 100%;\n\tobject-fit: cover;\n}{{cursor}}", null, false );
		$r['corner-ribbon']             = array( 'Layout', "/* Corner ribbon: a label across this card's top corner (change the text in content), shaped like the .ribbon class */\n%root% {\n\t--ribbon-width: 300px;\n\t--ribbon-offset: -20px;\n\t--ribbon-background-color: var(--primary);\n\t--ribbon-text-color: var(--white);\n\tposition: relative;\n\toverflow: hidden; /* clips the ribbon ends */\n}\n%root%::after {\n\tcontent: \"{{cursor}}New\";\n\tposition: absolute;\n\tinset-block-start: var(--ribbon-offset);\n\tinset-inline-end: var(--ribbon-offset);\n\tz-index: 1;\n\tbox-sizing: border-box;\n\tinline-size: var(--ribbon-width);\n\tpadding: 0.5em 1em;\n\tbackground-color: var(--ribbon-background-color);\n\tcolor: var(--ribbon-text-color);\n\tfont-size: var(--text-s);\n\ttext-align: center;\n\tbox-shadow: 0 5px 10px color-mix(in oklch, var(--neutral) 10%, transparent);\n\ttransform-origin: bottom right;\n\ttransform: translateY(calc(var(--ribbon-width) * 0.70710678 - 100%)) rotate(45deg);\n\tpointer-events: none; /* clicks go through to a card link */\n}", null, false );
		$r['border-check']              = array( 'Layout', "/* Debug: a red outline shows this element's box (remove it when done) */\noutline: 2px solid red !important;\noutline-offset: -2px;{{cursor}}", null, false );
		foreach ( array(
			'all'    => array( 'center', 'center' ),
			'top'    => array( 'start', 'center' ),
			'bottom' => array( 'end', 'center' ),
			'left'   => array( 'center', 'start' ),
			'right'  => array( 'center', 'end' ),
		) as $at => $v ) {
			$r[ "center-$at" ] = array( 'Layout', "display: grid;\nalign-content: {$v[0]};\njustify-items: {$v[1]};{{cursor}}", null, false );
		}
		// Both fades at once: the two masks intersect (added together, each would hide the other's fade).
		$all           = 'linear-gradient(' . $fades['block'] . '), linear-gradient(' . $fades['inline'] . ')';
		$r['fade-all'] = array( 'Fades', "/* Fade out: all four edges */\n%root% {\n\t--fade-amount: 15%;\n\t-webkit-mask-image: $all;\n\t-webkit-mask-composite: source-in;\n\tmask-image: $all;\n\tmask-composite: intersect;\n}{{cursor}}", null, false );

		return $r;
	}

	/**
	 * Every built-in recipe for the editors.
	 *
	 * Kind: 'value' = a property value (e.g. a colour), 'block' = declarations or
	 * rules, 'text' = not CSS (placeholder copy, script and query snippets for
	 * Bricks elements), never offered in CSS editors.
	 *
	 * @return array [ [ 'n' => name, 'c' => category, 'code' => …, 'scss' => …|null, 'inline' => bool, 'kind' => string ], … ]
	 */
	public static function all() {
		$out  = array();
		$text = array( 'ipsum-short', 'ipsum', 'ipsum-long', 'script', 'query-children' );
		foreach ( self::builtin() as $name => $r ) {
			$kind         = in_array( $name, $text, true ) ? 'text' : ( $r[3] ? 'value' : 'block' );
			$out[ $name ] = array(
				'n'      => $name,
				'c'      => $r[0],
				'code'   => $r[1],
				'scss'   => $r[2],
				'inline' => (bool) $r[3],
				'kind'   => $kind,
			);
		}
		// The tokenforge_recipes filter lets add-ons add or change recipes; keep the list shape documented above.
		return array_values( apply_filters( 'tokenforge_recipes', array_values( $out ) ) );
	}

	/**
	 * Data for the editors (null when recipes are off).
	 *
	 * @return array|null
	 */
	public static function for_editor() {
		$s = self::settings();
		if ( empty( $s['enabled'] ) ) {
			return null;
		}
		return array(
			'inputs'  => ! empty( $s['inputs'] ),
			'recipes' => self::all(),
		);
	}

	/**
	 * Text recipes typed in text (?ipsum; or "?ipsum "): name => text. Empty when recipes or recipes in fields are off.
	 * Only the Text category (placeholder copy): the Code recipes are snippets for builder fields.
	 *
	 * @return array<string,string>
	 */
	public static function text_map() {
		$text = array();
		$rec  = self::for_editor();
		if ( $rec && ! empty( $rec['inputs'] ) ) {
			foreach ( $rec['recipes'] as $r ) {
				if ( is_array( $r ) && isset( $r['n'], $r['code'], $r['kind'], $r['c'] ) && 'text' === $r['kind'] && 'Text' === $r['c'] ) {
					$text[ (string) $r['n'] ] = str_replace( '{{cursor}}', '', (string) $r['code'] );
				}
			}
		}
		return $text;
	}

	/**
	 * Loads the text recipes script on a builder's editor page (nothing when there are no text recipes).
	 *
	 * @param bool $editable Also text edited in place (false where the builder's own script handles it).
	 * @return void
	 */
	public static function enqueue_text( $editable = true ) {
		$text = self::text_map();
		if ( ! $text || wp_script_is( 'tokenforge-text-recipes', 'enqueued' ) ) {
			return;
		}
		wp_enqueue_script( 'tokenforge-text-recipes', TOKENFORGE_URL . 'assets/builder/text-recipes.js', array(), TOKENFORGE_VERSION, true );
		wp_localize_script(
			'tokenforge-text-recipes',
			'TokenForgeText',
			array(
				'text'     => (object) $text,
				'editable' => (bool) $editable,
			)
		);
	}
}
