const flexFormatMoney = (minor, symbol) => {
    const major = Math.trunc(minor / 100);
    const rest = minor % 100;
    const whole = major.toLocaleString('en-NG');

    return rest ? `${symbol}${whole}.${String(rest).padStart(2, '0')}` : `${symbol}${whole}`;
};

const flexDurationLabel = (hours) => {
    if (hours === 24) return '24 hours';
    if (hours % 24 === 0) return `${hours / 24} days`;

    return `${hours} hours`;
};

const flexCardValue = (card) => {
    const block = parseInt(card.dataset.blockHours || '24', 10);
    const min = parseInt(card.dataset.minHours || String(block), 10);
    const max = parseInt(card.dataset.maxHours || String(block), 10);
    const input = card.querySelector('[data-flex-input]');
    const parsed = parseInt(input?.value || String(min), 10);
    const hours = Number.isFinite(parsed) ? parsed : min;

    return { block, min, max, hours: Math.min(max, Math.max(min, hours)) };
};

const renderFlexCard = (card, hours) => {
    const { block, min, max } = flexCardValue(card);
    const rate = parseInt(card.dataset.rateMinor || '0', 10);
    const symbol = card.dataset.currencySymbol || '';
    const input = card.querySelector('[data-flex-input]');
    const price = card.querySelector('[data-flex-price]');
    const duration = card.querySelector('[data-flex-duration]');
    const label = card.querySelector('[data-flex-label]');
    const decrease = card.querySelector('[data-flex-decrease]');
    const increase = card.querySelector('[data-flex-increase]');
    const value = Math.min(max, Math.max(min, hours));

    if (input) input.value = value;
    if (price) price.textContent = flexFormatMoney(Math.round((value / block) * rate), symbol);
    if (duration) duration.textContent = flexDurationLabel(value);
    if (label) label.textContent = flexDurationLabel(value);
    if (decrease) decrease.disabled = value <= min;
    if (increase) increase.disabled = value >= max;
};

const initFlexPasses = (root = document) => {
    root.querySelectorAll('[data-flex-pass]').forEach((card) => {
        renderFlexCard(card, flexCardValue(card).hours);
    });
};

document.addEventListener('click', (event) => {
    const control = event.target.closest('[data-flex-increase], [data-flex-decrease]');

    if (!control) return;

    const card = control.closest('[data-flex-pass]');

    if (!card) return;

    const { block, hours, max } = flexCardValue(card);
    const next = control.hasAttribute('data-flex-increase') ? hours + block : hours - block;

    renderFlexCard(card, Math.min(max, next));
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initFlexPasses(), { once: true });
} else {
    initFlexPasses();
}

document.addEventListener('livewire:navigated', () => initFlexPasses());
