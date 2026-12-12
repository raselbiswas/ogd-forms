(function () {
    var tabLinks = document.querySelectorAll('.fl-tabs .nav-tab');
    tabLinks.forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            tabLinks.forEach(function (l) {
                l.classList.remove('nav-tab-active');
            });
            link.classList.add('nav-tab-active');
            document.querySelectorAll('.fl-tab-panel').forEach(function (panel) {
                panel.style.display = 'none';
            });
            var target = document.getElementById('fl-tab-' + link.dataset.tab);
            if (target) {
                target.style.display = 'block';
            }
        });
    });

    var fields = [];
    var selected = -1;
    var uid = 0;

    var canvas = document.getElementById('fl-canvas');
    var emptyNote = document.getElementById('fl-canvas-empty');
    var propsBody = document.getElementById('fl-props-body');
    var jsonInput = document.getElementById('fl-fields-json');
    var form = document.getElementById('fl-builder-form');

    var typeNames = {
        text: 'Text',
        email: 'Email',
        number: 'Number',
        textarea: 'Textarea',
        select: 'Dropdown',
        checkbox: 'Checkboxes',
        radio: 'Radio Buttons'
    };

    var defaultLabels = {
        text: 'Text',
        email: 'Email',
        number: 'Number',
        textarea: 'Message',
        select: 'Dropdown',
        checkbox: 'Checkboxes',
        radio: 'Choices'
    };

    var choiceTypes = { select: true, checkbox: true, radio: true };

    function nextId() {
        uid += 1;
        return 'f' + Date.now().toString(36) + uid;
    }

    function addField(type) {
        var field = {
            id: nextId(),
            type: type,
            label: defaultLabels[type] || type,
            required: false,
            placeholder: '',
            default_value: '',
            default_option: '',
            options: choiceTypes[type] ? ['Option 1', 'Option 2'] : []
        };
        fields.push(field);
        selected = fields.length - 1;
        render();
    }

    function render() {
        canvas.innerHTML = '';
        fields.forEach(function (field, i) {
            var row = document.createElement('div');
            row.className = 'fl-row' + (i === selected ? ' fl-row-active' : '');
            row.draggable = true;
            row.dataset.index = i;

            var type = document.createElement('span');
            type.className = 'fl-row-type';
            type.textContent = typeNames[field.type] || field.type;

            var label = document.createElement('span');
            label.className = 'fl-row-label';
            label.textContent = field.label + (field.required ? ' *' : '');

            var del = document.createElement('button');
            del.type = 'button';
            del.className = 'fl-row-del';
            del.textContent = '×';
            del.title = 'Delete field';
            del.addEventListener('click', function (e) {
                e.stopPropagation();
                fields.splice(i, 1);
                if (selected >= fields.length) {
                    selected = fields.length - 1;
                }
                render();
            });

            row.appendChild(type);
            row.appendChild(label);
            row.appendChild(del);
            row.addEventListener('click', function () {
                selected = i;
                render();
            });
            row.addEventListener('dragstart', function (e) {
                e.dataTransfer.setData('text/plain', 'row:' + i);
                e.dataTransfer.effectAllowed = 'move';
            });
            row.addEventListener('dragover', function (e) {
                e.preventDefault();
            });
            row.addEventListener('drop', function (e) {
                e.preventDefault();
                var data = e.dataTransfer.getData('text/plain');
                handleDrop(data, i);
            });

            canvas.appendChild(row);
        });

        emptyNote.style.display = fields.length ? 'none' : 'block';
        renderProps();
        syncJson();
    }

    function handleDrop(data, targetIndex) {
        if (!data) {
            return;
        }
        if (data.indexOf('add:') === 0) {
            var type = data.substring(4);
            var field = {
                id: nextId(),
                type: type,
                label: defaultLabels[type] || type,
                required: false,
                placeholder: '',
                default_value: '',
                default_option: '',
                options: choiceTypes[type] ? ['Option 1', 'Option 2'] : []
            };
            var at = typeof targetIndex === 'number' ? targetIndex : fields.length;
            fields.splice(at, 0, field);
            selected = at;
            render();
        } else if (data.indexOf('row:') === 0) {
            var from = parseInt(data.substring(4), 10);
            var to = typeof targetIndex === 'number' ? targetIndex : fields.length - 1;
            if (!isNaN(from) && from !== to) {
                var moved = fields.splice(from, 1)[0];
                fields.splice(to, 0, moved);
                selected = to;
                render();
            }
        }
    }

    function renderProps() {
        propsBody.innerHTML = '';
        if (selected < 0 || !fields[selected]) {
            var p = document.createElement('p');
            p.className = 'description';
            p.textContent = 'Select a field to edit its settings.';
            propsBody.appendChild(p);
            return;
        }
        var field = fields[selected];
        var fillDefaultOptions = function () {};

        function addRow(labelText, input) {
            var wrap = document.createElement('div');
            wrap.className = 'fl-prop';
            var lab = document.createElement('label');
            lab.textContent = labelText;
            wrap.appendChild(lab);
            wrap.appendChild(input);
            propsBody.appendChild(wrap);
        }

        function updateRowLabel() {
            var row = canvas.children[selected];
            if (row) {
                var lab = row.querySelector('.fl-row-label');
                if (lab) {
                    lab.textContent = field.label + (field.required ? ' *' : '');
                }
            }
        }

        var labelInput = document.createElement('input');
        labelInput.type = 'text';
        labelInput.value = field.label;
        labelInput.addEventListener('input', function () {
            field.label = labelInput.value;
            updateRowLabel();
            syncJson();
        });
        addRow('Label', labelInput);

        var phInput = document.createElement('input');
        phInput.type = 'text';
        phInput.value = field.placeholder || '';
        phInput.addEventListener('input', function () {
            field.placeholder = phInput.value;
            syncJson();
        });
        addRow('Placeholder', phInput);

        var reqInput = document.createElement('input');
        reqInput.type = 'checkbox';
        reqInput.checked = !!field.required;
        var reqInput = document.createElement('input');
        reqInput.type = 'checkbox';
        reqInput.checked = !!field.required;
        reqInput.addEventListener('change', function () {
            field.required = reqInput.checked;
            updateRowLabel();
            syncJson();
        });
        addRow('Required', reqInput);

        var textTypes = { text: true, email: true, number: true, textarea: true };
        if (textTypes[field.type]) {
            var defInput = document.createElement('input');
            defInput.type = 'text';
            defInput.value = field.default_value || '';
            defInput.addEventListener('input', function () {
                field.default_value = defInput.value;
                syncJson();
            });
            addRow('Default Value', defInput);
        }

        if (choiceTypes[field.type]) {
            var optInput = document.createElement('textarea');
            optInput.rows = 5;
            optInput.value = (field.options || []).join('\n');
            optInput.addEventListener('input', function () {
                field.options = optInput.value.split('\n').map(function (s) { return s.trim(); }).filter(function (s) { return s !== ''; });
                if (field.default_option && field.options.indexOf(field.default_option) === -1) {
                    field.default_option = '';
                }
                fillDefaultOptions();
                syncJson();
            });
            addRow('Options (one per line)', optInput);
        }

        if (field.type === 'select' || field.type === 'radio') {
            var defSelect = document.createElement('select');
            defSelect.addEventListener('change', function () {
                field.default_option = defSelect.value;
                syncJson();
            });
            fillDefaultOptions = function () {
                var current = field.default_option || '';
                defSelect.innerHTML = '';
                var none = document.createElement('option');
                none.value = '';
                none.textContent = '(None)';
                defSelect.appendChild(none);
                (field.options || []).forEach(function (opt) {
                    var o = document.createElement('option');
                    o.value = opt;
                    o.textContent = opt;
                    defSelect.appendChild(o);
                });
                defSelect.value = current;
            };
            fillDefaultOptions();
            addRow('Default Option', defSelect);
        }
    }

    function syncJson() {
        jsonInput.value = JSON.stringify(fields);
    }

    document.querySelectorAll('.fl-add-field').forEach(function (btn) {
        btn.addEventListener('click', function () {
            addField(btn.dataset.add);
        });
        btn.addEventListener('dragstart', function (e) {
            e.dataTransfer.setData('text/plain', 'add:' + btn.dataset.add);
            e.dataTransfer.effectAllowed = 'copy';
        });
    });

    canvas.addEventListener('dragover', function (e) {
        e.preventDefault();
    });
    canvas.addEventListener('drop', function (e) {
        e.preventDefault();
        if (e.target === canvas) {
            handleDrop(e.dataTransfer.getData('text/plain'), fields.length);
        }
    });

    form.addEventListener('submit', function () {
        syncJson();
    });

    if (Array.isArray(window.ogdFormsInitialFields)) {
        fields = window.ogdFormsInitialFields;
        selected = fields.length ? 0 : -1;
    }
    render();
})();
