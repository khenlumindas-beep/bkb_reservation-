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

    // Green log-in notices ("Your session has ended", "code sent") clear
    // themselves after three seconds instead of sitting over the form.
    document.querySelectorAll('body.login-page-theme .notice-success, body.login-page-theme .notice-info').forEach((notice) => {
        const delay = parseInt(notice.dataset.autoDismiss || '3000', 10);
        if (!delay) return;
        setTimeout(() => {
            notice.classList.add('notice-dismissing');
            setTimeout(() => notice.remove(), 250);
        }, delay);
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

    // Lockout countdown: the whole form goes dead while locked
    const lockForm = document.getElementById('loginForm');
    const lockBanner = document.getElementById('lockBanner');
    const lockCount = document.getElementById('lockCountdown');
    const lockText = lockBanner ? lockBanner.querySelector('.notice-text') : null;
    const lockIcon = lockBanner ? lockBanner.querySelector('.notice-icon svg') : null;
    if (lockForm && lockBanner && lockCount) {
        let seconds = parseInt(lockBanner.dataset.seconds || '0', 10);
        // Every control in the form is switched off during the lock - the text
        // fields, the eye toggle, the CAPTCHA refresh and "Remember username" -
        // so nothing can be typed, revealed or entered until the countdown ends.
        // The fields are already printed disabled while the lock is running;
        // the countdown below is what gives them back.
        const controls = Array.from(lockForm.querySelectorAll('input, button, select, textarea'));
        // The links beside the form would carry the visitor away from the lock
        // screen, so they are paused for as long as the countdown runs.
        const sideLinks = Array.from(document.querySelectorAll('.login-foot a, .forgot-link'));
        const freeze = () => {
            controls.forEach((control) => {
                control.disabled = true;
            });
            sideLinks.forEach((link) => {
                link.setAttribute('aria-disabled', 'true');
                link.style.pointerEvents = 'none';
                link.style.opacity = '0.5';
            });
        };
        const thaw = () => {
            controls.forEach((control) => {
                control.disabled = false;
            });
            sideLinks.forEach((link) => {
                link.removeAttribute('aria-disabled');
                link.style.pointerEvents = '';
                link.style.opacity = '';
            });
        };

        // Back is held as well: the browser could otherwise restore a cached
        // copy of the form and let a locked account try again. One history entry
        // is kept in front of the page, and every Back press is answered by
        // putting it back, so the lock screen stays put until time is up.
        const holdBack = () => {
            history.pushState({ bkbLock: true }, '', location.href);
        };
        let backHeld = false;
        const lock = () => {
            freeze();
            if (backHeld) return;
            backHeld = true;
            holdBack();
            window.addEventListener('popstate', holdBack);
        };
        const unlock = () => {
            thaw();
            if (!backHeld) return;
            backHeld = false;
            window.removeEventListener('popstate', holdBack);
            // Hand the Back button back: the entry the lock added is dropped, so
            // pressing Back leaves this page the way it normally would.
            history.back();
        };

        if (seconds > 0) lock();
        // A disabled button alone does not stop the form: pressing Enter inside
        // a field would still send it. While the lock is running the whole
        // form refuses to submit, so a locked account cannot log in.
        lockForm.addEventListener('submit', (event) => {
            if (seconds > 0) event.preventDefault();
        });
        const timer = setInterval(() => {
            seconds--;
            if (seconds <= 0) {
                clearInterval(timer);
                lockCount.textContent = '0';
                // The message turns into a confirmation instead of disappearing
                lockBanner.classList.replace('notice-error', 'notice-success');
                lockBanner.setAttribute('role', 'status');
                if (lockIcon && lockBanner.dataset.iconOk) {
                    lockIcon.innerHTML = lockBanner.dataset.iconOk;
                }
                if (lockText) lockText.textContent = 'You can try again now.';
                unlock();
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
            // A lower-case start is named right away, even on the first keystroke:
            // the rule the player needs to fix comes before the length check.
            if (/^[a-z]/.test(value)) return 'First letter of your name must be capital.';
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
            if (/^[a-z]/.test(value)) return label + ' must start with a capital letter.';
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

        // The account owner picks three different questions from the bank.
        const questionRule = (slot) => (value) => {
            if (!value) return 'Please choose a security question.';
            for (let other = 1; other <= 3; other++) {
                if (other === slot) continue;
                const select = tabForm.querySelector('[name="question' + other + '"]');
                if (select && select.value && select.value === value) {
                    return 'Please choose three different questions.';
                }
            }
            return '';
        };

        const rules = {
            registration_id: (v) => {
                if (!v) return 'ID Number is required.';
                if (/[A-Za-z]/.test(v)) return 'ID Number must contain numbers only. Letters are not allowed.';
                if (v.indexOf(' ') !== -1) return 'ID Number must not contain spaces.';
                return /^\d{4}-\d{4}$/.test(v) ? '' : 'ID Number must follow the format xxxx-xxxx.';
            },
            first_name: nameRule('First Name', true),
            // Middle Name is optional, but it still has to be a proper name:
            // a capital first letter and Title Case, never digits or symbols.
            middle_name: (v) => {
                if (!v) return '';
                if (/^[a-z]/.test(v)) return 'Middle Name must start with a capital letter.';
                if (v.length < 2) return 'Middle Name must be at least 2 characters.';
                if (/[0-9]/.test(v)) return 'Numbers are not allowed in Middle Name.';
                if (/[^A-Za-z ]/.test(v)) return 'Special characters are not allowed in Middle Name.';
                if (v.indexOf('  ') !== -1) return 'Double space is not allowed.';
                if (/([A-Za-z])\1\1/.test(v)) return 'Three consecutive identical letters are not allowed.';
                if (v.length > limits.nameMax) return 'Middle Name must be at most ' + limits.nameMax + ' characters.';
                if (!titleCase.test(v)) return 'Middle Name must be in Title Case.';
                return '';
            },
            family_name: nameRule('Family Name', true),
            extension_choice: () => '',
            extension_other: (v) => {
                const choice = tabForm.querySelector('[name="extension_choice"]');
                if (!choice || choice.value !== 'Other') return '';
                if (!v) return 'Please type your name extension.';
                if (!/^[A-Za-z]{1,5}\.?$/.test(v)) return 'Name Extension may contain letters only.';
                if (!/^[A-Z]/.test(v)) return 'Name Extension must start with a capital letter.';
                return '';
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
                if (/^[a-z]/.test(v)) return 'Purok / Street must start with a capital letter.';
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
                if (v.indexOf('  ') !== -1) return 'Double space is not allowed.';
                if (v.length < limits.passMin) return 'Password must be at least ' + limits.passMin + ' characters.';
                if (v.length > 64) return 'Password must be at most 64 characters.';
                return /[A-Za-z]/.test(v) && /[0-9]/.test(v) ? '' : 'Password is too weak. Use letters and numbers.';
            },
            password_confirm: (v) => {
                const password = tabForm.querySelector('[name="password"]');
                return password && password.value !== v ? 'Passwords do not match.' : '';
            },
            question1: questionRule(1),
            question2: questionRule(2),
            question3: questionRule(3),
            answer1: answerRule('Security answer 1'),
            answer2: answerRule('Security answer 2'),
            answer3: answerRule('Security answer 3'),
            consent: (v) => (v ? '' : 'You must agree to the Privacy Notice to register.'),
            captcha: (v) => (v ? '' : 'Please type the characters shown.'),
        };

        const groupOf = (field) => field.closest('.form-group') || field.closest('.field') || field.closest('.finish-left');

        // Every field has one reserved error lane rendered by PHP; the message
        // goes there, so showing or clearing it never moves the layout.
        const showError = (field, message) => {
            const group = groupOf(field);
            if (!group) return;
            const slot = group.querySelector('[data-error-for="' + field.name + '"]');
            if (!slot) return;
            if (!message) {
                slot.innerHTML = '';
                field.classList.remove('has-error');
                return;
            }
            slot.innerHTML = '';
            const box = document.createElement('div');
            box.className = 'field-error';
            box.textContent = message;
            slot.appendChild(box);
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

        // Pressing Register while a tab is still unfinished: say it in a dialog
        // and jump to the first tab that has a problem.
        const unfinishedPopup = document.createElement('div');
        unfinishedPopup.className = 'form-popup';
        unfinishedPopup.setAttribute('role', 'alertdialog');
        unfinishedPopup.setAttribute('aria-modal', 'true');
        unfinishedPopup.setAttribute('aria-label', 'Registration is not finished');
        unfinishedPopup.hidden = true;
        unfinishedPopup.innerHTML = '<div class="form-popup-box">'
            + '<span class="notice-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/></svg></span>'
            + '<p class="form-popup-text">Please complete your registration before we proceed.</p>'
            + '<button type="button" class="btn" data-popup-ok>OK</button></div>';
        document.body.appendChild(unfinishedPopup);

        const unfinishedOk = unfinishedPopup.querySelector('[data-popup-ok]');
        let unfinishedReturnFocus = null;
        const hideUnfinished = () => {
            if (unfinishedPopup.hidden) return;
            unfinishedPopup.hidden = true;
            if (unfinishedReturnFocus && document.contains(unfinishedReturnFocus)) {
                unfinishedReturnFocus.focus();
            }
            unfinishedReturnFocus = null;
        };
        const showUnfinished = () => {
            unfinishedReturnFocus = document.activeElement;
            unfinishedPopup.hidden = false;
            unfinishedOk.focus();
        };
        unfinishedOk.addEventListener('click', hideUnfinished);
        // A click on the dimmed page behind the card, or Escape, closes it too
        unfinishedPopup.addEventListener('click', (event) => {
            if (event.target === unfinishedPopup) hideUnfinished();
        });
        // aria-modal promises the page behind is inert: Tab stays on the one
        // button in the dialog instead of walking into the dimmed form.
        unfinishedPopup.addEventListener('keydown', (event) => {
            if (event.key === 'Tab') {
                event.preventDefault();
                unfinishedOk.focus();
            }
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
            firstField.focus();
            showUnfinished();
        });

        // Every field is checked on every keystroke, so the message appears,
        // updates or clears right away - no need to leave the field or submit.
        tabForm.addEventListener('input', (event) => {
            const field = event.target;
            if (!field.matches('input, select')) return;
            hideUnfinished();

            // While the box is empty the user is still typing (or clearing it),
            // so "required" waits for blur/Continue instead of flashing.
            if (field.value.trim() === '') {
                showError(field, '');
                return;
            }
            checkField(field);
        });
        tabForm.addEventListener('focusout', (event) => {
            if (event.target.matches('input, select')) checkField(event.target);
        });
        tabForm.addEventListener('change', (event) => {
            if (event.target.matches('input, select')) checkField(event.target);
        });

        // Choosing a question can create or fix a duplicate, so re-check all
        // three selects as soon as one of them changes.
        const questionSelects = ['question1', 'question2', 'question3']
            .map((name) => tabForm.querySelector('[name="' + name + '"]'))
            .filter(Boolean);
        questionSelects.forEach((select) => {
            select.addEventListener('change', () => {
                questionSelects.forEach((other) => {
                    if (other.value) checkField(other);
                });
            });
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

        // The ID Number is validated as typed (see the input handler above), so
        // a letter gets the "numbers only" message instead of being dropped.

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

    // Idle session prompt (8.4): after 30 seconds without touching the page the
    // End Session message appears and counts down the time left until the seeded
    // idle timeout. The session itself still ends on the seeded minutes - the
    // early prompt only makes the warning easy to show during the demo.
    const idleMinutes = parseInt(document.body.dataset.idleMinutes || '0', 10);
    if (idleMinutes > 0) {
        const logoutUrl = document.body.dataset.idleLogout || 'auth/logout.php';
        const serverLimitMs = idleMinutes * 60 * 1000;
        const promptMs = parseInt(document.body.dataset.idlePrompt || '30', 10) * 1000;
        // The session has really ended, so say so on the way out.
        const endUrl = logoutUrl + (logoutUrl.indexOf('?') === -1 ? '?end=1' : '&end=1');

        let last = Date.now();
        let promptAt = 0;
        let shown = false;

        const toast = document.createElement('div');
        toast.className = 'idle-warning';
        toast.hidden = true;
        toast.setAttribute('role', 'alertdialog');
        // Remaining time is shown as m:ss, e.g. 4:30 minutes left.
        const clock = (ms) => {
            const total = Math.max(0, Math.ceil(ms / 1000));
            const m = Math.floor(total / 60);
            const sec = total % 60;
            return m + ':' + String(sec).padStart(2, '0');
        };
        toast.innerHTML = '<strong>Are you still there?</strong>'
            + '<span>You have been inactive. Your session ends in <b data-idle-count>'
            + clock(serverLimitMs - promptMs) + '</b>.</span>'
            + '<div class="idle-warning-actions">'
            + '<button type="button" class="btn btn-ghost" data-idle-end>End session</button>'
            + '<button type="button" class="btn" data-idle-stay>Stay logged in</button>'
            + '</div>';
        document.body.appendChild(toast);
        const counter = toast.querySelector('[data-idle-count]');
        const stay = toast.querySelector('[data-idle-stay]');
        const end = toast.querySelector('[data-idle-end]');

        const touched = () => {
            // Once the warning is on screen it stays until "Stay logged in" is
            // pressed, so later movement must not refresh the idle clock (or
            // hide the message) behind it.
            if (shown) return;
            last = Date.now();
        };
        ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach((name) => {
            window.addEventListener(name, touched, { passive: true });
        });
        // Reloading is what tells the server the visitor is still present.
        stay.addEventListener('click', () => {
            window.location.reload();
        });
        if (end) {
            end.addEventListener('click', () => {
                window.location.href = endUrl;
            });
        }

        setInterval(() => {
            const now = Date.now();
            const idleFor = now - last;

            // Hard stop: never outlive the seeded server timeout.
            if (idleFor >= serverLimitMs) {
                window.location.href = endUrl;
                return;
            }

            // Nothing touched for the prompt window: show the message.
            if (!shown && idleFor >= promptMs) {
                shown = true;
                promptAt = now;
                toast.hidden = false;
            }

            if (shown && counter) {
                // Counts down to the seeded idle timeout, not to a shorter one.
                counter.textContent = clock(serverLimitMs - idleFor);
            }
        }, 250);
    }

    // Registration banner: cross-fade three arena photos every five seconds.
    const bannerSlides = Array.from(document.querySelectorAll('.register-banner-slide'));
    if (bannerSlides.length > 1) {
        const dots = Array.from(document.querySelectorAll('[data-banner-dot]'));
        const heroVideo = document.querySelector('.home-hero-video');
        const heroStage = document.querySelector('.home-hero-stage');
        const heroTrio = document.querySelector('.hero-glass-trio');
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let index = 0;
        let timer = null;
        let clipPlayed = false;

        // The clip slide leaves the five second rhythm: it plays once to the
        // end with the headline faded away, then the banner carries on.
        const videoSlide = heroVideo ? bannerSlides.find((slide) => slide.contains(heroVideo)) : null;
        const leaveVideo = () => {
            if (heroStage) heroStage.classList.remove('is-showing-video');
        };

        const showSlide = (next) => {
            index = (next + bannerSlides.length) % bannerSlides.length;
            bannerSlides.forEach((slide, i) => slide.classList.toggle('is-active', i === index));
            dots.forEach((dot, i) => dot.classList.toggle('is-active', i === index));
            // The frosted frames belong to the photo that follows the clip.
            if (heroTrio) heroTrio.classList.toggle('is-visible', clipPlayed && index === 0);
            if (!heroVideo) return;
            if (bannerSlides[index] === videoSlide) {
                clearInterval(timer);
                if (heroStage) heroStage.classList.add('is-showing-video');
                try { heroVideo.currentTime = 0; } catch (e) { /* not ready yet */ }
                const played = heroVideo.play();
                if (played && played.catch) {
                    played.catch(() => { leaveVideo(); start(); });
                }
            } else {
                heroVideo.pause();
                leaveVideo();
            }
        };
        const start = () => {
            if (reduceMotion) return;
            if (heroStage && heroStage.classList.contains('is-showing-video')) return;
            clearInterval(timer);
            timer = setInterval(() => showSlide(index + 1), 5000);
        };

        if (heroVideo) {
            heroVideo.addEventListener('ended', () => {
                // The photo comes straight back as the headline fades in, with
                // the frosted frames riding along.
                clipPlayed = true;
                leaveVideo();
                showSlide(index + 1);
                start();
            });
            heroVideo.addEventListener('error', () => {
                leaveVideo();
                start();
            });
        }

        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                showSlide(Number(dot.dataset.bannerDot));
                start();
            });
        });
        start();
    }

    // A short flame carries the visitor to the next page: real fire, drawn on
    // a canvas, climbs from the bottom edge while the browser moves on, and the
    // arriving page comes out of the last embers (inline hint in the header).
    // New tabs, downloads, confirm() links, dashboard pages and reduced-motion
    // visitors keep their ordinary click.
    const burn = document.querySelector('.page-burn');
    if (burn) {
        const quiet = window.matchMedia('(prefers-reduced-motion: reduce)');
        const LEAVING_MS = 620;
        let leaving = false;

        // The fire: soft sprites stacked additively, hottest at the base and
        // cooling to red as they climb. Driven by a timer, not frames: a
        // background tab never gets a frame and the page must not stay hidden.
        const canvas = burn.querySelector('.page-burn-canvas');
        let fire = null;

        if (canvas && canvas.getContext) {
            const ctx = canvas.getContext('2d');
            const sprite = (inner, mid, outer) => {
                const sheet = document.createElement('canvas');
                sheet.width = sheet.height = 64;
                const pen = sheet.getContext('2d');
                const grad = pen.createRadialGradient(32, 32, 0, 32, 32, 32);
                grad.addColorStop(0, inner);
                grad.addColorStop(0.42, mid);
                grad.addColorStop(1, outer);
                pen.fillStyle = grad;
                pen.fillRect(0, 0, 64, 64);
                return sheet;
            };
            const palette = [
                sprite('rgba(255,255,246,1)', 'rgba(255,222,138,.8)', 'rgba(255,158,46,0)'),
                sprite('rgba(255,238,176,.98)', 'rgba(255,170,44,.72)', 'rgba(244,96,0,0)'),
                sprite('rgba(255,192,92,.92)', 'rgba(252,98,12,.6)', 'rgba(186,32,0,0)'),
                sprite('rgba(232,116,44,.78)', 'rgba(198,42,0,.4)', 'rgba(88,10,0,0)'),
            ];
            let width = 0;
            let height = 0;
            let parts = [];
            let heat = 0;
            let emit = 0;
            let running = false;
            let frame = 0;
            let stamp = 0;
            let dying = false;

            const fit = () => {
                const ratio = Math.min(window.devicePixelRatio || 1, 2);
                width = burn.clientWidth || window.innerWidth;
                height = burn.clientHeight || window.innerHeight;
                canvas.width = Math.max(1, Math.round(width * ratio));
                canvas.height = Math.max(1, Math.round(height * ratio));
                ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
            };

            const puff = () => {
                parts.push({
                    x: width * (0.05 + Math.random() * 0.9),
                    y: height + 8 + Math.random() * 26,
                    vx: (Math.random() - 0.5) * 34,
                    vy: -(200 + Math.random() * 300) * (0.55 + heat),
                    r: 20 + Math.random() * 46,
                    age: 0,
                    life: 0.65 + Math.random() * 0.72,
                    sway: Math.random() * Math.PI * 2,
                });
            };

            const paint = (dt) => {
                ctx.clearRect(0, 0, width, height);
                ctx.globalCompositeOperation = 'lighter';

                if (heat > 0.01) {
                    const reach = Math.max(width, height) * 0.72;
                    const glow = ctx.createRadialGradient(width * 0.5, height + 60, 0, width * 0.5, height + 60, reach);
                    glow.addColorStop(0, 'rgba(255,196,92,' + (0.5 * heat).toFixed(3) + ')');
                    glow.addColorStop(0.4, 'rgba(255,104,12,' + (0.3 * heat).toFixed(3) + ')');
                    glow.addColorStop(1, 'rgba(0,0,0,0)');
                    ctx.fillStyle = glow;
                    ctx.fillRect(0, 0, width, height);
                }

                if (!dying || heat > 0.34) {
                    emit += dt * (50 + 190 * heat);
                    while (emit >= 1) { puff(); emit -= 1; }
                }

                for (let i = parts.length - 1; i >= 0; i -= 1) {
                    const p = parts[i];
                    p.age += dt;
                    if (p.age >= p.life) { parts.splice(i, 1); continue; }
                    const t = p.age / p.life;
                    p.sway += dt * 5.5;
                    p.x += (p.vx + Math.sin(p.sway) * 34) * dt;
                    p.y += p.vy * dt;
                    p.vy *= 0.988;
                    const size = p.r * (1 - t * 0.42);
                    ctx.globalAlpha = Math.max(0, Math.min(1, (1 - t) * 1.7 * (0.42 + heat * 0.58)));
                    ctx.drawImage(palette[Math.min(3, Math.floor(t * 4))], p.x - size, p.y - size, size * 2, size * 2);
                }
                ctx.globalAlpha = 1;
                ctx.globalCompositeOperation = 'source-over';
            };

            const stop = () => {
                running = false;
                clearInterval(frame);
                parts = [];
                heat = 0;
                ctx.clearRect(0, 0, width, height);
            };

            const tick = () => {
                const now = window.performance && window.performance.now ? window.performance.now() : Date.now();
                const dt = Math.min(0.05, Math.max(0.008, (now - stamp) / 1000));
                stamp = now;
                heat = dying ? Math.max(0, heat - dt / 0.62) : Math.min(1, heat + dt / 0.34);
                paint(dt);
                if (dying && heat <= 0.01 && parts.length === 0) stop();
            };

            const start = (mode) => {
                if (quiet.matches) return;
                fit();
                dying = mode === 'die';
                heat = dying ? 1 : 0;
                emit = 0;
                parts = [];
                stamp = window.performance && window.performance.now ? window.performance.now() : Date.now();
                if (running) return;
                running = true;
                frame = setInterval(tick, 33);
            };

            fire = { ignite: () => start('burn'), die: () => start('die'), stop };
        }

        // The page that has just arrived opens inside the fading embers.
        if (fire && burn.classList.contains('is-arriving')) {
            fire.die();
            window.setTimeout(() => fire.stop(), 2400);
        }

        document.addEventListener('click', (event) => {
            if (leaving || event.defaultPrevented || event.button !== 0) return;
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            if (quiet.matches) return;
            if (document.body.classList.contains('app-shell')) return;
            const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
            if (!link || link.target || link.hasAttribute('download')) return;
            if (link.hasAttribute('onclick') || link.hasAttribute('data-confirm') || link.closest('form')) return;
            const href = link.getAttribute('href');
            if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return;
            let url;
            try { url = new URL(link.href, location.href); } catch (e) { return; }
            if (url.origin !== location.origin) return;
            if (url.pathname === location.pathname && url.search === location.search) return;

            leaving = true;
            event.preventDefault();
            try { sessionStorage.setItem('pb-flame', '1'); } catch (e) { /* private mode */ }
            burn.classList.add('is-burning');
            if (fire) {
                fire.ignite();
                // A link that goes nowhere must not leave the screen on fire.
                window.setTimeout(() => fire.stop(), 2600);
            }
            window.setTimeout(() => { window.location.href = link.href; }, LEAVING_MS);
        }, true);
    }
});
