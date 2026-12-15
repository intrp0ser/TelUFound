const onReady = (callback) => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', callback, { once: true });
    } else {
        callback();
    }
};

onReady(() => {
    initTheme();
    initMenus();
    initDropdowns();
    initGalleries();
    initPasswordToggles();
    initAlerts();
    initConfirmations();
    initItemForms();
    initRedactionEditors();
});

function initTheme() {
    const root = document.documentElement;
    const buttons = document.querySelectorAll('[data-theme-toggle]');

    const sync = () => {
        const isDark = root.classList.contains('dark');
        const meta = document.getElementById('theme-color');

        buttons.forEach((button) => {
            button.setAttribute('aria-pressed', String(isDark));
            button.setAttribute('aria-label', isDark ? button.dataset.labelLight : button.dataset.labelDark);
        });

        if (meta) {
            meta.setAttribute('content', isDark ? '#161513' : '#f7f4ee');
        }
    };

    sync();

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const isDark = !root.classList.contains('dark');
            root.classList.toggle('dark', isDark);
            root.dataset.theme = isDark ? 'dark' : 'light';

            try {
                window.localStorage.setItem('theme', isDark ? 'dark' : 'light');
            } catch {
            }

            document.cookie = `theme=${isDark ? 'dark' : 'light'}; path=/; max-age=31536000; samesite=lax`;
            sync();
        });
    });
}

function initMenus() {
    document.querySelectorAll('[data-menu-toggle]').forEach((button) => {
        const panel = document.getElementById(button.getAttribute('aria-controls'));
        if (!panel) {
            return;
        }

        const close = () => {
            button.setAttribute('aria-expanded', 'false');
            panel.classList.add('hidden');
        };

        button.addEventListener('click', () => {
            const isOpen = button.getAttribute('aria-expanded') === 'true';
            button.setAttribute('aria-expanded', String(!isOpen));
            panel.classList.toggle('hidden', isOpen);
        });

        panel.querySelectorAll('a').forEach((link) => link.addEventListener('click', close));

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
                close();
                button.focus();
            }
        });
    });
}

function initDropdowns() {
    document.querySelectorAll('[data-dropdown]').forEach((wrapper) => {
        const toggle = wrapper.querySelector('[data-dropdown-toggle]');
        const panel = wrapper.querySelector('[data-dropdown-panel]');
        if (!toggle || !panel) {
            return;
        }

        const close = () => {
            toggle.setAttribute('aria-expanded', 'false');
            panel.classList.add('hidden');
        };

        toggle.addEventListener('click', () => {
            const isOpen = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!isOpen));
            panel.classList.toggle('hidden', isOpen);
        });

        document.addEventListener('click', (event) => {
            if (!wrapper.contains(event.target)) {
                close();
            }
        });

        wrapper.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                close();
                toggle.focus();
            }
        });
    });
}

function initGalleries() {
    document.querySelectorAll('[data-gallery]').forEach((gallery) => {
        const main = gallery.querySelector('[data-gallery-main]');
        const thumbs = gallery.querySelectorAll('[data-gallery-thumb]');
        if (!main || thumbs.length === 0) {
            return;
        }

        const select = (thumb) => {
            main.src = thumb.dataset.src;
            main.alt = thumb.dataset.alt || main.alt;

            thumbs.forEach((item) => {
                item.classList.remove('ring-2', 'ring-brand-600');
                item.setAttribute('aria-current', 'false');
            });

            thumb.classList.add('ring-2', 'ring-brand-600');
            thumb.setAttribute('aria-current', 'true');
        };

        thumbs.forEach((thumb) => thumb.addEventListener('click', () => select(thumb)));
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.dataset.passwordToggle);
        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.textContent = reveal ? 'Sembunyikan' : 'Tampilkan';
            button.setAttribute('aria-pressed', String(reveal));
        });
    });
}

function initAlerts() {
    document.querySelectorAll('[data-dismiss]').forEach((button) => {
        button.addEventListener('click', () => {
            button.closest('[data-alert]')?.remove();
        });
    });
}

