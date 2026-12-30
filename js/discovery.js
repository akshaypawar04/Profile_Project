(() => {
    const filters = document.querySelector('.discover-filters');
    if (!filters) return;

    const compact = window.matchMedia('(max-width: 850px)');
    const updateLayout = () => { filters.open = !compact.matches; };
    updateLayout();
    compact.addEventListener('change', updateLayout);

    const minimum = filters.querySelector('input[name="min"]');
    const maximum = filters.querySelector('input[name="max"]');
    filters.addEventListener('input', () => {
        const reversed = maximum.valueAsNumber > 0 && minimum.valueAsNumber > maximum.valueAsNumber;
        maximum.setCustomValidity(reversed ? 'Enter an amount at least as high as the minimum budget.' : '');
    });
})();
