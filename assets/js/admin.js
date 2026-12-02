/**
 * Banner for ESPA - settings page.
 *
 * Banner list: add, remove, reorder (with buttons, keyboard friendly) and
 * Media Library pickers. Changes are announced to screen readers with wp.a11y.speak.
 */
( function () {
	'use strict';

	var l10n = window.espaBannerAdmin || {};
	var list;
	var template;
	var addButton;
	var counter = 0;

	function speak( message ) {
		if ( window.wp && window.wp.a11y && window.wp.a11y.speak ) {
			window.wp.a11y.speak( message );
		}
	}

	function format( text, value ) {
		return String( text || '' ).replace( /%[ds]/, value );
	}

	function getBanners() {
		return Array.prototype.slice.call( list.querySelectorAll( '.espa-banner-admin__banner' ) );
	}

	function find( banner, selector ) {
		return banner.querySelector( '.espa-banner-admin__' + selector );
	}

	function renumber() {
		getBanners().forEach( function ( banner, i ) {
			find( banner, 'legend' ).textContent = format( l10n.bannerTitle, i + 1 );
		} );
	}

	function openMedia( options, onSelect ) {
		var frame = window.wp.media( {
			title: options.title,
			button: { text: options.button },
			library: options.library || {},
			multiple: false,
		} );

		frame.on( 'select', function () {
			var attachment = frame.state().get( 'selection' ).first();
			if ( attachment ) {
				onSelect( attachment.toJSON() );
			}
		} );

		frame.open();
	}

	function selectImage( banner ) {
		openMedia(
			{ title: l10n.selectImage, button: l10n.useImage, library: { type: 'image' } },
			function ( attachment ) {
				var preview = find( banner, 'preview' );
				var img = document.createElement( 'img' );
				var alt = find( banner, 'alt' );

				img.src = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;
				img.alt = format( l10n.imagePreviewAlt, attachment.alt || attachment.title || attachment.filename );

				find( banner, 'image-id' ).value = attachment.id;
				preview.textContent = '';
				preview.appendChild( img );
				preview.hidden = false;
				find( banner, 'empty' ).hidden = true;
				find( banner, 'remove-image' ).hidden = false;

				if ( ! alt.value && attachment.alt ) {
					alt.value = attachment.alt;
				}

				speak( l10n.imageSelected );
			}
		);
	}

	function removeImage( banner ) {
		find( banner, 'image-id' ).value = '';
		find( banner, 'preview' ).textContent = '';
		find( banner, 'preview' ).hidden = true;
		find( banner, 'empty' ).hidden = false;
		find( banner, 'remove-image' ).hidden = true;
		find( banner, 'select-image' ).focus();
		speak( l10n.imageRemoved );
	}

	function selectFile( banner ) {
		openMedia( { title: l10n.selectFile, button: l10n.useFile }, function ( attachment ) {
			var name = attachment.filename || attachment.title || String( attachment.id );

			find( banner, 'file-id' ).value = attachment.id;
			find( banner, 'file-name' ).textContent = name;
			find( banner, 'remove-file' ).hidden = false;
			speak( format( l10n.fileSelected, name ) );
		} );
	}

	function removeFile( banner ) {
		find( banner, 'file-id' ).value = '';
		find( banner, 'file-name' ).textContent = l10n.noFile;
		find( banner, 'remove-file' ).hidden = true;
		find( banner, 'select-file' ).focus();
		speak( l10n.fileRemoved );
	}

	function toggleLinkType( banner ) {
		var checked = banner.querySelector( '.espa-banner-admin__link-type input:checked' );
		var isUrl = checked && 'url' === checked.value;

		find( banner, 'file-row' ).hidden = isUrl;
		find( banner, 'url-row' ).hidden = ! isUrl;
	}

	function addBanner() {
		var index = 'n' + Date.now().toString( 36 ) + ( ++counter );
		var wrapper = document.createElement( 'div' );
		var banner;

		wrapper.innerHTML = template.innerHTML.replace( /__INDEX__/g, index ).trim();
		banner = wrapper.firstElementChild;
		list.appendChild( banner );
		renumber();

		speak( format( l10n.bannerAdded, getBanners().length ) );
		find( banner, 'select-image' ).focus();
	}

	function removeBanner( banner ) {
		var index = getBanners().indexOf( banner );
		var rest;
		var next;

		banner.parentNode.removeChild( banner );
		renumber();
		speak( l10n.bannerRemoved );

		rest = getBanners();
		next = rest[ index ] || rest[ index - 1 ];
		( next ? find( next, 'select-image' ) : addButton ).focus();
	}

	function moveBanner( banner, direction, button ) {
		var banners = getBanners();
		var index = banners.indexOf( banner );

		if ( direction < 0 ) {
			if ( 0 === index ) {
				speak( l10n.alreadyFirst );
				return;
			}
			list.insertBefore( banner, banners[ index - 1 ] );
		} else {
			if ( banners.length - 1 === index ) {
				speak( l10n.alreadyLast );
				return;
			}
			list.insertBefore( banners[ index + 1 ], banner );
		}

		renumber();
		button.focus();
		speak( format( l10n.bannerMoved, getBanners().indexOf( banner ) + 1 ) );
	}

	function onClick( event ) {
		var button = event.target.closest( 'button' );
		var banner = button && button.closest( '.espa-banner-admin__banner' );
		var actions = {
			'select-image': function () {
				selectImage( banner );
			},
			'remove-image': function () {
				removeImage( banner );
			},
			'select-file': function () {
				selectFile( banner );
			},
			'remove-file': function () {
				removeFile( banner );
			},
			'move-up': function () {
				moveBanner( banner, -1, button );
			},
			'move-down': function () {
				moveBanner( banner, 1, button );
			},
			remove: function () {
				removeBanner( banner );
			},
		};

		if ( ! banner ) {
			return;
		}

		Object.keys( actions ).some( function ( action ) {
			if ( button.classList.contains( 'espa-banner-admin__' + action ) ) {
				event.preventDefault();
				actions[ action ]();
				return true;
			}
			return false;
		} );
	}

	function onChange( event ) {
		var banner = event.target.closest( '.espa-banner-admin__banner' );

		if ( banner && event.target.closest( '.espa-banner-admin__link-type' ) ) {
			toggleLinkType( banner );
		}
	}

	function init() {
		list = document.getElementById( 'espa-banner-list' );
		template = document.getElementById( 'espa-banner-template' );
		addButton = document.getElementById( 'espa-banner-add' );

		if ( ! list || ! template || ! addButton ) {
			return;
		}

		list.addEventListener( 'click', onClick );
		list.addEventListener( 'change', onChange );
		addButton.addEventListener( 'click', addBanner );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
