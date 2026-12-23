(() => {
    const dialog = document.getElementById('care-form-dialog');
    const topic = document.querySelector('#care-topic');
    const message = document.querySelector('#noidung');
    const count = document.querySelector('[data-contact-count]');

    const openModal = (selectedTopic) => {
        if (!dialog) return;
        if (selectedTopic && topic) topic.value = selectedTopic;
        if (typeof dialog.showModal === 'function' && !dialog.open) dialog.showModal();
        topic?.focus();
    };

    document.querySelectorAll('[data-care-open-modal]').forEach((btn) => {
        btn.addEventListener('click', () => openModal());
    });

    document.querySelectorAll('[data-contact-topic]').forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            openModal(trigger.dataset.contactTopic);
        });
    });

    dialog?.querySelectorAll('[data-care-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => dialog.close());
    });

    dialog?.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });

    if (dialog && (dialog.hasAttribute('data-care-autoopen') || location.hash === '#contact-form')) {
        openModal();
    }

    if (message && count) {
        const updateCount = () => {
            count.textContent = `${message.value.length.toLocaleString('vi-VN')} / 2.000`;
        };
        message.addEventListener('input', updateCount);
        updateCount();
    }
})();
