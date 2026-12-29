/* Animations, search box, saved list and hold to delete. Styles: egh-motion.css. Every page works without this file. */
(() => {
    'use strict';
    const script = document.currentScript;
    const body = document.body;
    const all = (selector, root) => Array.from((root || document).querySelectorAll(selector));
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const mouse = matchMedia('(hover: hover) and (pointer: fine)');
    const still = () => reduced.matches || body.dataset.motion === 'off';
    const clamp = (value, limit) => Math.max(-limit, Math.min(limit, value));
    const EASE = 'cubic-bezier(.2, .7, .2, 1)';

    /* One loop; a job stays while it returns true. */
    const jobs = new Set();
    let frame = 0;
    let before = 0;
    const tick = (now) => {
        const step = Math.min(40, Math.max(1, now - before));
        before = now;
        jobs.forEach((job) => { if (!job(step, now)) jobs.delete(job); });
        frame = jobs.size ? requestAnimationFrame(tick) : 0;
    };
    const run = (job) => {
        jobs.add(job);
        if (!frame) { before = performance.now(); frame = requestAnimationFrame(tick); }
    };

    /* play() runs once on screen; prepare() only when it starts below the screen. */
    const whenSeen = (element, margin, prepare, play, alsoNow) => {
        let first = true;
        const observer = new IntersectionObserver((entries) => {
            const entry = entries[entries.length - 1];
            if (first) {
                first = false;
                if (!entry.isIntersecting && entry.boundingClientRect.top > 0) { prepare(); return; }
                if (!entry.isIntersecting || !alsoNow) { observer.disconnect(); return; }
            }
            if (entry.isIntersecting) { observer.disconnect(); play(); }
        }, { rootMargin: margin });
        observer.observe(element);
    };

    /* 1. Switch knob */
    document.addEventListener('change', (event) => {
        if (event.target.type !== 'checkbox' || !body.classList.contains('admin-body')) return;
        event.target.classList.remove('mo-flip');
        void event.target.offsetWidth;
        event.target.classList.add('mo-flip');
    });

    /* 2. Hold to delete; confirm() stays for screen readers and reduced motion. */
    const hint = document.createElement('div');
    all('form[onsubmit*="confirm("]').forEach((form) => {
        const method = form.querySelector('[name="_method"]');
        if (!method || method.value !== 'DELETE' || /two-factor|refund|payment|billing/.test(form.getAttribute('action'))) return;
        all('button:not([type="button"])', form).forEach((button) => { button.classList.add('mo-hold'); });
    });
    if (document.querySelector('.mo-hold')) {
        let held = null;
        let timer = 0;
        let gesture = false;
        let sent = false;
        hint.className = 'mo-hint';
        hint.setAttribute('role', 'status');
        body.append(hint);
        const stop = (tell) => {
            if (!held) return;
            clearTimeout(timer);
            held.classList.remove('is-holding');
            if (tell) {
                const box = held.getBoundingClientRect();
                hint.textContent = script.dataset.hold;
                hint.style.top = Math.min(box.bottom + 6, innerHeight - 40) + 'px';
                hint.style.left = Math.max(8, Math.min(box.left, innerWidth - hint.offsetWidth - 8)) + 'px';
                timer = setTimeout(() => { hint.textContent = ''; }, 2600);
            }
            held = null;
        };
        const start = (button) => {
            if (held || sent) return;
            clearTimeout(timer);
            hint.textContent = '';
            held = button;
            button.classList.add('is-holding');
            timer = setTimeout(() => {
                const form = button.form;
                const ask = form.onsubmit;
                held = null;
                sent = true;
                form.onsubmit = null;
                form.requestSubmit(button);
                form.onsubmit = ask;
            }, 900);
        };
        const on = (name, action, options) => {
            document.addEventListener(name, (event) => {
                const button = event.target.closest && event.target.closest('.mo-hold');
                action(event, button && !still() ? button : null);
            }, options);
        };
        const key = (event, button) => {
            if (!button || (event.key !== ' ' && event.key !== 'Enter')) return;
            event.preventDefault();
            if (event.type === 'keyup') stop(true); else if (!event.repeat) start(button);
        };
        on('pointerdown', (event, button) => {
            // A pointer without a size comes from a screen reader.
            gesture = !!button && event.button === 0 && event.width + event.height > 0;
            if (gesture) start(button);
        });
        on('pointermove', (event) => {
            if (!held) return;
            const box = held.getBoundingClientRect();
            if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) stop();
        }, { passive: true });
        on('pointerup', () => { stop(true); });
        on('pointercancel', () => { stop(); });
        on('focusout', () => { stop(); });
        on('scroll', () => { stop(); }, { capture: true, passive: true });
        on('contextmenu', (event) => { if (held) event.preventDefault(); });
        on('keydown', key);
        on('keyup', key);
        on('click', (event, button) => {
            if (button && (gesture || sent)) event.preventDefault();
            gesture = false;
        });
        window.addEventListener('pageshow', () => {
            sent = false;
            all('.is-holding').forEach((button) => { button.classList.remove('is-holding'); });
        });
    }

    /* 3. Magnetic button */
    if (mouse.matches && !still()) {
        const magnets = all('.eh-hero-actions .eh-btn:first-child, .eh-page-hero .v2-btn-red, .sg-nav-actions .sg-btn-red, .sg-footer-cta-actions .sg-btn:first-child').map((button) => {
            return { button: button, near: false, x: 0, y: 0, vx: 0, vy: 0 };
        });
        let pointer = null;
        const pull = (step) => {
            const time = step / 1000;
            const boxes = magnets.map((magnet) => magnet.near ? magnet.button.getBoundingClientRect() : null);
            let moving = false;
            magnets.forEach((magnet, index) => {
                const box = boxes[index];
                let toX = 0;
                let toY = 0;
                if (box && box.width && pointer && !magnet.button.disabled) {
                    const left = box.left - magnet.x;
                    const top = box.top - magnet.y;
                    const outX = Math.max(left - pointer.x, 0, pointer.x - left - box.width);
                    const outY = Math.max(top - pointer.y, 0, pointer.y - top - box.height);
                    if (Math.hypot(outX, outY) < 70) {
                        const x = pointer.x - left - box.width / 2;
                        const y = pointer.y - top - box.height / 2;
                        const size = Math.min(6, Math.hypot(x, y) * .1) / (Math.hypot(x, y) || 1);
                        toX = x * size;
                        toY = y * size;
                    }
                }
                magnet.vx += ((toX - magnet.x) * 320 - magnet.vx * 24) * time;
                magnet.vy += ((toY - magnet.y) * 320 - magnet.vy * 24) * time;
                magnet.x = clamp(magnet.x + magnet.vx * time, 6);
                magnet.y = clamp(magnet.y + magnet.vy * time, 6);
                if (Math.abs(toX - magnet.x) + Math.abs(toY - magnet.y) + Math.abs(magnet.vx) + Math.abs(magnet.vy) > .2) {
                    moving = true;
                } else {
                    magnet.x = toX;
                    magnet.y = toY;
                    magnet.vx = magnet.vy = 0;
                }
                magnet.button.style.translate = magnet.x || magnet.y ? magnet.x.toFixed(2) + 'px ' + magnet.y.toFixed(2) + 'px' : '';
            });
            return moving;
        };
        const watch = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                magnets.find((magnet) => magnet.button === entry.target).near = entry.isIntersecting;
            });
        });
        magnets.forEach((magnet) => { watch.observe(magnet.button); });
        document.addEventListener('pointermove', (event) => {
            if (event.pointerType !== 'mouse') return;
            pointer = { x: event.clientX, y: event.clientY };
            if (magnets.some((magnet) => magnet.near)) run(pull);
        }, { passive: true });
        document.documentElement.addEventListener('pointerleave', () => { pointer = null; run(pull); });
    }

    /* 4. Tab pill */
    const glide = (list, from, to, stay) => {
        if (still() || !from || !to || from === to) return;
        all('.mo-pill', list).forEach((old) => { old.remove(); });
        const pill = document.createElement('span');
        const width = list.scrollWidth;
        const height = list.scrollHeight;
        const radius = getComputedStyle(to).borderTopLeftRadius;
        const shape = (item) => {
            return 'inset(' + item.offsetTop + 'px ' + (width - item.offsetLeft - item.offsetWidth) + 'px ' + (height - item.offsetTop - item.offsetHeight) + 'px ' + item.offsetLeft + 'px round ' + radius + ')';
        };
        const shapes = [shape(from), shape(to)];
        pill.className = 'mo-pill';
        pill.setAttribute('aria-hidden', 'true');
        pill.style.width = width + 'px';
        pill.style.height = height + 'px';
        const clear = () => {
            pill.remove();
            if (list.querySelector('.mo-pill')) return;
            list.classList.remove('mo-gliding');
            all('.mo-to, .mo-from', list).forEach((item) => { item.classList.remove('mo-to', 'mo-from'); });
        };
        all('.mo-to, .mo-from', list).forEach((item) => { item.classList.remove('mo-to', 'mo-from'); });
        from.classList.add('mo-from');
        to.classList.add('mo-to');
        list.classList.add('mo-gliding');
        list.append(pill);
        pill.animate({ clipPath: shapes }, { duration: 260, easing: EASE, fill: 'forwards' }).onfinish = () => { setTimeout(clear, stay ? 8000 : 0); };
        window.addEventListener('pageshow', (event) => { if (event.persisted) clear(); }, { once: true });
    };
    all('[data-course-filter], [data-booking-days]').forEach((list) => {
        const chosen = () => list.querySelector('[aria-pressed="true"], [aria-selected="true"]');
        let current = chosen();
        new MutationObserver(() => {
            const next = chosen();
            if (next && next !== current) { glide(list, current, next); current = next; }
        }).observe(list, { subtree: true, attributes: true, attributeFilter: ['aria-pressed', 'aria-selected'] });
    });
    all('.v2-explore-filter').forEach((list) => {
        list.addEventListener('click', (event) => {
            const link = event.target.closest('a');
            if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            glide(list, list.querySelector('[aria-current]'), link, true);
        });
    });

    /* 5. Photos that are not there yet */
    const FRAMES = '.v2-explore-card-media, .eh-article-card, .sg-guide';
    const photos = all('.v2-explore-card-media img, .eh-article-card > img, .sg-guide img').filter((photo) => !photo.complete);
    if (photos.length) {
        const bones = new Map();
        const drop = (photo) => {
            if (bones.has(photo)) { bones.get(photo).remove(); bones.delete(photo); }
        };
        const near = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                const photo = entry.target;
                if (photo.complete) { near.unobserve(photo); drop(photo); return; }
                if (!entry.isIntersecting) { drop(photo); return; }
                // A cached photo arrives within this moment.
                setTimeout(() => {
                    if (photo.complete || bones.has(photo)) return;
                    const host = photo.closest(FRAMES);
                    host.classList.add('mo-host');
                    const outer = host.getBoundingClientRect();
                    const inner = photo.getBoundingClientRect();
                    const bone = document.createElement('span');
                    bone.className = 'mo-bone';
                    bone.setAttribute('aria-hidden', 'true');
                    bone.style.cssText = 'left:' + (inner.left - outer.left - host.clientLeft) + 'px;top:' + (inner.top - outer.top - host.clientTop) + 'px;width:' + inner.width + 'px;height:' + inner.height + 'px;border-radius:' + getComputedStyle(photo).borderRadius;
                    bones.set(photo, bone);
                    host.append(bone);
                }, 120);
            });
        }, { rootMargin: '100px 0px' });
        photos.forEach((photo) => {
            const finish = (event) => {
                near.unobserve(photo);
                if (bones.has(photo) && event.type === 'load' && !still()) photo.animate({ opacity: [0, 1] }, { duration: 300, easing: 'ease-out' });
                drop(photo);
            };
            photo.addEventListener('load', finish, { once: true });
            photo.addEventListener('error', finish, { once: true });
            near.observe(photo);
        });
    }
    /* Old results after a search is sent */
    const RESULTS = '.v2-explore-grid, .v2-courses, .egh-card-grid, [data-flight-results]:not([hidden])';
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented || !event.target.matches('.v2-finder-filters, .egh-search-grid, [data-flight-search-form]')) return;
        all(RESULTS).forEach((list) => { list.classList.add('mo-loading'); list.setAttribute('aria-busy', 'true'); });
    });
    window.addEventListener('pageshow', () => {
        all('.mo-loading').forEach((list) => { list.classList.remove('mo-loading'); list.removeAttribute('aria-busy'); });
    });

    /* 7. Menus grow out of their button */
    const opened = new MutationObserver((changes) => {
        changes.forEach((change) => {
            const panel = change.target.querySelector('.sg-dd-menu');
            if (!change.target.open || !panel || !panel.offsetParent) return;
            const button = change.target.querySelector('summary').getBoundingClientRect();
            panel.style.setProperty('--mo-from', Math.round(button.left + button.width / 2 - panel.offsetParent.getBoundingClientRect().left - panel.offsetLeft) + 'px');
        });
    });
    all('.sg-dd').forEach((menu) => { opened.observe(menu, { attributes: true, attributeFilter: ['open'] }); });

    /* 8. Search box */
    const search = document.querySelector('.eh-search');
    if (search) {
        const icon = search.querySelector('a');
        const field = search.querySelector('input');
        const shut = 'inset(0 0 0 calc(100% - 44px) round 7px)';
        const full = 'inset(0 0 0 0 round 7px)';
        const slide = (shapes) => { return field.animate({ clipPath: shapes }, { duration: still() ? 0 : 220, easing: EASE }); };
        const close = (focus) => {
            if (icon.getAttribute('aria-expanded') !== 'true') return;
            icon.setAttribute('aria-expanded', 'false');
            if (focus) icon.focus();
            slide([full, shut]).onfinish = () => {
                if (icon.getAttribute('aria-expanded') === 'true') return;
                field.hidden = true;
                search.classList.remove('is-open');
            };
        };
        const press = () => {
            if (icon.getAttribute('aria-expanded') === 'true') {
                if (field.value.trim()) { search.requestSubmit(); } else { close(true); }
                return;
            }
            icon.setAttribute('aria-expanded', 'true');
            search.classList.add('is-open');
            field.hidden = false;
            field.focus();
            slide([shut, full]);
        };
        icon.setAttribute('role', 'button');
        icon.setAttribute('aria-expanded', 'false');
        icon.addEventListener('click', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            press();
        });
        icon.addEventListener('keydown', (event) => { if (event.key === ' ') { event.preventDefault(); press(); } });
        search.addEventListener('keydown', (event) => { if (event.key === 'Escape') { event.stopPropagation(); close(true); } });
        search.addEventListener('focusout', (event) => { if (event.relatedTarget && !search.contains(event.relatedTarget)) close(false); });
        document.addEventListener('click', (event) => {
            if (!search.contains(event.target)) close(!event.target.closest('a, button, input, select, textarea, summary, label'));
        });
        window.addEventListener('pageshow', (event) => { if (event.persisted) close(false); });
    }

    /* 9, 12. Cards lean with scroll speed and mouse; the plane climbs */
    if (!still()) {
        const cards = new Set();
        const plane = document.querySelector('.eh-hero-plane picture');
        const seen = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) { cards.add(entry.target); return; }
                cards.delete(entry.target);
                entry.target.style.rotate = '';
            });
        });
        all('.eh-country, .eh-travel > .eh-tile, .eh-place, .v2-explore-card').forEach((card) => { seen.observe(card); });
        let last = scrollY;
        let lean = 0;
        let quiet = 0;
        let hovered = null;
        let mouseX = 0;
        let mouseY = 0;
        const tilts = new Map();
        const sway = (step) => {
            const y = scrollY;
            const speed = (y - last) / step;
            quiet = y === last ? quiet + step : 0;
            last = y;
            lean += (clamp(speed * 2, 3) - lean) * (1 - Math.exp(-step / 110));
            const settled = Math.abs(lean) < .03 && quiet > 60;
            if (settled) lean = 0;
            let busy = !settled;
            cards.forEach((card) => {
                const tilt = tilts.get(card) || { x: 0, y: 0 };
                const over = card === hovered;
                const pace = 1 - Math.exp(-step / 90);
                tilt.x += ((over ? -mouseY * 2.4 : 0) - tilt.x) * pace;
                tilt.y += ((over ? mouseX * 2.4 : 0) - tilt.y) * pace;
                if (!over && Math.abs(tilt.x) + Math.abs(tilt.y) < .03) tilt.x = tilt.y = 0;
                if (tilt.x || tilt.y) {
                    tilts.set(card, tilt);
                    if (!over || Math.abs(-mouseY * 2.4 - tilt.x) + Math.abs(mouseX * 2.4 - tilt.y) > .03) busy = true;
                } else {
                    tilts.delete(card);
                }
                const x = lean + tilt.x;
                const angle = Math.min(3, Math.hypot(x, tilt.y));
                card.style.rotate = angle > .02 ? x.toFixed(3) + ' ' + tilt.y.toFixed(3) + ' 0 ' + angle.toFixed(3) + 'deg' : '';
            });
            if (plane && y < 900) plane.style.translate = y > 0 ? '0 ' + (-Math.min(26, y * .06)).toFixed(1) + 'px' : '';
            return busy;
        };
        if (plane) plane.style.display = 'block';
        window.addEventListener('scroll', () => { if (cards.size || (plane && scrollY < 900)) run(sway); else last = scrollY; }, { passive: true });
        if (mouse.matches) {
            document.addEventListener('pointermove', (event) => {
                const card = event.pointerType === 'mouse' && event.target.closest ? event.target.closest('.eh-country, .eh-travel > .eh-tile, .eh-place, .v2-explore-card') : null;
                if (!card && !hovered) return;
                hovered = card;
                if (card) {
                    const box = card.getBoundingClientRect();
                    mouseX = clamp((event.clientX - box.left) / box.width * 2 - 1, 1);
                    mouseY = clamp((event.clientY - box.top) / box.height * 2 - 1, 1);
                }
                run(sway);
            }, { passive: true });
        }
    }

    /* 10. Hearts, kept only in this browser */
    const KEY = 'egh-saved';
    const storage = (() => {
        try {
            localStorage.setItem(KEY + '-test', '1');
            localStorage.removeItem(KEY + '-test');
            return localStorage;
        } catch (error) {
            return null;
        }
    })();
    const saved = document.querySelector('[data-saved]');
    if (storage && saved) {
        const hearts = all('[data-save]');
        const ownPath = (link) => {
            try {
                const url = new URL(link, window.location.origin);
                return url.origin === window.location.origin ? url.pathname + url.search + url.hash : null;
            } catch (error) {
                return null;
            }
        };
        const read = () => {
            try {
                const items = JSON.parse(storage.getItem(KEY) || '[]');
                return (Array.isArray(items) ? items : []).filter((item) => {
                    return item && ['type', 'id', 'title', 'url'].every((name) => typeof item[name] === 'string' && item[name] !== '') && ownPath(item.url);
                }).slice(0, 100);
            } catch (error) {
                return [];
            }
        };
        const write = (items) => {
            try { storage.setItem(KEY, JSON.stringify(items)); } catch (error) { /* full */ }
        };
        const same = (type, id) => { return (item) => item.type === type && item.id === id; };
        const draw = () => {
            const items = read();
            const list = saved.querySelector('ul');
            saved.hidden = items.length === 0;
            if (!items.length) saved.open = false;
            saved.querySelector('[data-saved-count]').textContent = new Intl.NumberFormat(document.documentElement.lang === 'bn' ? 'bn-BD' : 'en').format(items.length);
            list.replaceChildren.apply(list, items.map((item) => {
                const row = document.createElement('li');
                const link = document.createElement('a');
                const remove = document.createElement('button');
                link.href = ownPath(item.url);
                link.textContent = item.title;
                remove.type = 'button';
                remove.textContent = '\u00d7';
                remove.setAttribute('aria-label', saved.dataset.remove.replace(':name', () => item.title));
                remove.addEventListener('click', (event) => {
                    event.stopPropagation();
                    const at = Array.from(list.children).indexOf(row);
                    write(read().filter((other) => !same(item.type, item.id)(other)));
                    draw();
                    const next = list.children[Math.min(at, list.children.length - 1)];
                    const target = next ? next.querySelector('button') : document.querySelector('.eh-search a');
                    if (target) target.focus();
                });
                row.append(link, remove);
                return row;
            }));
            hearts.forEach((heart) => {
                heart.hidden = false;
                heart.setAttribute('aria-pressed', items.some(same(heart.dataset.type, heart.dataset.id)) ? 'true' : 'false');
            });
        };
        hearts.forEach((heart) => {
            heart.addEventListener('click', () => {
                const data = heart.dataset;
                const items = read();
                const kept = items.filter((item) => !same(data.type, data.id)(item));
                const url = ownPath(data.url);
                if (kept.length === items.length && url) kept.unshift({ type: data.type, id: data.id, title: data.title, url: url });
                write(kept);
                draw();
            });
        });
        window.addEventListener('storage', draw);
        window.addEventListener('pageshow', (event) => { if (event.persisted) draw(); });
        draw();
    }

    if (still() || !('IntersectionObserver' in window)) return;

    /* 13. Flight route */
    all('.eh-steps').forEach((list) => {
        const steps = Array.from(list.children);
        const section = list.parentElement;
        if (steps.length < 2) return;
        const legs = steps.length - 1;
        const icons = steps.map((step) => step.querySelector('.eh-step-icon'));
        let plane = null;
        whenSeen(list, '0px 0px -8% 0px', () => {
            section.classList.add('mo-air');
            section.insertBefore(document.createRange().createContextualFragment('<svg class="mo-air-plane" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></svg>'), list);
            plane = section.querySelector('.mo-air-plane');
        }, () => {
            let at = 0;
            let goal = 0;
            let y = scrollY;
            let idle = 0;
            plane.style.opacity = 1;
            run((step) => {
                const outer = section.getBoundingClientRect();
                const box = list.getBoundingClientRect();
                const height = innerHeight;
                const down = icons[1].getBoundingClientRect().top > icons[0].getBoundingClientRect().bottom;
                const scrolled = down ? (height * .7 - box.top) / box.height : (height * .88 - box.top) / (height * .4);
                idle = scrollY === y ? idle + step : 0;
                y = scrollY;
                // When the visitor stops scrolling, the plane finishes the trip.
                goal = idle > 350 ? 1 : Math.max(goal, Math.min(1, scrolled));
                at = Math.min(goal, at + step / (legs * 520));
                const leg = Math.min(legs - 1, Math.floor(at * legs));
                const part = at * legs - leg;
                const from = icons[leg].getBoundingClientRect();
                const to = icons[leg + 1].getBoundingClientRect();
                const x1 = from.left + from.width / 2 - outer.left;
                const y1 = from.top + from.height / 2 - outer.top;
                const x2 = to.left + to.width / 2 - outer.left;
                const y2 = to.top + to.height / 2 - outer.top;
                steps.forEach((item, index) => { item.style.setProperty('--mo-p', index < leg ? 1 : index === leg ? part.toFixed(3) : 0); });
                plane.style.translate = (x1 + (x2 - x1) * part).toFixed(1) + 'px ' + (y1 + (y2 - y1) * part).toFixed(1) + 'px';
                plane.style.rotate = (Math.atan2(y2 - y1, x2 - x1) * 180 / Math.PI + 45).toFixed(1) + 'deg';
                if (at < 1) return true;
                section.classList.remove('mo-air');
                plane.style.opacity = 0;
                setTimeout(() => { plane.remove(); }, 300);
                steps.forEach((item) => { item.style.removeProperty('--mo-p'); });
                return false;
            });
        });
    });

    /* 14. File progress */
    all('.eh-track-screen').forEach((screen) => {
        whenSeen(screen, '0px 0px -12% 0px', () => {
            all('span', screen).forEach((line, index) => { line.style.setProperty('--mo-i', index); });
            screen.classList.add('mo-wait');
        }, () => { screen.classList.replace('mo-wait', 'mo-play'); });
    });

    /* 15. Plain numbers count up; "10-15" or "4.8" stays */
    all('.eh-hero-numbers dd, .v2-numbers dd').forEach((number) => {
        const text = number.textContent;
        const parts = text.match(/^([^\d\u09e6-\u09ef]*)([\d\u09e6-\u09ef][\d\u09e6-\u09ef,]*)([^\d\u09e6-\u09ef]*)$/);
        if (!parts || number.children.length) return;
        const bengali = /[\u09e6-\u09ef]/.test(parts[2]);
        const plain = Number(parts[2].replace(/[\u09e6-\u09ef]/g, (digit) => digit.charCodeAt(0) - 0x09e6).replace(/,/g, ''));
        // Digits keep their places, so commas stay.
        const write = (value) => {
            const digits = String(value).split('');
            let shown = '';
            for (let index = parts[2].length - 1; index >= 0 && digits.length; index--) {
                const digit = parts[2][index] === ',' ? ',' : digits.pop();
                shown = (bengali && digit !== ',' ? String.fromCharCode(0x09e6 + Number(digit)) : digit) + shown;
            }
            return parts[1] + shown + parts[3];
        };
        if (!plain || write(plain) !== text) return;
        whenSeen(number, '0px 0px -5% 0px', () => {}, () => {
            let time = 0;
            number.style.width = Math.ceil(number.getBoundingClientRect().width) + 'px';
            number.style.whiteSpace = 'nowrap';
            run((step) => {
                time = Math.min(1, time + step / 1000);
                number.textContent = time < 1 ? write(Math.round(plain * (1 - Math.pow(1 - time, 3)))) : text;
                if (time < 1) return true;
                number.style.width = number.style.whiteSpace = '';
                return false;
            });
        }, true);
    });
})();
