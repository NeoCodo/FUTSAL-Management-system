// assets/js/main.js

// Toggle a hidden edit panel into view and fill it with row data.
function openEditPanel(panelId, fields) {
    const panel = document.getElementById(panelId);
    if (!panel) return;
    panel.style.display = 'block';
    Object.keys(fields).forEach((key) => {
        const el = document.getElementById(key);
        if (el) el.value = fields[key];
    });
    panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function closeEditPanel(panelId) {
    const panel = document.getElementById(panelId);
    if (panel) panel.style.display = 'none';
}

// Auto-dismiss alerts after a few seconds.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.alert[data-autohide]').forEach((el) => {
        setTimeout(() => { el.style.transition = 'opacity .4s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 400); }, 4000);
    });

    // Auto-fill price when a court is chosen on the booking form.
    const courtSelect = document.getElementById('court_id');
    const priceOut = document.getElementById('courtPriceOut');
    if (courtSelect && priceOut) {
        const updatePrice = () => {
            const opt = courtSelect.options[courtSelect.selectedIndex];
            priceOut.textContent = opt ? opt.dataset.price : '0';
        };
        courtSelect.addEventListener('change', updatePrice);
        updatePrice();
    }
});
