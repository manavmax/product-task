(() => {
    const form = document.getElementById('product-form');
    const alertBox = document.getElementById('alert');
    const tbody = document.querySelector('#products-table tbody');
    const grandTotal = document.getElementById('grand-total');
    const submitButton = document.getElementById('submit-button');
    const cancelButton = document.getElementById('cancel-button');
    const formTitle = document.getElementById('form-title');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const fields = ['name', 'quantity', 'price'];
    const money = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const integer = new Intl.NumberFormat('en-US');

    let products = [];
    let editingId = null;
    let alertTimer = null;

    async function request(url, method = 'GET', payload = null) {
        const response = await fetch(url, {
            method,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: payload ? JSON.stringify(payload) : null,
        });

        const body = await response.json().catch(() => ({}));

        if (!response.ok) {
            const error = new Error(body.message || 'Something went wrong. Please try again.');
            error.errors = body.errors || {};
            throw error;
        }

        return body;
    }

    function showAlert(message, type) {
        clearTimeout(alertTimer);
        alertBox.className = `alert alert-${type}`;
        alertBox.textContent = message;
        alertTimer = setTimeout(() => alertBox.classList.add('d-none'), 4000);
    }

    function clearErrors() {
        fields.forEach((field) => {
            const input = form.elements[field];
            input.classList.remove('is-invalid');
            input.parentElement.querySelector('.invalid-feedback').textContent = '';
        });
    }

    function showErrors(errors) {
        Object.entries(errors).forEach(([field, messages]) => {
            const input = form.elements[field];
            if (!input) {
                return;
            }
            input.classList.add('is-invalid');
            input.parentElement.querySelector('.invalid-feedback').textContent = messages[0];
        });
    }

    function cell(text, className = '') {
        const td = document.createElement('td');
        td.textContent = text;
        if (className) {
            td.className = className;
        }
        return td;
    }

    function render(payload) {
        products = payload.products;
        tbody.replaceChildren();

        if (products.length === 0) {
            const row = document.createElement('tr');
            const td = cell('No products submitted yet.', 'text-center text-muted py-4');
            td.colSpan = 6;
            row.appendChild(td);
            tbody.appendChild(row);
        }

        products.forEach((product) => {
            const row = document.createElement('tr');
            row.dataset.id = product.id;
            row.classList.toggle('is-editing', product.id === editingId);

            row.appendChild(cell(product.name));
            row.appendChild(cell(integer.format(product.quantity), 'text-end'));
            row.appendChild(cell(money.format(product.price), 'text-end'));
            row.appendChild(cell(product.submitted_at));
            row.appendChild(cell(money.format(product.total_value), 'text-end'));

            const actions = document.createElement('td');
            actions.className = 'text-center';
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm btn-outline-primary';
            button.dataset.action = 'edit';
            button.textContent = 'Edit';
            actions.appendChild(button);
            row.appendChild(actions);

            tbody.appendChild(row);
        });

        grandTotal.textContent = money.format(payload.grand_total);
    }

    function startEditing(product) {
        editingId = product.id;
        form.elements.name.value = product.name;
        form.elements.quantity.value = product.quantity;
        form.elements.price.value = product.price;
        formTitle.textContent = 'Edit product';
        submitButton.textContent = 'Update';
        cancelButton.classList.remove('d-none');
        clearErrors();
        tbody.querySelectorAll('tr').forEach((row) => {
            row.classList.toggle('is-editing', row.dataset.id === editingId);
        });
        form.elements.name.focus();
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function stopEditing() {
        editingId = null;
        form.reset();
        clearErrors();
        formTitle.textContent = 'Add a product';
        submitButton.textContent = 'Submit';
        cancelButton.classList.add('d-none');
        tbody.querySelectorAll('tr.is-editing').forEach((row) => row.classList.remove('is-editing'));
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();
        submitButton.disabled = true;

        const payload = {
            name: form.elements.name.value,
            quantity: form.elements.quantity.value,
            price: form.elements.price.value,
        };
        const updating = editingId !== null;

        try {
            const url = updating ? `${form.dataset.updateUrl}/${editingId}` : form.dataset.storeUrl;
            const result = await request(url, updating ? 'PUT' : 'POST', payload);
            stopEditing();
            render(result);
            showAlert(updating ? 'Product updated.' : 'Product added.', 'success');
        } catch (error) {
            showErrors(error.errors || {});
            showAlert(error.message, 'danger');
        } finally {
            submitButton.disabled = false;
        }
    });

    cancelButton.addEventListener('click', stopEditing);

    tbody.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action="edit"]');
        if (!button) {
            return;
        }
        const product = products.find((item) => item.id === button.closest('tr').dataset.id);
        if (product) {
            startEditing(product);
        }
    });

    request(form.dataset.listUrl)
        .then(render)
        .catch((error) => showAlert(error.message, 'danger'));
})();