function initConfirmations() {
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const message = event.submitter?.dataset.confirm || form.dataset.confirm;
        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });
}

function initItemForms() {
    document.querySelectorAll('[data-item-form]').forEach((form) => {
        const radios = form.querySelectorAll('input[name="type"]');
        const foundFields = form.querySelector('[data-found-fields]');
        const foundRequired = form.querySelectorAll('[data-required-when-found]');
        const title = document.querySelector('[data-type-title]');
        const description = document.querySelector('[data-type-description]');

        if (!foundFields || radios.length === 0) {
            return;
        }

        const sync = () => {
            const selected = form.querySelector('input[name="type"]:checked');
            const isFound = selected?.value === 'temuan';

            foundFields.classList.toggle('hidden', !isFound);
            foundRequired.forEach((field) => {
                field.required = isFound;
            });

            form.dataset.type = selected?.value ?? '';

            if (title) {
                title.textContent = isFound ? title.dataset.titleFound : title.dataset.titleLost;
            }

            if (description) {
                description.textContent = isFound ? description.dataset.descriptionFound : description.dataset.descriptionLost;
            }

            document.title = `${title?.textContent ?? 'Lapor'} · TelUFound`;
        };

        radios.forEach((radio) => radio.addEventListener('change', sync));
        sync();
    });
}

