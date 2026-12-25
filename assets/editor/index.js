/* Editor side of the Table of Contents block. Plain ES2017, no build step. */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var _n = wp.i18n._n;
	var useSelect = wp.data.useSelect;
	var defaults = window.perftocEditor || { levels: [ 2, 3, 4 ], ordered: false, collapsed: false, title: null, max: 100 };
	var OTHER = [ 'core/html', 'core/shortcode', 'core/freeform' ];

	function stripTags( html ) {
		var d = document.createElement( 'div' );
		d.innerHTML = html || '';
		return ( d.textContent || '' ).trim();
	}

	/* Walk the block tree: headings in order, and whether blocks we can't read exist. */
	function scan( blocks, state ) {
		blocks.forEach( function ( b ) {
			if ( b.name === 'core/query' ) {
				return;
			}
			if ( b.name === 'core/heading' ) {
				state.hasHeading = true;
				var skip = ( ( b.attributes.className || '' ) + '' ).split( /\s+/ ).indexOf( 'perftoc-skip' ) !== -1;
				var text = stripTags( b.attributes.content );
				if ( ! skip && text ) {
					state.headings.push( { level: b.attributes.level || 2, text: text } );
				}
			} else if ( OTHER.indexOf( b.name ) !== -1 || ( b.name.indexOf( 'core/' ) !== 0 && b.name !== 'performant-table-of-contents/toc' ) ) {
				state.other = true;
			}
			var inner = b.innerBlocks;
			if ( b.name === 'core/block' ) {
				inner = wp.data.select( 'core/block-editor' ).getBlocks( b.clientId );
			}
			if ( inner && inner.length ) {
				scan( inner, state );
			}
		} );
		return state;
	}

	/* Nest as ListBuilder does: under the nearest earlier heading with a lower level. */
	function nest( headings ) {
		var roots = [];
		var stack = [];
		headings.forEach( function ( h ) {
			while ( stack.length && stack[ stack.length - 1 ].level >= h.level ) {
				stack.pop();
			}
			var node = { level: h.level, text: h.text, children: [] };
			( stack.length ? stack[ stack.length - 1 ].children : roots ).push( node );
			stack.push( node );
		} );
		return roots;
	}

	function list( nodes, ordered ) {
		return el( ordered ? 'ol' : 'ul', null, nodes.map( function ( n, i ) {
			return el( 'li', { key: i }, el( 'span', null, n.text ), n.children.length ? list( n.children, ordered ) : null );
		} ) );
	}

	function Edit( props ) {
		var a = props.attributes;
		var levels = a.levels || defaults.levels;
		var ordered = typeof a.ordered === 'boolean' ? a.ordered : defaults.ordered;
		var collapsible = a.collapsible !== false;
		var collapsed = typeof a.collapsed === 'boolean' ? a.collapsed : defaults.collapsed;
		var title = typeof a.title === 'string' ? a.title : ( defaults.title === null ? __( 'Contents', 'performant-table-of-contents' ) : defaults.title );

		var blocks = useSelect( function ( select ) {
			return select( 'core/block-editor' ).getBlocks();
		}, [] );
		var state = scan( blocks, { headings: [], hasHeading: false, other: false } );
		var shown = state.headings.filter( function ( h ) {
			return levels.indexOf( h.level ) !== -1;
		} );
		var total = shown.length;
		shown = shown.slice( 0, defaults.max );

		var body;
		if ( ! state.hasHeading && ! state.other ) {
			body = el( 'p', null, __( 'Add a heading to see the list', 'performant-table-of-contents' ) );
		} else if ( ! shown.length ) {
			body = el( 'p', null, __( "No headings found in this content. Headings added by a page builder's own widgets may not appear", 'performant-table-of-contents' ) );
		} else {
			body = el( 'div', null,
				list( nest( shown ), ordered ),
				total > defaults.max ? el( 'p', null, sprintf( _n( 'Only the first %d heading is listed.', 'Only the first %d headings are listed.', defaults.max, 'performant-table-of-contents' ), defaults.max ) ) : null
			);
		}

		var C = wp.components;
		var levelBoxes = [ 2, 3, 4, 5, 6 ].map( function ( l ) {
			return el( C.CheckboxControl, {
				key: l,
				label: 'H' + l,
				checked: levels.indexOf( l ) !== -1,
				onChange: function ( on ) {
					var next = levels.filter( function ( x ) { return x !== l; } );
					if ( on ) {
						next.push( l );
					}
					next.sort();
					if ( next.length ) {
						props.setAttributes( { levels: next } );
					}
				},
			} );
		} );

		return el( 'div', wp.blockEditor.useBlockProps(),
			el( wp.blockEditor.InspectorControls, null,
				el( C.PanelBody, { title: __( 'Settings', 'performant-table-of-contents' ) },
					el( C.TextControl, {
						label: __( 'Title', 'performant-table-of-contents' ),
						placeholder: __( 'Contents', 'performant-table-of-contents' ),
						value: typeof a.title === 'string' ? a.title : '',
						onChange: function ( v ) { props.setAttributes( { title: v } ); },
					} ),
					el( 'fieldset', null, el( 'legend', null, __( 'Heading levels', 'performant-table-of-contents' ) ), levelBoxes ),
					el( C.SelectControl, {
						label: __( 'List type', 'performant-table-of-contents' ),
						value: ordered ? 'ol' : 'ul',
						options: [
							{ label: __( 'Bulleted', 'performant-table-of-contents' ), value: 'ul' },
							{ label: __( 'Numbered', 'performant-table-of-contents' ), value: 'ol' },
						],
						onChange: function ( v ) { props.setAttributes( { ordered: v === 'ol' } ); },
					} ),
					el( C.ToggleControl, {
						label: __( 'Collapsible', 'performant-table-of-contents' ),
						checked: collapsible,
						onChange: function ( v ) { props.setAttributes( { collapsible: v } ); },
					} ),
					collapsible ? el( C.ToggleControl, {
						label: __( 'Start collapsed', 'performant-table-of-contents' ),
						checked: collapsed,
						onChange: function ( v ) { props.setAttributes( { collapsed: v } ); },
					} ) : null
				)
			),
			title ? el( 'p', { className: 'perftoc-editor-title' }, el( 'strong', null, title ) ) : null,
			body
		);
	}

	wp.blocks.registerBlockType( 'performant-table-of-contents/toc', {
		edit: Edit,
		save: function () { return null; },
	} );
}( window.wp ) );
