(() => {
    'use strict';
    const dialog = document.querySelector('.staff-modal, .rs-confirm');
    let approved;
    // Resubmit through the original button to preserve action/status fields.
    document.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        const form = event.target;
        if (form.method !== 'post' || form.target === '_blank') return;
        if (form.hasAttribute('aria-busy')) {
            event.preventDefault();
            return;
        }
        if (form.dataset.confirm && approved !== form) {
            if (dialog?.showModal && form.requestSubmit) {
                event.preventDefault();
                dialog.querySelector('p').textContent = form.dataset.confirm;
                if (dialog.classList.contains('rs-confirm')) {
                    dialog.querySelector('[value=confirm]').textContent = event.submitter?.textContent.trim() || 'Confirm';
                }
                dialog.returnValue = '';
                dialog.addEventListener('close', () => {
                    if (dialog.returnValue !== 'confirm') return;
                    approved = form;
                    try { form.requestSubmit(event.submitter || undefined); }
                    finally { approved = null; }
                }, {once: true});
                dialog.showModal();
                return;
            }
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
                return;
            }
        }
        form.setAttribute('aria-busy', 'true');
        if (event.submitter) event.submitter.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[aria-busy], button[aria-busy]').forEach(el => el.removeAttribute('aria-busy'));
    });
})();
