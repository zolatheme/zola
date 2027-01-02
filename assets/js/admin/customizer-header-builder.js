(function (wp) {
	'use strict';

	if (!wp || !wp.customize) {
		return;
	}

	const strings = window.ZolaHeaderBuilder || {};
	const moduleNames = strings.modules || {};
	const headerPresets = Array.isArray(strings.headerPresets) ? strings.headerPresets : [];
	const rowNames = strings.rows || {};
	const columnNames = strings.columns || {};
	const moduleOrder = Object.keys(moduleNames);
	const moduleNeeds = strings.moduleNeeds;
	const rowKeys = ['top', 'main', 'bottom'];
	const columnKeys = ['left', 'center', 'right'];
	// The menu place each menu element shows, and the option every other element is set with.
	const menuPlaces = { menu: 'primary', menu_top: 'top_bar', menu_secondary: 'secondary' };
	const moduleControls = {
		logo: 'custom_logo',
		button: 'zola_header_cta_label',
		button_2: 'zola_header_button_2_text',
		social: 'zola_header_social_style',
		account: 'zola_header_account_style',
		cart: 'zola_header_cart_style',
		search: 'zola_header_search_style',
		html_1: 'zola_header_custom_html_1',
		html_2: 'zola_header_custom_html_2',
		html_3: 'zola_header_custom_html_3',
		html_4: 'zola_header_custom_html_4',
		html_5: 'zola_header_custom_html_5'
	};

	/** Whether a layout can hold an element: the mobile menu lists two of the menus itself. */
	function isFor(module, device) {
		return 'desktop' === device || !strings.desktopOnly.includes(module);
	}

	function emptyRows() {
		return {
			top: { left: [], center: [], right: [] },
			main: { left: [], center: [], right: [] },
			bottom: { left: [], center: [], right: [] }
		};
	}

	function emptyLayout() {
		return {
			desktop: { rows: {
				top: { left: [], center: [], right: [] },
				main: { left: ['logo'], center: ['menu'], right: ['button'] },
				bottom: { left: [], center: [], right: [] }
			} },
			mobile: { rows: {
				top: { left: [], center: [], right: [] },
				main: { left: ['logo'], center: [], right: ['menu'] },
				bottom: { left: [], center: [], right: [] }
			} }
		};
	}

	function normalizeLayout(value) {
		let parsed = value;
		if (typeof parsed === 'string') {
			try {
				parsed = JSON.parse(parsed);
			} catch (error) {
				parsed = null;
			}
		}

		const fallback = emptyLayout();
		const legacyRows = parsed && parsed.rows ? parsed.rows : null;
		['desktop', 'mobile'].forEach(function (device) {
			const rows = legacyRows && 'desktop' === device ? legacyRows : (parsed && parsed[device] && parsed[device].rows ? parsed[device].rows : {});
			const used = new Set();
			['top', 'main', 'bottom'].forEach(function (row) {
				['left', 'center', 'right'].forEach(function (column) {
					const items = rows[row] && Array.isArray(rows[row][column]) ? rows[row][column] : fallback[device].rows[row][column];
					fallback[device].rows[row][column] = items.reduce(function (normalizedItems, module) {
						const normalizedModule = 'html' === module ? 'html_1' : module;
						if (!moduleNames[normalizedModule] || used.has(normalizedModule) || !isFor(normalizedModule, device)) {
							return normalizedItems;
						}
						used.add(normalizedModule);
						normalizedItems.push(normalizedModule);
						return normalizedItems;
					}, []);
				});
			});
		});
		return fallback;
	}

	function removeModule(layout, module, device) {
		['top', 'main', 'bottom'].forEach(function (row) {
			['left', 'center', 'right'].forEach(function (column) {
				layout[device].rows[row][column] = layout[device].rows[row][column].filter(function (item) {
					return item !== module;
				});
			});
		});
	}

	/** The row and the position a layout has the logo in; no position without a logo. */
	function findLogo(rows) {
		for (const row of rowKeys) {
			for (const column of columnKeys) {
				if (rows[row][column].includes('logo')) {
					return { row: row, column: column };
				}
			}
		}
		return { row: 'main', column: '' };
	}

	/** Take the logo to another position of its row. What was there goes where the logo was. */
	function moveLogo(layoutSetting, device, column) {
		const layout = normalizeLayout(layoutSetting.get());
		const at = findLogo(layout[device].rows);
		const row = layout[device].rows[at.row];
		if (column === at.column) {
			return;
		}
		if (at.column) {
			row[at.column].splice(row[at.column].indexOf('logo'), 1, ...row[column]);
			row[column] = ['logo'];
		} else {
			row[column].unshift('logo');
		}
		layoutSetting.set(JSON.stringify(layout));
	}

	/** Logo position: shows where the layout has the logo, and moves it there. */
	function setupLogoPosition(control) {
		const fieldset = control.container.find('[data-zola-visual-choice]').get(0);

		function show() {
			const at = findLogo(normalizeLayout(control.setting.get()).desktop.rows);
			fieldset.querySelectorAll('[data-zola-visual-choice-input]').forEach(function (input) {
				input.checked = input.value === at.column;
			});
		}

		fieldset.addEventListener('change', function (event) {
			moveLogo(control.setting, 'desktop', event.target.value);
		});
		control.setting.bind(show);
		show();
		// On phones Center lays the logo over the middle wherever it is, so only the way back has to move it.
		wp.customize('zola_mobile_logo_position', function (setting) {
			setting.bind(function (value) {
				if ('left' === value) {
					moveLogo(control.setting, 'mobile', 'left');
				}
			});
		});
	}

	function createPresetPreview(preset, device) {
		const preview = document.createElement('div');
		preview.className = 'zola-header-preset__preview zola-header-preset__preview--' + device + ' zola-header-preset__preview--' + preset.id;
		preview.setAttribute('aria-hidden', 'true');
		const rows = preset[device] || {};
		const moduleLabels = {
			logo: 'Logo', menu: 'HOME   LINK', button: 'BUTTON 1', button_2: 'BUTTON 2', search: '⌕',
			social: '●  ●  ●', html_1: 'HTML 1', html_2: 'HTML 2',
			html_3: 'HTML 3', html_4: 'HTML 4', html_5: 'HTML 5', account: 'ACCOUNT', cart: 'CART  3'
		};
		['top', 'main', 'bottom'].forEach(function (rowName) {
			const rowData = rows[rowName] || {};
			const modulesInRow = ['left', 'center', 'right'].some(function (column) {
				return Array.isArray(rowData[column]) && rowData[column].length;
			});
			if (!modulesInRow) {
				return;
			}
			const row = document.createElement('div');
			row.className = 'zola-header-preset__row zola-header-preset__row--' + rowName;
			['left', 'center', 'right'].forEach(function (column) {
				const slot = document.createElement('div');
				slot.className = 'zola-header-preset__slot zola-header-preset__slot--' + column;
				(Array.isArray(rowData[column]) ? rowData[column] : []).forEach(function (module) {
					const item = document.createElement('span');
					item.className = 'zola-header-preset__item zola-header-preset__item--' + module;
					item.textContent = moduleLabels[module] || moduleNames[module] || module;
					slot.appendChild(item);
				});
				row.appendChild(slot);
			});
			preview.appendChild(row);
		});
		return preview;
	}

	/** The layout the preview is showing: tablets and phones share one. */
	function builderDevice() {
		return 'desktop' === wp.customize.previewedDevice.get() ? 'desktop' : 'mobile';
	}

	function makeButton(label, className, attributes) {
		const button = document.createElement('button');
		button.type = 'button';
		button.className = className;
		button.textContent = label;
		Object.keys(attributes || {}).forEach(function (key) {
			button.setAttribute(key, attributes[key]);
		});
		return button;
	}

	function setupPresetsControl(control) {
		const root = control.container.find('[data-zola-header-presets-ui]').get(0);
		const layoutSetting = control.setting;
		if (!root || !layoutSetting) {
			return;
		}

		function render() {
			const device = builderDevice();
			const layout = normalizeLayout(layoutSetting.get());
			const gallery = document.createElement('div');
			gallery.className = 'zola-header-presets-control__grid';
			headerPresets.forEach(function (preset) {
				const isActive = JSON.stringify(layout[device].rows) === JSON.stringify(preset[device]);
				const card = makeButton('', 'zola-header-preset-picker' + (isActive ? ' is-active' : ''), { 'data-zola-apply-preset': preset.id });
				card.setAttribute('aria-pressed', String(isActive));
				card.setAttribute('aria-label', preset.title + ': ' + preset.description);
				card.appendChild(createPresetPreview(preset, device));
				gallery.appendChild(card);
			});
			root.replaceChildren(gallery);
		}

		root.addEventListener('click', function (event) {
			const presetButton = event.target.closest('[data-zola-apply-preset]');
			const preset = presetButton && headerPresets.find(function (item) { return item.id === presetButton.dataset.zolaApplyPreset; });
			if (preset) {
				const layout = normalizeLayout(layoutSetting.get());
				layout[builderDevice()].rows = JSON.parse(JSON.stringify(preset[builderDevice()]));
				layoutSetting.set(JSON.stringify(layout));
			}
		});

		layoutSetting.bind(render);
		wp.customize.previewedDevice.bind(render);
		render();
	}

	/** The Header Builder: a strip under the preview, there while the Header panel is open. */
	function setupBuilder(control) {
		const layoutSetting = control.setting;
		if (!layoutSetting) {
			return;
		}

		const closedKey = 'zolaHeaderBuilderClosed';
		const isRtl = 'rtl' === document.documentElement.dir;
		let layout = normalizeLayout(layoutSetting.get());
		let activePosition = { row: 'main', column: 'left' };
		let draggedModule = '';
		let overlay = null;
		let isClosed = '1' === window.localStorage.getItem(closedKey);
		let presetsOpen = false;
		let tutorialOpen = false;

		function save() {
			layoutSetting.set(JSON.stringify(layout));
		}

		function setClosed(closed) {
			isClosed = closed;
			window.localStorage.setItem(closedKey, closed ? '1' : '0');
			render();
			overlay.querySelector(closed ? '[data-zola-open]' : '[data-zola-close]').focus();
		}

		/** Whether an element has nothing to show yet, such as a button without a link. */
		function isEmpty(module) {
			return Boolean(moduleNeeds[module]) && !moduleNeeds[module].some(function (id) {
				const setting = wp.customize(id);
				return setting && setting.get();
			});
		}

		/** Open the option an element is set with. */
		function focusModuleSettings(module) {
			const place = menuPlaces[module];
			const location = place ? wp.customize('nav_menu_locations[' + place + ']') : null;
			const menu = location && location.get() ? wp.customize.section('nav_menu[' + location.get() + ']') : null;
			const target = menu || wp.customize.control(place ? 'nav_menu_locations[' + place + ']' : moduleControls[module]);
			if (target) {
				target.focus();
			}
		}

		function makeToolbar(device) {
			const toolbar = document.createElement('div');
			toolbar.className = 'zola-header-builder__toolbar';
			const titleGroup = document.createElement('div');
			titleGroup.className = 'zola-header-builder__title-group';
			const title = document.createElement('h2');
			title.className = 'zola-header-builder__title';
			title.textContent = strings.builderTitle;
			titleGroup.appendChild(title);
			const selectedPreset = headerPresets.find(function (preset) {
				return JSON.stringify(layout[device].rows) === JSON.stringify(preset[device]);
			});
			const currentLayout = document.createElement('span');
			currentLayout.className = 'zola-header-builder__current-preset';
			currentLayout.textContent = strings.currentLayout + ': ' + (selectedPreset ? selectedPreset.title : strings.customLayout);
			titleGroup.appendChild(currentLayout);
			toolbar.appendChild(titleGroup);

			const deviceTabs = document.createElement('div');
			deviceTabs.className = 'zola-header-builder__devices';
			['desktop', 'mobile'].forEach(function (name) {
				const tab = makeButton(strings.devices[name], 'zola-header-builder__device-button' + (device === name ? ' is-active' : ''), { 'data-zola-device': name });
				tab.setAttribute('aria-pressed', String(device === name));
				deviceTabs.appendChild(tab);
			});
			toolbar.appendChild(deviceTabs);

			const actions = document.createElement('div');
			actions.className = 'zola-header-builder__actions';
			actions.appendChild(makeButton(strings.presetsLabel, 'zola-header-builder__action', { 'data-zola-toggle-presets': '', 'aria-expanded': String(presetsOpen) }));
			actions.appendChild(makeButton(strings.tutorial, 'zola-header-builder__action', { 'data-zola-toggle-tutorial': '', 'aria-expanded': String(tutorialOpen) }));
			actions.appendChild(makeButton(strings.clearLayout, 'zola-header-builder__action', { 'data-zola-clear': '' }));
			actions.appendChild(makeButton('× ' + strings.closeBuilder, 'zola-header-builder__action', { 'data-zola-close': '' }));
			toolbar.appendChild(actions);
			return toolbar;
		}

		function makeGallery(device) {
			const gallery = document.createElement('section');
			gallery.className = 'zola-header-preset-gallery';
			gallery.setAttribute('aria-label', strings.presetsLabel);
			const galleryHeader = document.createElement('div');
			galleryHeader.className = 'zola-header-preset-gallery__header';
			const galleryTitle = document.createElement('h3');
			galleryTitle.textContent = strings.presetsLabel;
			galleryHeader.appendChild(galleryTitle);
			galleryHeader.appendChild(makeButton('×', 'zola-header-preset-gallery__close', { 'data-zola-toggle-presets': '', 'aria-label': strings.closeBuilder }));
			gallery.appendChild(galleryHeader);
			const galleryGrid = document.createElement('div');
			galleryGrid.className = 'zola-header-preset-gallery__grid';
			headerPresets.forEach(function (preset) {
				const card = makeButton('', 'zola-header-preset', { 'data-zola-preset': preset.id, 'aria-label': preset.title + ': ' + preset.description });
				card.appendChild(createPresetPreview(preset, device));
				[['title', preset.title], ['description', preset.description]].forEach(function (part) {
					const line = document.createElement('span');
					line.className = 'zola-header-preset__' + part[0];
					line.textContent = part[1];
					card.appendChild(line);
				});
				galleryGrid.appendChild(card);
			});
			gallery.appendChild(galleryGrid);
			return gallery;
		}

		/** One element in a position: dragged, or moved with the arrow keys. */
		function makeItem(module) {
			const empty = isEmpty(module);
			const item = document.createElement('div');
			item.className = 'zola-header-builder__item' + (empty ? ' is-empty' : '');
			item.draggable = true;
			item.tabIndex = 0;
			item.dataset.zolaItem = module;
			item.title = empty ? strings.showsNothing : strings.moveHint;
			item.setAttribute('role', 'group');
			item.setAttribute('aria-label', moduleNames[module] + '. ' + item.title);
			const label = document.createElement('span');
			label.className = 'zola-header-builder__item-label';
			label.textContent = moduleNames[module];
			item.appendChild(label);
			item.appendChild(makeButton('⚙', 'zola-header-builder__settings', { 'data-zola-settings': module, 'aria-label': strings.settings + ': ' + moduleNames[module], title: strings.settings }));
			item.appendChild(makeButton('×', 'zola-header-builder__remove', { 'data-zola-remove': module, 'aria-label': strings.remove + ' ' + moduleNames[module], title: strings.remove }));
			return item;
		}

		function makeRows(device) {
			const rows = document.createElement('div');
			rows.className = 'zola-header-builder__rows';
			rowKeys.forEach(function (rowName) {
				const row = document.createElement('section');
				row.className = 'zola-header-builder__row';
				const heading = document.createElement('h3');
				heading.className = 'zola-header-builder__row-label';
				heading.textContent = rowNames[rowName];
				row.appendChild(heading);

				const columns = document.createElement('div');
				columns.className = 'zola-header-builder__columns';
				columnKeys.forEach(function (columnName) {
					const slot = document.createElement('div');
					slot.className = 'zola-header-builder__slot';
					slot.dataset.row = rowName;
					slot.dataset.column = columnName;
					slot.setAttribute('role', 'group');
					slot.setAttribute('aria-label', rowNames[rowName] + ' / ' + columnNames[columnName]);
					slot.classList.toggle('is-active', activePosition.row === rowName && activePosition.column === columnName);

					const slotLabel = document.createElement('span');
					slotLabel.className = 'zola-header-builder__slot-label';
					slotLabel.textContent = columnNames[columnName];
					slot.appendChild(slotLabel);

					const items = document.createElement('div');
					items.className = 'zola-header-builder__items';
					layout[device].rows[rowName][columnName].forEach(function (module) {
						items.appendChild(makeItem(module));
					});
					if (!items.firstChild) {
						const empty = document.createElement('span');
						empty.className = 'zola-header-builder__empty';
						empty.textContent = strings.emptySlot;
						items.appendChild(empty);
					}
					slot.appendChild(items);
					columns.appendChild(slot);
				});
				row.appendChild(columns);
				rows.appendChild(row);
			});
			return rows;
		}

		function makeInventory(device) {
			const inventory = document.createElement('div');
			inventory.className = 'zola-header-builder__inventory';
			const inventoryTitle = document.createElement('h3');
			inventoryTitle.className = 'zola-header-builder__inventory-title';
			inventoryTitle.textContent = strings.elements;
			inventory.appendChild(inventoryTitle);
			const available = document.createElement('div');
			available.className = 'zola-header-builder__available';
			const used = JSON.stringify(layout[device].rows);
			moduleOrder.forEach(function (module) {
				if (!used.includes('"' + module + '"') && isFor(module, device)) {
					const button = makeButton('+ ' + moduleNames[module], 'zola-header-builder__available-item', { 'data-zola-add': module });
					button.draggable = true;
					available.appendChild(button);
				}
			});
			if (!available.firstChild) {
				const allAdded = document.createElement('span');
				allAdded.className = 'zola-header-builder__empty-inventory';
				allAdded.textContent = strings.noAvailable;
				available.appendChild(allAdded);
			}
			inventory.appendChild(available);
			return inventory;
		}

		function render() {
			if (!overlay) {
				return;
			}
			const device = builderDevice();
			overlay.classList.toggle('is-closed', isClosed);
			if (isClosed) {
				overlay.replaceChildren(makeButton('▴ ' + strings.builderTitle, 'zola-header-builder__open', { 'data-zola-open': '' }));
				return;
			}
			const scrolled = overlay.querySelector('.zola-header-builder__rows');
			const scrollTop = scrolled ? scrolled.scrollTop : 0;
			overlay.replaceChildren(makeToolbar(device));
			if (presetsOpen) {
				overlay.appendChild(makeGallery(device));
			}
			if (tutorialOpen) {
				const tutorial = document.createElement('p');
				tutorial.className = 'zola-header-builder__tutorial';
				tutorial.textContent = strings.tutorialText;
				overlay.appendChild(tutorial);
			}
			const rows = makeRows(device);
			overlay.appendChild(rows);
			overlay.appendChild(makeInventory(device));
			rows.scrollTop = scrollTop;
		}

		/**
		 * Put an element in a position, taking it from where it was.
		 *
		 * @param {string} module   The element.
		 * @param {string} row      The row it goes to.
		 * @param {string} column   The position in that row.
		 * @param {string} [before] The element it goes before; at the end without one.
		 */
		function place(module, row, column, before) {
			const device = builderDevice();
			if (!moduleNames[module] || !isFor(module, device) || module === before) {
				return;
			}
			removeModule(layout, module, device);
			const modules = layout[device].rows[row][column];
			const at = before ? modules.indexOf(before) : -1;
			modules.splice(at < 0 ? modules.length : at, 0, module);
			activePosition = { row: row, column: column };
			render();
			save();
		}

		function focusItem(module) {
			const item = overlay.querySelector('[data-zola-item="' + module + '"]');
			if (item) {
				item.focus();
			}
		}

		function handleClick(event) {
			const target = function (name) {
				return event.target.closest('[data-zola-' + name + ']');
			};
			if (target('open') || target('close')) {
				setClosed(Boolean(target('close')));
			} else if (target('device')) {
				activePosition = { row: 'main', column: 'left' };
				wp.customize.previewedDevice.set(target('device').dataset.zolaDevice);
			} else if (target('toggle-presets')) {
				presetsOpen = !presetsOpen;
				tutorialOpen = false;
				render();
			} else if (target('toggle-tutorial')) {
				tutorialOpen = !tutorialOpen;
				presetsOpen = false;
				render();
			} else if (target('clear')) {
				if (window.confirm(strings.clearConfirm)) {
					layout[builderDevice()].rows = emptyRows();
					render();
					save();
				}
			} else if (target('preset')) {
				const preset = headerPresets.find(function (item) { return item.id === target('preset').dataset.zolaPreset; });
				layout[builderDevice()].rows = JSON.parse(JSON.stringify(preset[builderDevice()]));
				activePosition = { row: 'main', column: 'left' };
				presetsOpen = false;
				render();
				save();
			} else if (target('settings')) {
				focusModuleSettings(target('settings').dataset.zolaSettings);
			} else if (target('remove')) {
				removeModule(layout, target('remove').dataset.zolaRemove, builderDevice());
				render();
				save();
			} else if (target('add')) {
				const module = target('add').dataset.zolaAdd;
				place(module, activePosition.row, activePosition.column);
				focusItem(module);
			} else {
				const slot = event.target.closest('[data-row][data-column]');
				if (slot) {
					activePosition = { row: slot.dataset.row, column: slot.dataset.column };
					overlay.querySelectorAll('[data-row][data-column]').forEach(function (other) {
						other.classList.toggle('is-active', other === slot);
					});
				}
			}
		}

		/** The arrow keys move the element in focus: along its row, or to the row above or below. */
		function handleKeydown(event) {
			const item = event.target;
			const module = item.dataset ? item.dataset.zolaItem : '';
			if (!module || !['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) {
				return;
			}
			event.preventDefault();
			const slot = item.closest('[data-row][data-column]');
			const modules = layout[builderDevice()].rows[slot.dataset.row][slot.dataset.column];
			const at = modules.indexOf(module);
			const rowAt = rowKeys.indexOf(slot.dataset.row);
			const columnAt = columnKeys.indexOf(slot.dataset.column);
			if ('ArrowUp' === event.key || 'ArrowDown' === event.key) {
				const row = rowKeys[rowAt + ('ArrowUp' === event.key ? -1 : 1)];
				if (row) {
					place(module, row, slot.dataset.column);
				}
			} else {
				const back = ('ArrowLeft' === event.key) !== isRtl;
				if (back && at > 0) {
					place(module, slot.dataset.row, slot.dataset.column, modules[at - 1]);
				} else if (!back && at < modules.length - 1) {
					place(module, slot.dataset.row, slot.dataset.column, modules[at + 2]);
				} else {
					const column = columnKeys[columnAt + (back ? -1 : 1)];
					if (column) {
						place(module, slot.dataset.row, column, back ? undefined : layout[builderDevice()].rows[slot.dataset.row][column][0]);
					}
				}
			}
			focusItem(module);
		}

		/** The element in a position that one dropped here goes before, or null for the end. */
		function dropBefore(slot, event) {
			return Array.from(slot.querySelectorAll('[data-zola-item]')).find(function (item) {
				const box = item.getBoundingClientRect();
				const middle = box.left + box.width / 2;
				return event.clientY < box.top || (event.clientY <= box.bottom && (isRtl ? event.clientX > middle : event.clientX < middle));
			}) || null;
		}

		function markDrop(slot, before) {
			overlay.querySelectorAll('.is-drop-target, .is-drop-before').forEach(function (item) {
				item.classList.remove('is-drop-target', 'is-drop-before');
			});
			if (slot) {
				slot.classList.add('is-drop-target');
			}
			if (before) {
				before.classList.add('is-drop-before');
			}
		}

		function handleDragStart(event) {
			const item = event.target.closest('[data-zola-item], [data-zola-add]');
			if (item) {
				draggedModule = item.dataset.zolaItem || item.dataset.zolaAdd;
				event.dataTransfer.effectAllowed = 'move';
				event.dataTransfer.setData('text/plain', draggedModule);
			}
		}

		function handleDragOver(event) {
			const slot = event.target.closest('[data-row][data-column]');
			if (slot && draggedModule) {
				event.preventDefault();
				markDrop(slot, dropBefore(slot, event));
			}
		}

		function handleDragLeave(event) {
			if (!event.relatedTarget || !event.relatedTarget.closest || !event.relatedTarget.closest('[data-row][data-column]')) {
				markDrop(null);
			}
		}

		function handleDrop(event) {
			const slot = event.target.closest('[data-row][data-column]');
			if (!slot || !draggedModule) {
				return;
			}
			event.preventDefault();
			const before = dropBefore(slot, event);
			place(draggedModule, slot.dataset.row, slot.dataset.column, before ? before.dataset.zolaItem : undefined);
			markDrop(null);
		}

		function handleDragEnd() {
			draggedModule = '';
			markDrop(null);
		}

		/** Whether the Header panel, or one of its sections, is open. */
		function isHeaderOpen() {
			const section = wp.customize.state('expandedSection').get();
			const panel = wp.customize.state('expandedPanel').get();
			return section ? 'zola_header_panel' === section.panel() : Boolean(panel) && 'zola_header_panel' === panel.id;
		}

		function update() {
			const isOpen = isHeaderOpen();
			const section = wp.customize.state('expandedSection').get();
			if (section && 'zola_header_presets' === section.id && isClosed) {
				isClosed = false;
				render();
			}
			if (isOpen === Boolean(overlay)) {
				return;
			}
			document.body.classList.toggle('zola-header-builder-is-open', isOpen);
			if (!isOpen) {
				overlay.remove();
				overlay = null;
				return;
			}
			overlay = document.createElement('section');
			overlay.className = 'zola-header-builder__overlay';
			overlay.setAttribute('aria-label', strings.builderTitle);
			overlay.addEventListener('click', handleClick);
			overlay.addEventListener('keydown', handleKeydown);
			overlay.addEventListener('dragstart', handleDragStart);
			overlay.addEventListener('dragover', handleDragOver);
			overlay.addEventListener('dragleave', handleDragLeave);
			overlay.addEventListener('drop', handleDrop);
			overlay.addEventListener('dragend', handleDragEnd);
			document.body.appendChild(overlay);
			render();
			keepRoom(overlay);
		}

		layoutSetting.bind(function (value) {
			const nextLayout = normalizeLayout(value);
			if (JSON.stringify(nextLayout) !== JSON.stringify(layout)) {
				layout = nextLayout;
				render();
			}
		});
		// An element that had nothing to show may have something now.
		Object.keys(moduleNeeds).forEach(function (module) {
			moduleNeeds[module].forEach(function (id) {
				wp.customize(id, function (setting) {
					setting.bind(function (value, before) {
						if (Boolean(value) !== Boolean(before)) {
							render();
						}
					});
				});
			});
		});
		wp.customize.previewedDevice.bind(render);
		// The section and the panel change one after the other: look once both have.
		['expandedSection', 'expandedPanel'].forEach(function (name) {
			wp.customize.state(name).bind(function () {
				window.requestAnimationFrame(update);
			});
		});
		update();
	}

	function updateBuilderAccent(value) {
		if (typeof value !== 'string') {
			return;
		}

		let hex = value.trim();
		if (/^#[\da-f]{3}$/i.test(hex)) {
			hex = '#' + hex.slice(1).split('').map(function (digit) { return digit + digit; }).join('');
		}
		if (!/^#[\da-f]{6}$/i.test(hex)) {
			return;
		}

		const channels = hex.slice(1).match(/[\da-f]{2}/gi).map(function (channel) {
			return parseInt(channel, 16) / 255;
		});
		const linearChannels = channels.map(function (channel) {
			return channel <= 0.04045 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4);
		});
		const luminance = (0.2126 * linearChannels[0]) + (0.7152 * linearChannels[1]) + (0.0722 * linearChannels[2]);
		const root = document.documentElement;

		root.style.setProperty('--zola-builder-accent', hex);
		root.style.setProperty('--zola-builder-accent-rgb', channels.map(function (channel) {
			return Math.round(channel * 255);
		}).join(', '));
		root.style.setProperty('--zola-builder-accent-contrast', luminance > 0.179 ? '#1d2327' : '#fff');
	}

	function setupHeaderVisualChoices() {
		wp.customize.control.each(function (control) {
			const container = control.container && control.container[0];
			const fieldset = container ? container.querySelector('[data-zola-visual-choice]') : null;
			const setting = control.setting;
			if (!fieldset || !setting || 'zola_logo_position_control' === control.id) {
				return;
			}

			function syncChoice(value) {
				if (fieldset.classList.contains('zola-header-visual-choice--text-color') && 'auto' === value) {
					value = 'dark';
				}
				fieldset.querySelectorAll('[data-zola-visual-choice-input]').forEach(function (input) {
					input.checked = input.value === value;
				});
			}

			fieldset.addEventListener('change', function (event) {
				if (event.target && event.target.matches('[data-zola-visual-choice-input]')) {
					setting.set(event.target.value);
				}
			});
			setting.bind(syncChoice);
			syncChoice(setting.get());
		});
	}

	function setupHeaderRangeOutputs() {
		[
			'zola_header_height',
			'zola_header_nav_height',
			'zola_header_nav_push',
			'zola_transparent_header_height',
			'zola_top_bar_height',
			'zola_top_bar_nav_height',
			'zola_header_bottom_height',
			'zola_header_bottom_nav_height',
			'zola_mobile_header_height',
			'zola_sticky_header_height',
			'zola_sticky_logo_padding',
			'zola_sticky_nav_height',
			'zola_dropdown_content_size',
			'zola_logo_container_width',
			'zola_logo_padding',
			'zola_typography_base_font_size',
			'zola_typography_mobile_base_font_size',
			'zola_header_button_1_depth',
			'zola_header_button_1_depth_hover',
			'zola_header_button_2_depth',
			'zola_header_button_2_depth_hover'
		].forEach(function (settingId) {
			const control = wp.customize.control(settingId);
			const container = control && control.container ? control.container[0] : null;
			const input = container ? container.querySelector('input[type="range"]') : null;
			if (!input) {
				return;
			}

			const outputGroup = document.createElement('span');
			outputGroup.className = 'zola-header-range-value-group';
			const output = document.createElement('output');
			output.className = 'zola-header-range-value';
			output.setAttribute('aria-live', 'off');
			outputGroup.appendChild(output);
			input.insertAdjacentElement('afterend', outputGroup);
			if (container && typeof input.dataset.default !== 'undefined' && !container.querySelector('.zola-header-range-reset')) {
				const title = container.querySelector('.customize-control-title');
				const reset = document.createElement('button');
				reset.type = 'button';
				reset.className = 'zola-header-range-reset';
				reset.setAttribute('aria-label', strings.resetRange + ': ' + (title ? title.textContent.trim() : settingId));
				reset.title = reset.getAttribute('aria-label');
				const icon = document.createElement('span');
				icon.className = 'dashicons dashicons-image-rotate';
				icon.setAttribute('aria-hidden', 'true');
				reset.appendChild(icon);
				outputGroup.insertBefore(reset, output);
				reset.addEventListener('click', function () {
					const defaultValue = input.dataset.default;
					input.value = defaultValue;
					if (control.setting) {
						control.setting.set(defaultValue);
					}
					input.dispatchEvent(new Event('input', { bubbles: true }));
				});
			}

			function updateValue(value) {
				output.value = String(value);
				output.textContent = String(value);
				if (String(input.value) !== String(value)) {
					input.value = value;
				}
			}

			input.addEventListener('input', function () { updateValue(input.value); });
			if (control.setting) {
				control.setting.bind(updateValue);
				updateValue(control.setting.get());
			} else {
				updateValue(input.value);
			}
		});
	}

	function setupMobileMenuElementsControl(control) {
		const container = control && control.container ? control.container[0] : null;
		const fieldset = container ? container.querySelector('[data-zola-mobile-menu-elements]') : null;
		const list = fieldset ? fieldset.querySelector('.zola-mobile-menu-elements__list') : null;
		if (!fieldset || !list || !control.setting) {
			return;
		}

		const items = new Map();
		list.querySelectorAll('[data-zola-mobile-element]').forEach(function (item) {
			items.set(item.dataset.zolaMobileElement, item);
		});
		let draggedElement = null;
		const labels = strings.mobileMenu;

		/** Shows an element as listed in the menu or left out of it. */
		function setVisible(item, isVisible) {
			const button = item.querySelector('[data-zola-mobile-visibility]');
			item.classList.toggle('is-visible', isVisible);
			item.classList.toggle('is-hidden', !isVisible);
			button.textContent = isVisible ? labels.shown : labels.hidden;
			button.setAttribute('aria-pressed', String(isVisible));
			button.setAttribute('aria-label', (isVisible ? labels.hide : labels.show).replace('%s', item.querySelector('.zola-mobile-menu-elements__name').textContent));
		}

		function normalize(value) {
			const available = Array.from(items.keys());
			const order = [];
			if (value && Array.isArray(value.order)) {
				value.order.forEach(function (id) {
					if (items.has(id) && !order.includes(id)) {
						order.push(id);
					}
				});
			}
			available.forEach(function (id) {
				if (!order.includes(id)) {
					order.push(id);
				}
			});
			const visible = {};
			available.forEach(function (id) {
				const button = items.get(id).querySelector('[data-zola-mobile-visibility]');
				const defaultValue = button ? 'true' === button.getAttribute('aria-pressed') : false;
				visible[id] = value && value.visible && Object.prototype.hasOwnProperty.call(value.visible, id)
					? Boolean(value.visible[id])
					: defaultValue;
			});
			return { order: order, visible: visible };
		}

		function render(value) {
			const state = normalize(value);
			state.order.forEach(function (id) {
				setVisible(items.get(id), state.visible[id]);
				list.appendChild(items.get(id));
			});
		}

		function save() {
			const order = Array.from(list.querySelectorAll('[data-zola-mobile-element]')).map(function (item) {
				return item.dataset.zolaMobileElement;
			});
			const visible = {};
			items.forEach(function (item, id) {
				const button = item.querySelector('[data-zola-mobile-visibility]');
				visible[id] = Boolean(button && 'true' === button.getAttribute('aria-pressed'));
			});
			control.setting.set({ order: order, visible: visible });
		}

		fieldset.addEventListener('click', function (event) {
			const button = event.target.closest('[data-zola-mobile-visibility]');
			if (!button) {
				return;
			}
			setVisible(button.closest('[data-zola-mobile-element]'), 'true' !== button.getAttribute('aria-pressed'));
			save();
		});

		list.addEventListener('dragstart', function (event) {
			draggedElement = event.target.closest('[data-zola-mobile-element]');
			if (draggedElement && event.dataTransfer) {
				event.dataTransfer.effectAllowed = 'move';
				event.dataTransfer.setData('text/plain', draggedElement.dataset.zolaMobileElement);
			}
		});
		list.addEventListener('dragover', function (event) {
			const target = event.target.closest('[data-zola-mobile-element]');
			if (!draggedElement || !target || target === draggedElement) {
				return;
			}
			event.preventDefault();
			const bounds = target.getBoundingClientRect();
			list.insertBefore(draggedElement, event.clientY < bounds.top + bounds.height / 2 ? target : target.nextSibling);
		});
		list.addEventListener('drop', function (event) {
			if (draggedElement) {
				event.preventDefault();
				save();
			}
			draggedElement = null;
		});
		list.addEventListener('dragend', function () {
			draggedElement = null;
		});
		list.addEventListener('keydown', function (event) {
			if (!['ArrowUp', 'ArrowDown'].includes(event.key) || event.target.matches('[data-zola-mobile-visibility]')) {
				return;
			}
			const item = event.target.closest('[data-zola-mobile-element]');
			if (!item) {
				return;
			}
			event.preventDefault();
			if ('ArrowUp' === event.key && item.previousElementSibling) {
				list.insertBefore(item, item.previousElementSibling);
			} else if ('ArrowDown' === event.key && item.nextElementSibling) {
				list.insertBefore(item.nextElementSibling, item);
			}
			save();
			item.focus();
		});

		control.setting.bind(render);
		render(control.setting.get());
	}

	function updateBuilderOverlayOffset() {
		const controls = document.getElementById('customize-controls');
		const preview = document.getElementById('customize-preview');
		let sidebarWidth = 0;

		if (controls && preview) {
			const previewStyle = window.getComputedStyle(preview);
			const previewWidth = preview.getBoundingClientRect().width;
			if ('none' !== previewStyle.display && 'hidden' !== previewStyle.visibility && previewWidth > 0) {
				sidebarWidth = controls.getBoundingClientRect().width;
			}
		}

		document.documentElement.style.setProperty('--zola-builder-sidebar-width', Math.max(0, Math.ceil(sidebarWidth)) + 'px');
	}

	/** End the preview above the Header Builder, so it covers nothing of the page. */
	function keepRoom(overlay) {
		new window.ResizeObserver(function () {
			document.documentElement.style.setProperty('--zola-header-builder-height', overlay.offsetHeight + 'px');
		}).observe(overlay);
	}

	function observeBuilderOverlayOffset() {
		updateBuilderOverlayOffset();
		window.addEventListener('resize', updateBuilderOverlayOffset);

		if ('function' === typeof window.ResizeObserver) {
			const observer = new window.ResizeObserver(updateBuilderOverlayOffset);
			['customize-controls', 'customize-preview'].forEach(function (id) {
				const element = document.getElementById(id);
				if (element) {
					observer.observe(element);
				}
			});
		}
	}

	wp.customize.bind('ready', function () {
		observeBuilderOverlayOffset();
		setupHeaderVisualChoices();
		setupHeaderRangeOutputs();

		const accentSetting = wp.customize('zola_accent_color');
		if (accentSetting) {
			updateBuilderAccent(accentSetting.get());
			accentSetting.bind(updateBuilderAccent);
		}

		const presetsControl = wp.customize.control('zola_header_presets_control');
		if (presetsControl) {
			setupPresetsControl(presetsControl);
			setupBuilder(presetsControl);
		}
		const logoPositionControl = wp.customize.control('zola_logo_position_control');
		if (logoPositionControl) {
			setupLogoPosition(logoPositionControl);
		}
		const mobileMenuElementsControl = wp.customize.control('zola_mobile_menu_elements_control');
		if (mobileMenuElementsControl) {
			setupMobileMenuElementsControl(mobileMenuElementsControl);
		}
	});
}(window.wp));
