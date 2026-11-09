/* Shared client-side helpers: password toggle, strength meter, age, lockout
   countdown and dashboard auto-refresh. All logic that matters is also
   enforced on the server. */
document.addEventListener('DOMContentLoaded', () => {
    // Show / hide password
    document.querySelectorAll('.toggle-password').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.target || '');
            if (!target) return;
            const show = target.type === 'password';
            target.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    // Live password strength meter
    const password = document.getElementById('password');
    const meter = document.getElementById('strengthMeter');
    if (password && meter) {
        const min = parseInt(password.dataset.min || '8', 10);
        const update = () => {
            const value = password.value;
            if (!value) {
                meter.textContent = '';
                meter.className = 'strength-meter';
                return;
            }
            let classes = 0;
            if (/[a-z]/.test(value)) classes++;
            if (/[A-Z]/.test(value)) classes++;
            if (/[0-9]/.test(value)) classes++;
            if (/[^A-Za-z0-9]/.test(value)) classes++;
            let label = 'Weak';
            if (value.length >= min + 4 && classes >= 3) label = 'Strong';
            else if (value.length >= min && classes >= 2) label = 'Medium';
            meter.textContent = 'Password strength: ' + label;
            meter.className = 'strength-meter strength-' + label.toLowerCase();
        };
        password.addEventListener('input', update);
        update();
    }

    // Age from birthdate (server recalculates it too)
    const birthdate = document.getElementById('birthdate');
    const ageDisplay = document.getElementById('age_display');
    if (birthdate && ageDisplay) {
        const updateAge = () => {
            if (!birthdate.value) {
                ageDisplay.value = '';
                return;
            }
            const born = new Date(birthdate.value + 'T00:00:00');
            const today = new Date();
            let age = today.getFullYear() - born.getFullYear();
            const m = today.getMonth() - born.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < born.getDate())) age--;
            ageDisplay.value = age >= 0 ? String(age) : '';
        };
        birthdate.addEventListener('change', updateAge);
        updateAge();
    }

    // Lockout countdown: disables the form while locked
    const lockForm = document.getElementById('loginForm');
    const lockBanner = document.getElementById('lockBanner');
    const lockCount = document.getElementById('lockCountdown');
    if (lockForm && lockBanner && lockCount) {
        let seconds = parseInt(lockBanner.dataset.seconds || '0', 10);
        const submit = lockForm.querySelector('button[type="submit"]');
        const registerLink = document.querySelector('.form-footer a');
        const lock = () => {
            if (submit) submit.disabled = true;
            if (registerLink) {
                registerLink.setAttribute('aria-disabled', 'true');
                registerLink.style.pointerEvents = 'none';
                registerLink.style.opacity = '0.5';
            }
        };
        if (seconds > 0) lock();
        const timer = setInterval(() => {
            seconds--;
            if (seconds <= 0) {
                clearInterval(timer);
                lockCount.textContent = '0';
                lockBanner.textContent = 'You can try again now.';
                if (submit) submit.disabled = false;
                if (registerLink) {
                    registerLink.removeAttribute('aria-disabled');
                    registerLink.style.pointerEvents = '';
                    registerLink.style.opacity = '';
                }
                return;
            }
            lockCount.textContent = String(seconds);
        }, 1000);
    }

    // Admin dashboard auto-refresh every 60 seconds
    const refresh = document.getElementById('dashRefresh');
    if (refresh) {
        const endpoint = refresh.dataset.endpoint;
        const update = () => {
            fetch(endpoint, { headers: { 'X-Requested-With': 'fetch' } })
                .then((response) => (response.ok ? response.json() : null))
                .then((data) => {
                    if (!data) return;
                    document.querySelectorAll('[data-count]').forEach((el) => {
                        const key = el.dataset.count;
                        if (data[key] !== undefined) el.textContent = data[key];
                    });
                })
                .catch(() => {});
        };
        setInterval(update, 60000);
    }

    // Confirm dangerous actions (admin delete form)
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) {
                e.preventDefault();
            }
        });
    });

    // CAPTCHA refresh - asks the server for a brand new code
    document.querySelectorAll('[data-captcha-refresh]').forEach((button) => {
        button.addEventListener('click', () => {
            const image = document.querySelector('[data-captcha]');
            if (!image) return;
            image.src = image.src.split('?')[0] + '?t=' + Date.now();
        });
    });

    // Registration tabs + browser-side validation (handout 04: every field
    // is validated in the browser AND on the server). Continue refuses to move
    // to the next tab while the current one has problems, and the final
    // submit re-checks every tab. PHP validates the same rules again.
    const tabForm = document.querySelector('[data-tabs]');
    if (tabForm) {
        const links = Array.from(tabForm.querySelectorAll('[data-tab]'));
        const panels = Array.from(tabForm.querySelectorAll('[data-panel]'));
        const show = (name) => {
            links.forEach((link) => {
                const active = link.dataset.tab === name;
                link.classList.toggle('is-active', active);
                link.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            panels.forEach((panel) => {
                panel.hidden = panel.dataset.panel !== name;
            });
        };
        const move = (offset) => {
            const current = panels.findIndex((panel) => !panel.hidden);
            const next = panels[current + offset];
            if (next) show(next.dataset.panel);
        };
        links.forEach((link) => link.addEventListener('click', () => show(link.dataset.tab)));
        tabForm.querySelectorAll('[data-tab-prev]').forEach((button) => {
            button.addEventListener('click', () => move(-1));
        });
        show(tabForm.dataset.active || links[0].dataset.tab);

        // ----------------------------------------------------------------
        // The same rules as includes/validation.php, with the same wording.
        // ----------------------------------------------------------------
        const limits = {
            userMin: parseInt(tabForm.dataset.minUsername || '6', 10),
            userMax: parseInt(tabForm.dataset.maxUsername || '17', 10),
            passMin: parseInt(tabForm.dataset.minPassword || '10', 10),
            nameMax: parseInt(tabForm.dataset.maxName || '26', 10),
        };
        const titleCase = /^[A-Z][a-z]*(?: [A-Z][a-z]*)*$/;
        // Place names keep their connectors small: "Agusan del Norte", "Davao de Oro".
        const placeCase = /^[A-Z][a-z]*(?: (?:[A-Z][a-z]*|del|de|la|ng))*$/;

        const nameRule = (label, required) => (value) => {
            if (!value) return required ? label + ' is required.' : '';
            if (value.length < 2) return label + ' must be at least 2 characters.';
            if (value.length > limits.nameMax) return label + ' must be at most ' + limits.nameMax + ' characters.';
            if (/[0-9]/.test(value)) return 'Numbers are not allowed in ' + label + '.';
            if (/[^A-Za-z ]/.test(value)) return 'Special characters are not allowed in ' + label + '.';
            if (value.indexOf('  ') !== -1) return 'Double space is not allowed.';
            if (value === value.toUpperCase() && /[A-Z]/.test(value)) return 'Do not use all capital letters.';
            if (/([A-Za-z])\1\1/.test(value)) return 'Three consecutive identical letters are not allowed.';
            if (!titleCase.test(value)) return 'First letter of your name must be capital.';
            return '';
        };

        const placeRule = (label) => (value) => {
            if (!value) return label + ' is required.';
            if (value.length < 2 || value.length > 50) return label + ' must be 2 to 50 characters.';
            if (!/^[A-Za-z ]+$/.test(value)) return label + ' may contain letters and spaces only.';
            if (value.indexOf('  ') !== -1) return 'Double space is not allowed.';
            if (!placeCase.test(value)) return label + ' must be in Title Case.';
            return '';
        };

        const answerRule = (label) => (value) => {
            if (!value) return label + ' is required.';
            if (value.length < 2 || value.length > 50) return label + ' must be 2 to 50 characters.';
            if (!/^[A-Za-z ]+$/.test(value)) return label + ' may contain letters and spaces only.';
            if (value.indexOf('  ') !== -1) return 'Double space is not allowed.';
            return '';
        };

        const rules = {
            registration_id: (v) => (!v ? 'ID Number is required.' : (/^\d{4}-\d{4}$/.test(v) ? '' : 'ID Number must follow the format xxxx-xxxx.')),
            first_name: nameRule('First Name', true),
            middle_name: nameRule('Middle Name', false),
            family_name: nameRule('Family Name', true),
            extension_choice: () => '',
            extension_other: (v) => {
                const choice = tabForm.querySelector('[name="extension_choice"]');
                if (!choice || choice.value !== 'Other') return '';
                if (!v) return 'Please type your name extension.';
                return /^[A-Za-z]{1,5}$/.test(v) ? '' : 'Name Extension may contain letters only.';
            },
            birthdate: (v) => {
                if (!v) return 'Birthdate is required.';
                const born = new Date(v + 'T00:00:00');
                if (isNaN(born.getTime())) return 'Please enter a valid birthdate.';
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                if (born > today) return 'A birthdate in the future is not allowed.';
                let age = today.getFullYear() - born.getFullYear();
                const month = today.getMonth() - born.getMonth();
                if (month < 0 || (month === 0 && today.getDate() < born.getDate())) age--;
                return age < 18 ? 'You must be at least 18 years old to register.' : '';
            },
            purok_street: (v) => {
                if (!v) return 'Purok / Street is required.';
                if (v.length < 3 || v.length > 50) return 'Purok / Street must be 3 to 50 characters.';
                if (!/^[A-Za-z0-9 ]+$/.test(v)) return 'Purok / Street may contain letters, digits and spaces only.';
                if (v.indexOf('  ') !== -1) return 'Double space is not allowed.';
                return '';
            },
            barangay: placeRule('Barangay'),
            municipal_city: placeRule('Municipality / City'),
            province: placeRule('Province'),
            country: placeRule('Country'),
            zip_code: (v) => (!v ? 'ZIP Code is required.' : (/^\d{4}$/.test(v) ? '' : 'ZIP Code must be exactly 4 digits.')),
            jersey_number: (v) => (!v ? 'Jersey Number is required.' : (/^\d{1,2}$/.test(v) ? '' : 'Jersey Number must be 1 or 2 digits.')),
            skill_level: (v) => (v ? '' : 'Please choose your skill level.'),
            emergency_contact: (v) => (!v ? 'Emergency Contact Number is required.' : (/^09\d{9}$/.test(v) ? '' : 'Contact number must be 11 digits and start with 09.')),
            gov_id: (v) => (!v ? 'Government ID is required.' : (/^\d{4}-\d{4}-\d{4}$/.test(v) ? '' : 'Government ID must follow the format xxxx-xxxx-xxxx.')),
            email: (v) => {
                if (!v) return 'Email is required.';
                if (v.length > 100) return 'Email must be at most 100 characters.';
                if (v.indexOf(' ') !== -1) return 'Email must not contain spaces.';
                return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? '' : 'Please enter a valid email address.';
            },
            username: (v) => {
                if (!v) return 'Username is required.';
                if (!/^[A-Za-z][A-Za-z0-9]*$/.test(v)) return 'Username must start with a letter and contain letters and digits only.';
                if (v.length < limits.userMin) return 'Username must be at least ' + limits.userMin + ' characters.';
                if (v.length > limits.userMax) return 'Username must be at most ' + limits.userMax + ' characters.';
                return '';
            },
            password: (v) => {
                if (!v) return 'Password is required.';
                if (v.length < limits.passMin) return 'Password must be at least ' + limits.passMin + ' characters.';
                if (v.length > 64) return 'Password must be at most 64 characters.';
                return /[A-Za-z]/.test(v) && /[0-9]/.test(v) ? '' : 'Password is too weak. Use letters and numbers.';
            },
            password_confirm: (v) => {
                const password = tabForm.querySelector('[name="password"]');
                return password && password.value !== v ? 'Passwords do not match.' : '';
            },
            answer1: answerRule('Security answer 1'),
            answer2: answerRule('Security answer 2'),
            answer3: answerRule('Security answer 3'),
            consent: (v) => (v ? '' : 'You must agree to the Privacy Notice to register.'),
            captcha: (v) => (v ? '' : 'Please type the characters shown.'),
        };

        const groupOf = (field) => field.closest('.form-group') || field.closest('.field');

        const showError = (field, message) => {
            const group = groupOf(field);
            if (!group) return;
            let box = group.querySelector('[data-js-error]');
            if (!message) {
                if (box) box.remove();
                field.classList.remove('has-error');
                return;
            }
            if (!box) {
                box = document.createElement('div');
                box.className = 'field-error';
                box.setAttribute('data-js-error', '');
                group.appendChild(box);
            }
            box.textContent = message;
            field.classList.add('has-error');
        };

        const checkField = (field) => {
            const value = field.type === 'checkbox' ? (field.checked ? '1' : '') : field.value.trim();
            const rule = rules[field.name];
            const message = rule ? rule(value) : (field.required && value === '' ? 'This field is required.' : '');
            showError(field, message);
            return message;
        };

        const fieldsOf = (panel) => Array.from(panel.querySelectorAll('input, select, textarea'))
            .filter((field) => field.name && field.type !== 'hidden' && !field.closest('.hp-field'));

        const checkPanel = (panel) => {
            let first = null;
            fieldsOf(panel).forEach((field) => {
                if (checkField(field) && !first) first = field;
            });
            return first;
        };

        const flagTab = (name, hasError) => {
            const link = links.find((item) => item.dataset.tab === name);
            if (link) link.classList.toggle('has-error', hasError);
        };

        tabForm.querySelectorAll('[data-tab-next]').forEach((button) => {
            button.addEventListener('click', () => {
                const panel = button.closest('[data-panel]');
                const invalid = checkPanel(panel);
                flagTab(panel.dataset.panel, invalid !== null);
                if (invalid) {
                    invalid.focus();
                    return;
                }
                move(1);
            });
        });

        // Pressing Register while a tab is still unfinished: say it in a popup
        // and jump to the first tab that has a problem.
        const unfinishedPopup = document.createElement('div');
        unfinishedPopup.className = 'form-popup';
        unfinishedPopup.setAttribute('role', 'alert');
        unfinishedPopup.hidden = true;
        unfinishedPopup.innerHTML = '<div class="form-popup-box">'
            + '<span>Please complete your registration before we proceed.</span>'
            + '<button type="button" class="btn" data-popup-ok>OK</button></div>';
        document.body.appendChild(unfinishedPopup);

        let unfinishedTimer = null;
        const hideUnfinished = () => {
            clearTimeout(unfinishedTimer);
            unfinishedPopup.hidden = true;
        };
        const showUnfinished = () => {
            unfinishedPopup.hidden = false;
            clearTimeout(unfinishedTimer);
            unfinishedTimer = setTimeout(hideUnfinished, 6000);
        };
        unfinishedPopup.querySelector('[data-popup-ok]').addEventListener('click', hideUnfinished);
        // A click on the dimmed page behind the card, or Escape, closes it too
        unfinishedPopup.addEventListener('click', (event) => {
            if (event.target === unfinishedPopup) hideUnfinished();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !unfinishedPopup.hidden) hideUnfinished();
        });

        // Nothing is sent to the server until every tab passes
        tabForm.addEventListener('submit', (event) => {
            let firstPanel = null;
            let firstField = null;
            panels.forEach((panel) => {
                const invalid = checkPanel(panel);
                flagTab(panel.dataset.panel, invalid !== null);
                if (invalid && !firstPanel) {
                    firstPanel = panel;
                    firstField = invalid;
                }
            });
            if (!firstPanel) return;
            event.preventDefault();
            show(firstPanel.dataset.panel);
            showUnfinished();
            firstField.focus();
        });

        // Type to clear a message, leave the field to have it checked again
        tabForm.addEventListener('input', (event) => {
            if (event.target.matches('input, select')) {
                showError(event.target, '');
                hideUnfinished();
            }
        });
        tabForm.addEventListener('change', (event) => {
            if (event.target.matches('input, select')) checkField(event.target);
        });

        // Name Extension: only "Other" reveals the free-text box (handout 4.5)
        const extChoice = tabForm.querySelector('[name="extension_choice"]');
        const extOther = tabForm.querySelector('[name="extension_other"]');
        if (extChoice && extOther) {
            const syncExtension = () => {
                const other = extChoice.value === 'Other';
                extOther.hidden = !other;
                extOther.style.display = other ? '' : 'none';
                if (!other) {
                    extOther.value = '';
                    showError(extOther, '');
                }
            };
            extChoice.addEventListener('change', syncExtension);
            syncExtension();
        }

        // Live username availability, asked only once the format is valid (4.9)
        const userField = tabForm.querySelector('[name="username"]');
        const userEndpoint = tabForm.dataset.usernameEndpoint;
        if (userField && userEndpoint && userField.parentElement) {
            const hint = document.createElement('div');
            hint.className = 'field-hint';
            userField.parentElement.appendChild(hint);
            let timer = null;
            let asked = '';
            userField.addEventListener('input', () => {
                clearTimeout(timer);
                hint.className = 'field-hint';
                hint.textContent = '';
                const value = userField.value.trim();
                if (rules.username(value)) return;
                timer = setTimeout(() => {
                    if (value === asked) return;
                    asked = value;
                    fetch(userEndpoint + '?username=' + encodeURIComponent(value), {
                        headers: { 'X-Requested-With': 'fetch' },
                    })
                        .then((response) => (response.ok ? response.json() : null))
                        .then((data) => {
                            if (!data || data.available === null) return;
                            if (userField.value.trim() !== value) return;
                            hint.textContent = data.message;
                            hint.className = 'field-hint ' + (data.available ? 'hint-ok' : 'hint-bad');
                        })
                        .catch(() => {});
                }, 400);
            });
        }
    }

    // OTP resend cooldown (handout 6.2): the server says how long is left
    document.querySelectorAll('[data-resend]').forEach((button) => {
        let wait = parseInt(button.dataset.wait || '0', 10);
        if (!(wait > 0)) return;
        const label = button.dataset.resendLabel || button.textContent.trim();
        button.disabled = true;
        const tick = () => {
            if (wait <= 0) {
                button.disabled = false;
                button.textContent = label;
                return;
            }
            button.textContent = label + ' (' + wait + 's)';
            wait--;
            setTimeout(tick, 1000);
        };
        tick();
    });

    // Idle session warning one minute before the server-side timeout (8.4)
    const idleMinutes = parseInt(document.body.dataset.idleMinutes || '0', 10);
    if (idleMinutes > 0) {
        const logoutUrl = document.body.dataset.idleLogout || 'auth/logout.php';
        const limitMs = idleMinutes * 60 * 1000;
        const warnMs = 60 * 1000;
        let last = Date.now();
        let warned = false;

        const toast = document.createElement('div');
        toast.className = 'idle-warning';
        toast.hidden = true;
        toast.innerHTML = '<strong>Still there?</strong>'
            + '<span>Your session closes in <b data-idle-count>60</b> seconds.</span>'
            + '<button type="button" class="btn" data-idle-stay>Stay logged in</button>';
        document.body.appendChild(toast);
        const counter = toast.querySelector('[data-idle-count]');
        const stay = toast.querySelector('[data-idle-stay]');

        const touched = () => {
            last = Date.now();
            if (warned) {
                warned = false;
                toast.hidden = true;
            }
        };
        ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach((name) => {
            window.addEventListener(name, touched, { passive: true });
        });
        stay.addEventListener('click', () => {
            window.location.reload();
        });

        setInterval(() => {
            const left = limitMs - (Date.now() - last);
            if (left <= 0) {
                window.location.href = logoutUrl;
                return;
            }
            if (left <= warnMs) {
                warned = true;
                toast.hidden = false;
                if (counter) counter.textContent = String(Math.ceil(left / 1000));
            }
        }, 1000);
    }
});
