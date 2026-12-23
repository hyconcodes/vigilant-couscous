import './theme';
import './beth';
import './flex-pass';

const closeMenus = () => {
    document.querySelectorAll('[data-public-menu][open]').forEach((menu) => {
        menu.open = false;
    });
};

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeMenus();
});

document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-public-menu][open]').forEach((menu) => {
        if (!menu.contains(event.target)) menu.open = false;
    });

    const unavailable = event.target.closest('[data-google-unavailable]');
    if (!unavailable) return;

    const note = unavailable.parentElement?.querySelector('[data-google-note]');
    if (note) note.hidden = false;

    const goal = document.querySelector('[data-goal-input]');
    if (goal) goal.focus();
});
