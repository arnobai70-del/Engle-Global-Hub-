/* Admin panel behaviour shared by every page. No dependencies. */
(function () {
    'use strict';

    // Menu: remember which sections this person left open. The current section is always open.
    const nav = document.querySelector('[data-admin-nav]');
    if (nav) {
        const storageKey = 'egh-admin-menu-' + nav.getAttribute('data-admin-nav');
        const groups = Array.from(nav.querySelectorAll('[data-section]'));
        const read = function () {
            try {
                const saved = JSON.parse(window.localStorage.getItem(storageKey) || '[]');
                return Array.isArray(saved) ? saved : [];
            } catch (error) {
                return [];
            }
        };
        const open = read();
        groups.forEach(function (group) {
            if (open.includes(group.dataset.section)) {
                group.open = true;
            }
            // Only a person's own click is remembered, not the section opened for the current page.
            group.querySelector('summary').addEventListener('click', function () {
                window.setTimeout(function () {
                    const others = read().filter(function (section) {
                        return section !== group.dataset.section;
                    });
                    try {
                        window.localStorage.setItem(storageKey, JSON.stringify(group.open ? others.concat(group.dataset.section) : others));
                    } catch (error) {
                        // Private browsing: the menu still works, it only forgets.
                    }
                });
            });
        });
        const current = nav.querySelector('[aria-current="page"]');
        const sidebar = nav.closest('.admin-sidebar');
        if (current && sidebar && current.offsetTop > sidebar.clientHeight - 80) {
            sidebar.scrollTop = current.offsetTop - sidebar.clientHeight / 2;
        }
    }

    // Quick search over the pages and actions the server put in the page.
    const find = document.querySelector('[data-admin-find]');
    if (find) {
        const input = find.querySelector('input');
        const list = find.querySelector('ul');
        const empty = find.querySelector('.admin-find-empty');
        const clean = function (text) {
            return text.toLowerCase().normalize('NFC');
        };
        const entries = JSON.parse(find.querySelector('[data-admin-find-entries]').textContent).map(function (entry) {
            entry.name = clean(entry.label + ' ' + entry.other);
            entry.haystack = clean([entry.label, entry.other, entry.group, entry.words].join(' '));
            return entry;
        });
        let selected = -1;

        const close = function () {
            list.hidden = true;
            empty.hidden = true;
            empty.textContent = '';
            selected = -1;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
        };
        const select = function (index) {
            const rows = Array.from(list.children);
            selected = (index + rows.length) % rows.length;
            rows.forEach(function (row, position) {
                row.setAttribute('aria-selected', position === selected ? 'true' : 'false');
            });
            input.setAttribute('aria-activedescendant', rows[selected].id);
            rows[selected].scrollIntoView({ block: 'nearest' });
        };
        const show = function () {
            const words = clean(input.value).split(/\s+/).filter(Boolean);
            if (words.length === 0) {
                close();
                return;
            }
            const matches = entries.filter(function (entry) {
                return words.every(function (word) {
                    return entry.haystack.includes(word);
                });
            }).sort(function (a, b) {
                return Number(b.name.includes(words[0])) - Number(a.name.includes(words[0]));
            }).slice(0, 12);

            list.replaceChildren.apply(list, matches.map(function (entry, index) {
                const row = document.createElement('li');
                const note = document.createElement('small');
                row.id = 'adminFind' + index;
                row.setAttribute('role', 'option');
                row.dataset.url = entry.url;
                row.textContent = entry.label;
                note.textContent = entry.group + ' · ' + entry.other;
                row.append(note);
                return row;
            }));
            list.hidden = matches.length === 0;
            empty.hidden = matches.length > 0;
            empty.textContent = matches.length > 0 ? '' : empty.dataset.text;
            input.setAttribute('aria-expanded', matches.length > 0 ? 'true' : 'false');
            if (matches.length > 0) {
                select(0);
            }
        };

        input.addEventListener('input', show);
        input.addEventListener('focus', show);
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                close();
            } else if (!list.hidden && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
                event.preventDefault();
                select(selected + (event.key === 'ArrowDown' ? 1 : -1));
            } else if (event.key === 'Enter' && !list.hidden && selected >= 0) {
                event.preventDefault();
                window.location.href = list.children[selected].dataset.url;
            }
        });
        list.addEventListener('mousedown', function (event) {
            const row = event.target.closest('li');
            if (row) {
                event.preventDefault();
                window.location.href = row.dataset.url;
            }
        });
        input.addEventListener('blur', close);
    }

    // A link to a closed section (page#section) opens it.
    const openTarget = function () {
        const target = window.location.hash.length > 1 && document.getElementById(window.location.hash.slice(1));
        if (target && target.tagName === 'DETAILS') {
            target.open = true;
            target.scrollIntoView();
        }
    };
    openTarget();
    window.addEventListener('hashchange', openTarget);

    // Forms: warn before leaving with unsaved changes, and show where an error is.
    let leaving = false;
    const forms = Array.from(document.querySelectorAll('[data-admin-form]'));
    const markDirty = function (form) {
        form.setAttribute('data-dirty', '');
        const note = form.querySelector('[data-unsaved-note]');
        if (note) {
            note.textContent = form.dataset.unsaved;
        }
    };
    forms.forEach(function (form) {
        if (form.hasAttribute('data-dirty')) {
            markDirty(form);
        }
        ['input', 'change'].forEach(function (name) {
            form.addEventListener(name, function () {
                markDirty(form);
            });
        });
        // A required field in a closed group could not be shown by the browser, so open the group.
        form.addEventListener('invalid', function (event) {
            let group = event.target.closest('details');
            while (group) {
                group.open = true;
                group = group.parentElement.closest('details');
            }
        }, true);
    });
    document.addEventListener('submit', function (event) {
        if (!event.defaultPrevented) {
            leaving = true;
        }
    });
    window.addEventListener('pageshow', function () {
        leaving = false;
    });
    window.addEventListener('beforeunload', function (event) {
        if (!leaving && forms.some(function (form) {
            return form.hasAttribute('data-dirty');
        })) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
    const problem = document.querySelector('[data-form-errors]');
    if (problem) {
        problem.focus();
    }

    // Fields that belong to one choice only, e.g. <div data-show-for="faq" data-show-field="type">.
    document.querySelectorAll('[data-show-field]').forEach(function (part) {
        const form = part.closest('form');
        const field = form && form.elements[part.dataset.showField];
        if (!field) {
            return;
        }
        const update = function () {
            const visible = part.dataset.showFor.split(' ').includes(field.value);
            part.hidden = !visible;
            part.querySelectorAll('input, select, textarea').forEach(function (input) {
                input.disabled = !visible;
            });
        };
        field.addEventListener('change', update);
        update();
    });

    // Photo fields: preview an upload, or choose from the media library in a dialog.
    let picker = null;
    const openPicker = function (button, choose) {
        if (picker) {
            picker.remove();
        }
        picker = document.createElement('dialog');
        picker.className = 'admin-picker';
        picker.setAttribute('aria-label', button.dataset.title);
        const head = document.createElement('div');
        const search = document.createElement('input');
        const close = document.createElement('button');
        const grid = document.createElement('div');
        const empty = document.createElement('p');
        search.type = 'search';
        search.placeholder = button.dataset.search;
        search.setAttribute('aria-label', button.dataset.search);
        close.type = 'button';
        close.className = 'egh-button secondary';
        close.textContent = button.dataset.close;
        close.addEventListener('click', function () {
            picker.close();
        });
        empty.textContent = button.dataset.empty;
        empty.hidden = true;
        empty.setAttribute('role', 'status');
        head.className = 'admin-picker-head';
        grid.className = 'admin-picker-grid';
        head.append(search, close);
        picker.append(head, grid, empty);
        document.body.append(picker);

        let request = 0;
        const load = function () {
            const mine = ++request;
            const url = new URL(button.dataset.url, window.location.origin);
            url.searchParams.set('search', search.value);
            window.fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (response) {
                if (!response.ok) {
                    throw new Error('The photos could not be loaded.');
                }
                return response.json();
            }).then(function (data) {
                if (mine !== request) {
                    return;
                }
                grid.replaceChildren.apply(grid, data.photos.map(function (photo) {
                    const item = document.createElement('button');
                    const image = document.createElement('img');
                    const name = document.createElement('span');
                    item.type = 'button';
                    image.src = photo.url;
                    image.alt = '';
                    image.loading = 'lazy';
                    name.textContent = photo.alt;
                    item.append(image, name);
                    item.addEventListener('click', function () {
                        choose(photo);
                        picker.close();
                    });
                    return item;
                }));
                empty.hidden = data.photos.length > 0;
            }).catch(function () {
                grid.replaceChildren();
                empty.hidden = false;
            });
        };
        let timer = 0;
        search.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(load, 250);
        });
        load();
        picker.showModal();
    };
    document.addEventListener('change', function (event) {
        const field = event.target.type === 'file' && event.target.closest('[data-photo-field]');
        const file = field && event.target.files[0];
        if (!file) {
            return;
        }
        const image = field.querySelector('[data-photo-preview]');
        const id = field.querySelector('[data-photo-id]');
        if (image.src.indexOf('blob:') === 0) {
            URL.revokeObjectURL(image.src);
        }
        image.src = URL.createObjectURL(file);
        image.hidden = false;
        field.querySelector('[data-photo-name]').textContent = file.name;
        if (id) {
            id.value = '';
        }
    });
    document.querySelectorAll('[data-photo-open]').forEach(function (button) {
        button.hidden = typeof window.HTMLDialogElement !== 'function';
    });
    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-photo-open]');
        if (!button) {
            return;
        }
        const field = button.closest('[data-photo-field]');
        openPicker(button, function (photo) {
            const image = field.querySelector('[data-photo-preview]');
            image.src = photo.url;
            image.hidden = false;
            field.querySelector('[data-photo-id]').value = photo.id;
            field.querySelector('input[type="file"]').value = '';
            field.querySelector('[data-photo-name]').textContent = photo.alt;
            const form = field.closest('[data-admin-form]');
            if (form) {
                markDirty(form);
            }
        });
    });

    // Ordered sections: "move up / move down" buttons that renumber the order fields.
    document.querySelectorAll('[data-sortable]').forEach(function (list) {
        const renumber = function () {
            Array.from(list.children).forEach(function (row, index) {
                row.querySelector('input[type="number"]').value = index + 1;
            });
            const form = list.closest('[data-admin-form]');
            if (form) {
                markDirty(form);
            }
        };
        Array.from(list.children).forEach(function (row) {
            [['up', '\u2191'], ['down', '\u2193']].forEach(function (move) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'egh-button secondary';
                button.textContent = move[1];
                button.title = list.dataset[move[0]];
                button.setAttribute('aria-label', list.dataset[move[0]] + ': ' + row.querySelector('.admin-check span').textContent);
                button.addEventListener('click', function () {
                    const other = move[0] === 'up' ? row.previousElementSibling : row.nextElementSibling;
                    if (other) {
                        list.insertBefore(row, move[0] === 'up' ? other : other.nextElementSibling);
                        renumber();
                        button.focus();
                    }
                });
                row.append(button);
            });
        });
    });
}());
