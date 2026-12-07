/** @author Edison Wong Ka Wang (25WMR09826) - User & Enrollment Module */
(() => {
    const data = window.crmsEnrollmentOptions;
    if (!data || !data.available) return;
    const el = id => document.getElementById(id);
    const normalize = value => String(value).trim().toLowerCase();
    const year = el('year');
    const semester = el('semester');
    const courseLabel = c => `${c.courseCode} — ${c.courseName}`;
    let groups = [];

    function combo(inputId, hiddenId, menuId, getRows, label, key, changed) {
        const input = el(inputId), hidden = el(hiddenId), menu = el(menuId);
        let visible = [], highlighted = -1;
        const find = () => getRows().find(row => [label(row), row[key], row.courseCode]
            .filter(Boolean).some(value => normalize(value) === normalize(input.value)));
        function close() {
            menu.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
        }
        function select(row) {
            hidden.value = row[key];
            input.value = label(row);
            input.setCustomValidity('');
            close();
            changed();
        }
        function render(all = false) {
            if (input.disabled) return;
            const selected = getRows().find(row => row[key] === hidden.value);
            const term = all || (selected && input.value === label(selected)) ? '' : normalize(input.value);
            visible = getRows().filter(row => normalize(`${label(row)} ${row[key]}`).includes(term));
            highlighted = -1;
            menu.replaceChildren();
            if (!visible.length) {
                const empty = document.createElement('div');
                empty.className = 'enrollment-combobox-empty';
                empty.textContent = 'No matching options';
                menu.append(empty);
            }
            visible.forEach((row, index) => {
                const option = document.createElement('div');
                option.id = `${menuId}-${index}`;
                option.className = 'enrollment-combobox-option';
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', String(row[key] === hidden.value));
                option.textContent = label(row);
                option.addEventListener('mousedown', event => event.preventDefault());
                option.addEventListener('click', () => select(row));
                menu.append(option);
            });
            menu.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            input.removeAttribute('aria-activedescendant');
        }
        input.addEventListener('focus', () => render(true));
        input.addEventListener('click', () => render(true));
        input.addEventListener('input', () => {
            const row = find();
            hidden.value = row ? row[key] : '';
            input.setCustomValidity(row ? '' : 'Choose an option from the list.');
            changed();
            render();
        });
        input.addEventListener('blur', () => {
            const row = getRows().find(row => row[key] === hidden.value);
            if (row) input.value = label(row);
            close();
        });
        input.addEventListener('keydown', event => {
            if (event.key === 'Escape') { close(); return; }
            if (['ArrowDown', 'ArrowUp'].includes(event.key)) {
                event.preventDefault();
                if (menu.hidden) render(true);
                if (!visible.length) return;
                highlighted = (highlighted + (event.key === 'ArrowDown' ? 1 : -1) + visible.length) % visible.length;
                [...menu.children].forEach((option, index) => option.classList.toggle('is-highlighted', index === highlighted));
                input.setAttribute('aria-activedescendant', `${menuId}-${highlighted}`);
                menu.children[highlighted].scrollIntoView({block: 'nearest'});
            } else if (event.key === 'Enter' && !menu.hidden) {
                event.preventDefault();
                if (highlighted >= 0) select(visible[highlighted]);
                else if (visible.length === 1) select(visible[0]);
            }
        });
        const initial = getRows().find(row => row[key] === hidden.value);
        if (initial) input.value = label(initial);
        return {input, hidden, close};
    }

    const programme = combo('programme-search', 'courseId', 'programme-options', () => data.courses, courseLabel, 'courseId', refreshGroups);
    const group = combo('group-search', 'classGroupId', 'group-options', () => groups, g => g.groupCode, 'classGroupId', () => {});
    function refreshGroups() {
        const ready = !!programme.hidden.value && year.value !== '' && year.checkValidity() && semester.value !== '';
        groups = ready ? data.groups.filter(g => g.courseId === programme.hidden.value
            && Number(g.year) === Number(year.value) && Number(g.semester) === Number(semester.value)) : [];
        const previous = groups.find(g => g.classGroupId === group.hidden.value);
        group.hidden.value = previous ? previous.classGroupId : '';
        group.input.value = previous ? previous.groupCode : '';
        group.input.disabled = !ready || groups.length === 0;
        group.input.placeholder = !ready ? 'Choose programme and term first' : groups.length ? 'Select or search class group' : 'No matching class groups';
        group.input.setCustomValidity(previous ? '' : 'Choose a matching class group.');
        group.close();
        el('group-help').textContent = ready ? `${groups.length} matching ${groups.length === 1 ? 'group' : 'groups'}` : '';
        el('enrollment-submit').disabled = group.input.disabled;
    }
    year.addEventListener('input', refreshGroups);
    semester.addEventListener('change', refreshGroups);
    refreshGroups();
})();
