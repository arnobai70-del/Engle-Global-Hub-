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
}());