function initRedactionEditors() {
    document.querySelectorAll('[data-redaction-editor]').forEach((root) => {
        const input = root.querySelector('[data-image-input]');
        const previews = root.querySelector('[data-image-previews]');
        const hiddenInputs = root.querySelector('[data-redactions]');
        const errorBox = root.querySelector('[data-redaction-error]');
        if (!input || !previews || !hiddenInputs) {
            return;
        }

        const maxFiles = Number(root.dataset.maxFiles || 3);
        const maxBytes = Number(root.dataset.maxBytes || 5 * 1024 * 1024);
        const requiresRedaction = root.dataset.requireRedaction === 'true';
        const images = [];
        const labels = {
            photo: root.dataset.labelPhoto || 'Foto',
            noArea: root.dataset.labelNoArea || 'Belum ada area sensor.',
            remove: root.dataset.labelRemove || 'Hapus',
            full: root.dataset.labelFull || 'Sensor seluruh foto',
            clear: root.dataset.labelClear || 'Hapus area',
            help: root.dataset.labelHelp || 'Tarik kotak pada nama, NIM, nomor kartu, atau wajah yang ingin disensor.',
            limit: root.dataset.labelLimit || 'Pilih maksimal {count} foto.',
            invalid: root.dataset.labelInvalid || 'Setiap foto harus JPEG, PNG, atau WebP dengan ukuran maksimal 5 MB.',
            required: root.dataset.labelRequired || 'Setiap foto kartu identitas wajib memiliki minimal satu area sensor sebelum dikirim.',
            imageError: root.dataset.labelImageError || 'Foto tidak dapat dibaca. Gunakan JPEG, PNG, atau WebP.',
        };

        const showError = (message) => {
            if (!errorBox) {
                return;
            }

            errorBox.textContent = message;
            errorBox.classList.toggle('hidden', message === '');
        };

        const clear = () => {
            images.forEach((image) => URL.revokeObjectURL(image.url));
            images.length = 0;
            previews.replaceChildren();
            hiddenInputs.replaceChildren();
            showError('');
        };

        const syncHiddenInputs = () => {
            hiddenInputs.replaceChildren();

            images.forEach((image, imageIndex) => {
                image.boxes.forEach((box, boxIndex) => {
                    Object.entries(box).forEach(([key, value]) => {
                        const field = document.createElement('input');
                        field.type = 'hidden';
                        field.name = `redactions[${imageIndex}][${boxIndex}][${key}]`;
                        field.value = String(Math.round(value));
                        hiddenInputs.appendChild(field);
                    });
                });
            });
        };

        const draw = (image, previewBox = null) => {
            const { canvas, context, naturalWidth, naturalHeight } = image;
            const scaleX = canvas.width / naturalWidth;
            const scaleY = canvas.height / naturalHeight;

            context.clearRect(0, 0, canvas.width, canvas.height);
            context.drawImage(image.element, 0, 0, canvas.width, canvas.height);

            const boxes = previewBox ? [...image.boxes, previewBox] : image.boxes;

            boxes.forEach((box) => {
                const x = box.x * scaleX;
                const y = box.y * scaleY;
                const width = box.width * scaleX;
                const height = box.height * scaleY;

                context.fillStyle = 'rgba(237, 27, 40, 0.34)';
                context.fillRect(x, y, width, height);
                context.strokeStyle = 'rgba(255, 255, 255, 0.95)';
                context.lineWidth = 1;
                context.setLineDash([4, 3]);
                context.strokeRect(x, y, width, height);
                context.setLineDash([]);
            });
        };

        const renderList = (image) => {
            const list = image.list;
            list.replaceChildren();

            if (image.boxes.length === 0) {
                const empty = document.createElement('li');
                empty.textContent = labels.noArea;
                list.appendChild(empty);
                return;
            }

            image.boxes.forEach((box, index) => {
                const item = document.createElement('li');
                item.className = 'flex items-center justify-between gap-2';

                const label = document.createElement('span');
                label.textContent = `Area ${index + 1}: ${Math.round(box.width)} x ${Math.round(box.height)} px`;

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'font-medium text-accent underline underline-offset-2';
                remove.textContent = labels.remove;
                remove.addEventListener('click', () => {
                    image.boxes.splice(index, 1);
                    draw(image);
                    renderList(image);
                    syncHiddenInputs();
                });

                item.append(label, remove);
                list.appendChild(item);
            });
        };

        const createPreview = (file, index) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'rounded-lg border border-line bg-raised/50 p-3';

            const heading = document.createElement('div');
            heading.className = 'flex flex-wrap items-center justify-between gap-2';

            const title = document.createElement('p');
            title.className = 'text-sm font-medium';
            title.textContent = `${labels.photo} ${index + 1}`;

            const name = document.createElement('span');
            name.className = 'max-w-full truncate text-xs text-faint';
            name.textContent = file.name;

            heading.append(title, name);

            const canvas = document.createElement('canvas');
            canvas.className = 'redaction-canvas mt-2 w-full rounded border border-line bg-raised';

            const help = document.createElement('p');
            help.className = 'hint';
            help.textContent = labels.help;

            const actions = document.createElement('div');
            actions.className = 'mt-2 flex flex-wrap gap-2';

            const fullButton = document.createElement('button');
            fullButton.type = 'button';
            fullButton.className = 'btn-secondary';
            fullButton.textContent = labels.full;

            const clearButton = document.createElement('button');
            clearButton.type = 'button';
            clearButton.className = 'btn-secondary';
            clearButton.textContent = labels.clear;

            actions.append(fullButton, clearButton);

            const list = document.createElement('ul');
            list.className = 'mt-2 space-y-1 text-xs text-faint';

            wrapper.append(heading, canvas, help, actions, list);
            previews.appendChild(wrapper);

            const image = {
                file,
                url: URL.createObjectURL(file),
                element: new Image(),
                canvas,
                context: canvas.getContext('2d'),
                boxes: [],
                naturalWidth: 1,
                naturalHeight: 1,
                list,
            };

            images.push(image);

            image.element.onload = () => {
                image.naturalWidth = image.element.naturalWidth;
                image.naturalHeight = image.element.naturalHeight;
                const displayWidth = Math.min(900, image.naturalWidth);
                const ratio = displayWidth / image.naturalWidth;
                canvas.width = displayWidth;
                canvas.height = Math.round(image.naturalHeight * ratio);
                draw(image);
                renderList(image);
            };

            image.element.onerror = () => {
                showError(labels.imageError);
            };

            image.element.src = image.url;

            let start = null;
            let current = null;

            const position = (event) => {
                const rect = canvas.getBoundingClientRect();
                return {
                    x: Math.max(0, Math.min(canvas.width, ((event.clientX - rect.left) / rect.width) * canvas.width)),
                    y: Math.max(0, Math.min(canvas.height, ((event.clientY - rect.top) / rect.height) * canvas.height)),
                };
            };

            const normalize = (from, to) => ({
                x: Math.min(from.x, to.x),
                y: Math.min(from.y, to.y),
                width: Math.abs(to.x - from.x),
                height: Math.abs(to.y - from.y),
            });

            canvas.addEventListener('pointerdown', (event) => {
                if (event.button !== 0) {
                    return;
                }

                event.preventDefault();

                if (canvas.setPointerCapture) {
                    try {
                        canvas.setPointerCapture(event.pointerId);
                    } catch {
                        start = position(event);
                    }
                }

                start = position(event);
                current = start;
            });

            canvas.addEventListener('pointermove', (event) => {
                if (!start) {
                    return;
                }

                event.preventDefault();
                current = position(event);
                const preview = normalize(start, current);
                draw(image, {
                    x: preview.x * (image.naturalWidth / canvas.width),
                    y: preview.y * (image.naturalHeight / canvas.height),
                    width: preview.width * (image.naturalWidth / canvas.width),
                    height: preview.height * (image.naturalHeight / canvas.height),
                });
            });

            const finishBox = (event) => {
                if (!start) {
                    return;
                }

                current = position(event);
                const preview = normalize(start, current);
                start = null;

                if (preview.width < 8 || preview.height < 8) {
                    draw(image);
                    return;
                }

                image.boxes.push({
                    x: preview.x * (image.naturalWidth / canvas.width),
                    y: preview.y * (image.naturalHeight / canvas.height),
                    width: preview.width * (image.naturalWidth / canvas.width),
                    height: preview.height * (image.naturalHeight / canvas.height),
                });

                draw(image);
                renderList(image);
                syncHiddenInputs();
            };

            canvas.addEventListener('pointerup', finishBox);
            window.addEventListener('pointerup', finishBox);

            canvas.addEventListener('pointercancel', () => {
                start = null;
                draw(image);
            });

            window.addEventListener('pointercancel', () => {
                start = null;
                draw(image);
            });

            fullButton.addEventListener('click', () => {
                image.boxes = [{
                    x: 0,
                    y: 0,
                    width: image.naturalWidth,
                    height: image.naturalHeight,
                }];
                draw(image);
                renderList(image);
                syncHiddenInputs();
            });

            clearButton.addEventListener('click', () => {
                image.boxes = [];
                draw(image);
                renderList(image);
                syncHiddenInputs();
            });
        };

        input.addEventListener('change', () => {
            clear();

            const files = Array.from(input.files || []);

            if (files.length === 0) {
                return;
            }

            if (files.length > maxFiles) {
                input.value = '';
                showError(labels.limit.replace('{count}', String(maxFiles)));
                return;
            }

            const invalid = files.find((file) => !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > maxBytes);

            if (invalid) {
                input.value = '';
                showError(labels.invalid);
                return;
            }

            files.forEach(createPreview);
        });

        const form = root.closest('form');
        const category = form?.querySelector('[data-category-select]');
        const warning = form?.querySelector('[data-identity-warning]');

        const syncWarning = () => {
            warning?.classList.toggle('hidden', category?.value !== 'kartu_identitas');
        };

        category?.addEventListener('change', syncWarning);
        syncWarning();

        form?.addEventListener('submit', (event) => {
            if (!requiresRedaction || category?.value !== 'kartu_identitas') {
                return;
            }

            if (!input.files || input.files.length === 0) {
                return;
            }

            if (!images.some((image) => image.boxes.length === 0)) {
                return;
            }

            event.preventDefault();
            showError(labels.required);
            root.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });
}
