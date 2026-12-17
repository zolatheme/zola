/**
 * Editor controls for the Zola blocks. Markup on the site comes from each block's render.php.
 *
 * @package Zola
 */
(function (wp) {
	'use strict';

	const el = wp.element.createElement;
	const { Fragment, useState } = wp.element;
	const { __ } = wp.i18n;
	const { useSelect, useDispatch } = wp.data;
	const {
		BlockControls,
		InnerBlocks,
		InspectorControls,
		MediaReplaceFlow,
		MediaUpload,
		MediaUploadCheck,
		RichText,
		useBlockProps,
		useInnerBlocksProps,
		useSettings
	} = wp.blockEditor;
	const { BaseControl, Button, ColorPalette, FocalPointPicker, PanelBody, RangeControl, SelectControl, TextControl, ToggleControl } = wp.components;
	const BoxControl = wp.components.BoxControl || wp.components.__experimentalBoxControl;
	const UnitControl = wp.components.UnitControl || wp.components.__experimentalUnitControl;
	const AlignmentControl = wp.blockEditor.AlignmentControl || wp.blockEditor.AlignmentToolbar;

	const DEVICES = ['desktop', 'tablet', 'mobile'];
	const SUFFIX = { desktop: '', tablet: '-t', mobile: '-m' };
	const SIDES = ['top', 'right', 'bottom', 'left'];
	const UNITS = [
		{ value: 'px', label: 'px' },
		{ value: 'rem', label: 'rem' },
		{ value: '%', label: '%' },
		{ value: 'vw', label: 'vw' },
		{ value: 'vh', label: 'vh' }
	];
	// Same rule as zola_sanitize_css_length() so the canvas matches the site.
	const LENGTH = /^\d{1,4}(?:\.\d{1,3})?(?:px|em|rem|%|vw|vh|svh)$/;

	function cssLength(value) {
		const length = String(value === undefined || value === null ? '' : value).trim().toLowerCase();
		if (length === '0') {
			return '0px';
		}
		return LENGTH.test(length) ? length : '';
	}

	function responsiveVars(name, values) {
		const vars = {};
		DEVICES.forEach(function (device) {
			const length = cssLength(values && values[device]);
			if (length) {
				vars['--' + name + SUFFIX[device]] = length;
			}
		});
		return vars;
	}

	function paddingVars(padding) {
		return SIDES.reduce(function (vars, side) {
			const values = {};
			DEVICES.forEach(function (device) {
				values[device] = padding && padding[device] ? padding[device][side] : '';
			});
			return Object.assign(vars, responsiveVars('zola-p' + side.charAt(0), values));
		}, {});
	}

	/** Copy an object without empty values, so cleared fields fall back again. */
	function compact(object) {
		return Object.keys(object || {}).reduce(function (result, key) {
			const value = object[key];
			const isEmpty = value === undefined || value === null || value === '' ||
				(typeof value === 'object' && !Object.keys(value).length);
			if (!isEmpty) {
				result[key] = value;
			}
			return result;
		}, {});
	}

	/** Keep the device being edited in step with the editor's preview size. */
	function useDevice() {
		const [localDevice, setLocalDevice] = useState('desktop');
		const previewDevice = useSelect(function (select) {
			const editor = select('core/editor');
			return editor && editor.getDeviceType ? String(editor.getDeviceType()).toLowerCase() : '';
		}, []);
		const editorActions = useDispatch('core/editor');
		const canPreview = Boolean(previewDevice && editorActions && editorActions.setDeviceType);
		return [
			canPreview ? previewDevice : localDevice,
			function (device) {
				if (canPreview) {
					editorActions.setDeviceType(device.charAt(0).toUpperCase() + device.slice(1));
				} else {
					setLocalDevice(device);
				}
			}
		];
	}

	function DeviceButtons(props) {
		const options = [
			['desktop', __('Desktop', 'zola')],
			['tablet', __('Tablet', 'zola')],
			['mobile', __('Mobile', 'zola')]
		];
		return el(
			'div',
			{ role: 'group', 'aria-label': __('Screen size', 'zola'), style: { display: 'flex', gap: '4px', marginBottom: '16px' } },
			options.map(function (option) {
				return el(Button, {
					key: option[0],
					icon: option[0] === 'mobile' ? 'smartphone' : option[0],
					label: option[1],
					showTooltip: true,
					size: 'compact',
					isPressed: props.device === option[0],
					onClick: function () {
						props.onChange(option[0]);
					}
				});
			})
		);
	}

	function Background(props) {
		const { mediaUrl, focalPoint, overlayColor, overlayOpacity } = props.attributes;
		if (!mediaUrl) {
			return null;
		}
		const focal = Object.assign({ x: 0.5, y: 0.5 }, focalPoint);
		return el(
			'div',
			{ className: 'zola-block-bg', 'aria-hidden': true },
			el('img', {
				className: 'zola-block-bg__image',
				src: mediaUrl,
				alt: '',
				style: { objectPosition: focal.x * 100 + '% ' + focal.y * 100 + '%' }
			}),
			overlayOpacity > 0 && el('span', {
				className: 'zola-block-bg__overlay',
				style: { backgroundColor: overlayColor || '#000000', opacity: overlayOpacity / 100 }
			})
		);
	}

	function selectMedia(setAttributes) {
		return function (media) {
			if (media && media.url && (!media.type || media.type === 'image')) {
				setAttributes({ mediaId: media.id, mediaUrl: media.url, focalPoint: undefined });
			}
		};
	}

	function BackgroundPanel(props) {
		const { attributes, setAttributes } = props;
		const { mediaId, mediaUrl, focalPoint, overlayColor, overlayOpacity } = attributes;
		const [palette] = useSettings('color.palette');
		return el(
			PanelBody,
			{ title: __('Background image', 'zola') },
			el(MediaUploadCheck, null, el(MediaUpload, {
				allowedTypes: ['image'],
				value: mediaId,
				onSelect: selectMedia(setAttributes),
				render: function (media) {
					return el(Button, { variant: 'secondary', onClick: media.open, style: { marginBottom: '16px' } },
						mediaUrl ? __('Replace image', 'zola') : __('Choose image', 'zola'));
				}
			})),
			mediaUrl && el(
				Fragment,
				null,
				el(Button, {
					variant: 'tertiary',
					isDestructive: true,
					onClick: function () {
						setAttributes({ mediaId: undefined, mediaUrl: undefined, focalPoint: undefined });
					}
				}, __('Remove image', 'zola')),
				el(FocalPointPicker, {
					__nextHasNoMarginBottom: true,
					label: __('Focal point', 'zola'),
					url: mediaUrl,
					value: Object.assign({ x: 0.5, y: 0.5 }, focalPoint),
					onChange: function (value) {
						setAttributes({ focalPoint: value });
					}
				}),
				el('div', { style: { height: '16px' } }),
				el(BaseControl.VisualLabel, null, __('Overlay color', 'zola')),
				el(ColorPalette, {
					colors: palette || [],
					value: overlayColor,
					clearable: false,
					onChange: function (value) {
						setAttributes({ overlayColor: value || '#000000' });
					}
				}),
				el(RangeControl, {
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					label: __('Overlay strength (%)', 'zola'),
					value: overlayOpacity,
					min: 0,
					max: 100,
					step: 5,
					onChange: function (value) {
						setAttributes({ overlayOpacity: value === undefined ? 40 : value });
					}
				})
			)
		);
	}

	function ImageToolbar(props) {
		const { attributes, setAttributes } = props;
		return el(MediaReplaceFlow, {
			mediaId: attributes.mediaId,
			mediaURL: attributes.mediaUrl,
			allowedTypes: ['image'],
			accept: 'image/*',
			name: attributes.mediaUrl ? __('Replace image', 'zola') : __('Add image', 'zola'),
			onSelect: selectMedia(setAttributes)
		});
	}

	function saveInnerBlocks() {
		return el(InnerBlocks.Content);
	}

	function SectionEdit(props) {
		const { attributes, setAttributes, clientId } = props;
		const { contentWidth, padding } = attributes;
		const [device, setDevice] = useDevice();
		const hasInnerBlocks = useSelect(function (select) {
			return select('core/block-editor').getBlockCount(clientId) > 0;
		}, [clientId]);
		const blockProps = useBlockProps({ className: 'zola-section', style: paddingVars(padding) });
		const innerProps = useInnerBlocksProps(
			{ className: 'zola-section__inner zola-section__inner--' + contentWidth },
			{ renderAppender: hasInnerBlocks ? undefined : InnerBlocks.ButtonBlockAppender }
		);
		return el(
			Fragment,
			null,
			el(BlockControls, { group: 'other' }, el(ImageToolbar, props)),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __('Layout', 'zola') },
					el(SelectControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __('Content width', 'zola'),
						value: contentWidth,
						options: [
							{ value: 'wide', label: __('Site width', 'zola') },
							{ value: 'content', label: __('Reading width', 'zola') },
							{ value: 'full', label: __('Full width', 'zola') }
						],
						onChange: function (value) {
							setAttributes({ contentWidth: value });
						}
					}),
					el('div', { style: { height: '16px' } }),
					el(DeviceButtons, { device: device, onChange: setDevice }),
					el(BoxControl, {
						__next40pxDefaultSize: true,
						label: __('Padding', 'zola'),
						values: (padding && padding[device]) || {},
						units: UNITS,
						allowReset: true,
						resetValues: {},
						onChange: function (value) {
							const next = Object.assign({}, padding);
							next[device] = compact(value);
							setAttributes({ padding: compact(next) });
						}
					})
				),
				el(BackgroundPanel, props)
			),
			el('section', blockProps, el(Background, { attributes: attributes }), el('div', innerProps))
		);
	}

	wp.blocks.registerBlockType('zola/section', { edit: SectionEdit, save: saveInnerBlocks });

	const ICON_LAYOUTS = [
		{ value: 'top', label: __('Icon on top', 'zola') },
		{ value: 'left', label: __('Icon on left', 'zola') },
		{ value: 'right', label: __('Icon on right', 'zola') }
	];

	function IconBoxEdit(props) {
		const { attributes, setAttributes } = props;
		const { mediaId, mediaUrl, iconWidth, layout, textAlign, circle, circleColor, title, titleLevel, text } = attributes;
		const [palette] = useSettings('color.palette');
		const style = {};
		if (cssLength(iconWidth)) { style['--zola-icon-w'] = cssLength(iconWidth); }
		if (circle && circleColor) { style['--zola-icon-bg'] = circleColor; }
		const blockProps = useBlockProps({
			className: 'zola-icon-box zola-icon-box--' + layout + ' zola-icon-box--align-' + textAlign + (circle ? ' zola-icon-box--circle' : ''),
			style: style
		});
		const level = (titleLevel >= 2 && titleLevel <= 6) ? titleLevel : 3;
		const iconSize = cssLength(iconWidth) || '72px';
		return el(
			Fragment,
			null,
			AlignmentControl && el(BlockControls, null, el(AlignmentControl, {
				value: textAlign,
				onChange: function (value) { setAttributes({ textAlign: value || 'center' }); }
			})),
			el(BlockControls, { group: 'other' }, el(ImageToolbar, props)),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __('Icon', 'zola') },
					el(MediaUploadCheck, null, el(MediaUpload, {
						allowedTypes: ['image'],
						value: mediaId,
						onSelect: selectMedia(setAttributes),
						render: function (media) {
							return el(Button, { variant: 'secondary', onClick: media.open, style: { marginBottom: '16px' } },
								mediaUrl ? __('Replace icon', 'zola') : __('Choose icon or image', 'zola'));
						}
					})),
					mediaUrl && el(Button, {
						variant: 'tertiary', isDestructive: true, style: { marginBottom: '16px' },
						onClick: function () { setAttributes({ mediaId: undefined, mediaUrl: undefined }); }
					}, __('Remove icon', 'zola')),
					el(UnitControl, {
						__next40pxDefaultSize: true,
						label: __('Icon size', 'zola'),
						value: iconWidth,
						units: UNITS.filter(function (u) { return u.value === 'px' || u.value === 'rem'; }),
						min: 0,
						onChange: function (value) { setAttributes({ iconWidth: cssLength(value) }); }
					}),
					el('div', { style: { height: '16px' } }),
					el(ToggleControl, {
						__nextHasNoMarginBottom: true,
						label: __('Circle background', 'zola'),
						checked: Boolean(circle),
						onChange: function (value) { setAttributes({ circle: value }); }
					}),
					circle && el(
						Fragment,
						null,
						el(BaseControl.VisualLabel, null, __('Circle color', 'zola')),
						el(ColorPalette, {
							colors: palette || [],
							value: circleColor,
							onChange: function (value) { setAttributes({ circleColor: value }); }
						})
					)
				),
				el(
					PanelBody,
					{ title: __('Layout', 'zola'), initialOpen: false },
					el(SelectControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __('Icon position', 'zola'),
						value: layout,
						options: ICON_LAYOUTS,
						onChange: function (value) { setAttributes({ layout: value }); }
					}),
					el(SelectControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __('Heading level', 'zola'),
						value: String(level),
						options: [2, 3, 4, 5, 6].map(function (n) { return { value: String(n), label: 'H' + n }; }),
						onChange: function (value) { setAttributes({ titleLevel: parseInt(value, 10) || 3 }); }
					})
				)
			),
			el(
				'div',
				blockProps,
				el('div', { className: 'zola-icon-box__icon' },
					mediaUrl
						? el('img', { className: 'zola-icon-box__img', src: mediaUrl, alt: '' })
						: el('span', {
							'aria-hidden': true,
							style: { display: 'inline-block', width: iconSize, height: iconSize, borderRadius: '8px', background: 'rgba(0,0,0,.08)' }
						})
				),
				el('div', { className: 'zola-icon-box__content' },
					el(RichText, {
						tagName: 'h' + level,
						className: 'zola-icon-box__title',
						value: title,
						allowedFormats: ['core/bold', 'core/italic'],
						placeholder: __('Heading\u2026', 'zola'),
						onChange: function (value) { setAttributes({ title: value }); }
					}),
					el(RichText, {
						tagName: 'p',
						className: 'zola-icon-box__text',
						value: text,
						placeholder: __('Write a short description\u2026', 'zola'),
						onChange: function (value) { setAttributes({ text: value }); }
					})
				)
			)
		);
	}

	wp.blocks.registerBlockType('zola/icon-box', { edit: IconBoxEdit, save: function () { return null; } });

	function starString(rating) {
		const r = Math.min(5, Math.max(0, parseInt(rating, 10) || 0));
		return '\u2605'.repeat(r) + '\u2606'.repeat(5 - r);
	}

	function TestimonialEdit(props) {
		const { attributes, setAttributes } = props;
		const { quote, authorName, authorRole, mediaId, mediaUrl, rating, textAlign, card } = attributes;
		const blockProps = useBlockProps({
			className: 'zola-testimonial zola-testimonial--align-' + textAlign + (card ? ' zola-testimonial--card' : '')
		});
		return el(
			Fragment,
			null,
			AlignmentControl && el(BlockControls, null, el(AlignmentControl, {
				value: textAlign,
				onChange: function (value) { setAttributes({ textAlign: value || 'left' }); }
			})),
			el(BlockControls, { group: 'other' }, el(ImageToolbar, props)),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __('Testimonial', 'zola') },
					el(RangeControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __('Star rating', 'zola'),
						value: rating,
						min: 0,
						max: 5,
						step: 1,
						onChange: function (value) { setAttributes({ rating: value === undefined ? 0 : value }); }
					}),
					el(ToggleControl, {
						__nextHasNoMarginBottom: true,
						label: __('Card background', 'zola'),
						checked: Boolean(card),
						onChange: function (value) { setAttributes({ card: value }); }
					})
				),
				el(
					PanelBody,
					{ title: __('Author photo', 'zola'), initialOpen: false },
					el(MediaUploadCheck, null, el(MediaUpload, {
						allowedTypes: ['image'],
						value: mediaId,
						onSelect: selectMedia(setAttributes),
						render: function (media) {
							return el(Button, { variant: 'secondary', onClick: media.open, style: { marginBottom: '16px' } },
								mediaUrl ? __('Replace photo', 'zola') : __('Add photo', 'zola'));
						}
					})),
					mediaUrl && el(Button, {
						variant: 'tertiary', isDestructive: true,
						onClick: function () { setAttributes({ mediaId: undefined, mediaUrl: undefined }); }
					}, __('Remove photo', 'zola'))
				)
			),
			el(
				'div',
				blockProps,
				rating > 0 && el('div', { className: 'zola-testimonial__stars', 'aria-hidden': true }, starString(rating)),
				el(RichText, {
					tagName: 'blockquote',
					className: 'zola-testimonial__quote',
					value: quote,
					placeholder: __('Write the testimonial\u2026', 'zola'),
					onChange: function (value) { setAttributes({ quote: value }); }
				}),
				el('div', { className: 'zola-testimonial__person' },
					mediaUrl && el('img', { className: 'zola-testimonial__avatar', src: mediaUrl, alt: '' }),
					el('div', { className: 'zola-testimonial__meta' },
						el(RichText, {
							tagName: 'cite',
							className: 'zola-testimonial__name',
							value: authorName,
							allowedFormats: [],
							placeholder: __('Name', 'zola'),
							onChange: function (value) { setAttributes({ authorName: value }); }
						}),
						el(RichText, {
							tagName: 'span',
							className: 'zola-testimonial__role',
							value: authorRole,
							allowedFormats: [],
							placeholder: __('Role or company', 'zola'),
							onChange: function (value) { setAttributes({ authorRole: value }); }
						})
					)
				)
			)
		);
	}

	wp.blocks.registerBlockType('zola/testimonial', { edit: TestimonialEdit, save: function () { return null; } });

	function CtaEdit(props) {
		const { attributes, setAttributes } = props;
		const { heading, headingLevel, text, primaryText, primaryUrl, secondaryText, secondaryUrl, newTab, layout } = attributes;
		const level = (headingLevel >= 2 && headingLevel <= 6) ? headingLevel : 3;
		const blockProps = useBlockProps({ className: 'zola-cta zola-cta--' + layout });
		function field(label, value, key, type) {
			return el(TextControl, {
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
				label: label,
				type: type || 'text',
				value: value,
				onChange: function (v) { const a = {}; a[key] = v; setAttributes(a); }
			});
		}
		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __('Layout', 'zola') },
					el(SelectControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __('Arrangement', 'zola'),
						value: layout,
						options: [
							{ value: 'inline', label: __('Text and buttons side by side', 'zola') },
							{ value: 'stacked', label: __('Stacked and centered', 'zola') }
						],
						onChange: function (v) { setAttributes({ layout: v }); }
					}),
					el(SelectControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __('Heading level', 'zola'),
						value: String(level),
						options: [2, 3, 4, 5, 6].map(function (n) { return { value: String(n), label: 'H' + n }; }),
						onChange: function (v) { setAttributes({ headingLevel: parseInt(v, 10) || 3 }); }
					})
				),
				el(
					PanelBody,
					{ title: __('Primary button', 'zola') },
					field(__('Label', 'zola'), primaryText, 'primaryText'),
					field(__('Link', 'zola'), primaryUrl, 'primaryUrl', 'url')
				),
				el(
					PanelBody,
					{ title: __('Secondary button', 'zola'), initialOpen: false },
					field(__('Label', 'zola'), secondaryText, 'secondaryText'),
					field(__('Link', 'zola'), secondaryUrl, 'secondaryUrl', 'url')
				),
				el(
					PanelBody,
					{ title: __('Options', 'zola'), initialOpen: false },
					el(ToggleControl, {
						__nextHasNoMarginBottom: true,
						label: __('Open links in a new tab', 'zola'),
						checked: Boolean(newTab),
						onChange: function (v) { setAttributes({ newTab: v }); }
					})
				)
			),
			el(
				'div',
				blockProps,
				el('div', { className: 'zola-cta__text' },
					el(RichText, {
						tagName: 'h' + level,
						className: 'zola-cta__heading',
						value: heading,
						allowedFormats: ['core/bold', 'core/italic'],
						placeholder: __('Call-to-action heading\u2026', 'zola'),
						onChange: function (v) { setAttributes({ heading: v }); }
					}),
					el(RichText, {
						tagName: 'p',
						className: 'zola-cta__description',
						value: text,
						placeholder: __('Short supporting text\u2026', 'zola'),
						onChange: function (v) { setAttributes({ text: v }); }
					})
				),
				(primaryText || secondaryText) && el('div', { className: 'zola-cta__actions' },
					primaryText && el('span', { className: 'zola-cta__button zola-cta__button--primary' }, primaryText),
					secondaryText && el('span', { className: 'zola-cta__button zola-cta__button--secondary' }, secondaryText)
				)
			)
		);
	}

	wp.blocks.registerBlockType('zola/call-to-action', { edit: CtaEdit, save: function () { return null; } });

	function CounterEdit(props) {
		const { attributes, setAttributes } = props;
		const { number, prefix, suffix, label, textAlign } = attributes;
		const blockProps = useBlockProps({ className: 'zola-counter zola-counter--align-' + textAlign });
		function field(lbl, val, key) {
			return el(TextControl, {
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true,
				label: lbl,
				value: val,
				onChange: function (v) { const a = {}; a[key] = v; setAttributes(a); }
			});
		}
		return el(
			Fragment,
			null,
			AlignmentControl && el(BlockControls, null, el(AlignmentControl, {
				value: textAlign,
				onChange: function (v) { setAttributes({ textAlign: v || 'center' }); }
			})),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __('Counter', 'zola') },
					field(__('Number', 'zola'), number, 'number'),
					field(__('Prefix', 'zola'), prefix, 'prefix'),
					field(__('Suffix', 'zola'), suffix, 'suffix')
				)
			),
			el(
				'div',
				blockProps,
				el('div', { className: 'zola-counter__value' },
					prefix && el('span', { className: 'zola-counter__prefix' }, prefix),
					el('span', { className: 'zola-counter__number' }, number || '0'),
					suffix && el('span', { className: 'zola-counter__suffix' }, suffix)
				),
				el(RichText, {
					tagName: 'div',
					className: 'zola-counter__label',
					value: label,
					allowedFormats: ['core/bold', 'core/italic'],
					placeholder: __('Label (e.g. Happy clients)', 'zola'),
					onChange: function (v) { setAttributes({ label: v }); }
				})
			)
		);
	}

	wp.blocks.registerBlockType('zola/counter', { edit: CounterEdit, save: function () { return null; } });
})(window.wp);
