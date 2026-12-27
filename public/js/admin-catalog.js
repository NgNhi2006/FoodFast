(() => {
    const entries = document.querySelectorAll('.audit-detail details');
    if (entries.length) {
        const narrow = matchMedia('(max-width: 900px)');
        const setLayout = () => entries.forEach(item => { item.open = !narrow.matches; });
        narrow.addEventListener('change', setLayout);
        setLayout();
    }

    document.querySelectorAll('[data-price-preview]').forEach(output => {
        const input = document.getElementById(output.dataset.pricePreview);
        const render = () => {
            const price = input.valueAsNumber;
            output.textContent = input.validity.valid && Number.isFinite(price)
                ? (price * 1000).toLocaleString('vi-VN') + 'đ' : '';
        };
        input.addEventListener('input', render);
        render();
    });

    const select = document.querySelector('[data-address-select]');
    if (!select) return;

    const picker = select.closest('[data-address-picker]');
    const fields = select.form.elements;
    const account = fields.namedItem('customer');
    const updateRecipient = () => {
        const data = select.selectedOptions[0].dataset;
        fields.namedItem('name').value = data.recipient || '';
        fields.namedItem('tel').value = data.phone || '';
        fields.namedItem('address').value = data.address || '';
    };
    const matchCustomer = () => {
        picker.hidden = account.value.trim() !== select.dataset.account;
        if (picker.hidden && select.value) {
            select.value = '';
            updateRecipient();
            fields.namedItem('email').value = '';
        }
    };
    select.addEventListener('change', updateRecipient);
    account.addEventListener('input', matchCustomer);
    matchCustomer();
})();
