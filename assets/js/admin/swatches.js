/* The colour and picture of an attribute's value (Products > Attributes > values). */
jQuery(function ($) {
	'use strict';
	$('.zola-swatch-color').wpColorPicker();
	let frame = null;
	$(document).on('click', '.zola-swatch-pick', function (event) {
		event.preventDefault();
		const field = $(this).closest('p');
		frame = wp.media({ title: window.zolaSwatchesAdmin.title, button: { text: window.zolaSwatchesAdmin.button }, library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			const picture = frame.state().get('selection').first().toJSON();
			const size = (picture.sizes && picture.sizes.thumbnail) || picture;
			field.find('input[name="zola_swatch_image"]').val(picture.id);
			field.find('.zola-swatch-thumb').empty().append($('<img>', { src: size.url, alt: '', width: 40, height: 40, css: { objectFit: 'cover', verticalAlign: 'middle', marginInlineEnd: '8px' } }));
		});
		frame.open();
	});
	$(document).on('click', '.zola-swatch-clear', function (event) {
		event.preventDefault();
		const field = $(this).closest('p');
		field.find('input[name="zola_swatch_image"]').val('');
		field.find('.zola-swatch-thumb').empty();
	});
	// After a value is added by the list screen's form, empty the fields for the next.
	$(document).ajaxComplete(function (event, xhr, settings) {
		if (settings && typeof settings.data === 'string' && settings.data.indexOf('action=add-tag') !== -1) {
			$('.zola-swatch-color').wpColorPicker('color', '');
			$('input[name="zola_swatch_image"]').val('');
			$('.zola-swatch-thumb').empty();
		}
	});
});
