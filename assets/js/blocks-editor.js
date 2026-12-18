/**
 * Editor controls for the theme's Section block. Markup on the site comes from blocks/section/render.php.
 * Icon Box, Testimonial, Counter and Call to Action are Zola Builder elements.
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
		useBlockProps,
		useInnerBlocksProps,
		useSettings
	} = wp.blockEditor;
	const { BaseControl, Button, ColorPalette, FocalPointPicker, PanelBody, RangeControl, SelectControl } = wp.components;
	const BoxControl = wp.components.BoxControl || wp.components.__experimentalBoxControl;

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
})(window.wp);
