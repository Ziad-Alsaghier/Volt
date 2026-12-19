import './volt-character-3d';

/**
 * Volt Obsidian Kinetic — Interactive UI Controller
 * Handles Dark/Light/System theme switching, RTL/LTR preview toggle,
 * responsive off-canvas navigation drawer, and desktop sidebar collapse.
 */

const THEME_KEY = 'volt_theme';
const DIR_KEY = 'volt_dir';

function applyTheme(mode) {
    const html = document.documentElement;
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = mode === 'dark' || (mode === 'system' && prefersDark);

    html.classList.toggle('dark', isDark);
    html.dataset.themeMode = mode;

    document.querySelectorAll('[data-theme-btn]').forEach((btn) => {
        const active = btn.dataset.themeBtn === mode;
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        btn.classList.toggle('bg-surface-high', active);
        btn.classList.toggle('text-on-surface', active);
        btn.classList.toggle('text-on-surface-variant', !active);
    });
}

function applyDirection(dir) {
    const html = document.documentElement;
    const normalized = dir === 'rtl' ? 'rtl' : 'ltr';
    html.setAttribute('dir', normalized);
    html.setAttribute('lang', normalized === 'rtl' ? 'ar' : 'en');

    document.querySelectorAll('[data-dir-toggle]').forEach((btn) => {
        btn.setAttribute('aria-pressed', normalized === 'rtl' ? 'true' : 'false');
        const label = btn.querySelector('[data-dir-label]');
        if (label) {
            label.textContent = normalized === 'rtl' ? 'AR' : 'EN';
        }
    });
}

function initVoltShell() {
    // 1. Theme initialization (default: Obsidian dark)
    const savedTheme = localStorage.getItem(THEME_KEY) || 'dark';
    applyTheme(savedTheme);

    document.querySelectorAll('[data-theme-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const mode = btn.dataset.themeBtn;
            localStorage.setItem(THEME_KEY, mode);
            applyTheme(mode);
        });
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if ((localStorage.getItem(THEME_KEY) || 'dark') === 'system') {
            applyTheme('system');
        }
    });

    // 2. RTL / LTR Direction toggle
    const savedDir = localStorage.getItem(DIR_KEY);
    if (savedDir) {
        applyDirection(savedDir);
    }

    document.querySelectorAll('[data-dir-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const next = document.documentElement.getAttribute('dir') === 'rtl' ? 'ltr' : 'rtl';
            localStorage.setItem(DIR_KEY, next);
            applyDirection(next);
        });
    });

    // 3. Responsive Off-Canvas Sidebar Drawer (<1024px)
    const sidebar = document.getElementById('volt-sidebar');
    const backdrop = document.getElementById('volt-backdrop');
    const openBtn = document.getElementById('volt-drawer-open');
    const closeBtn = document.getElementById('volt-drawer-close');

    if (sidebar && backdrop) {
        const openDrawer = () => {
            sidebar.dataset.open = 'true';
            backdrop.classList.remove('hidden');
            openBtn?.setAttribute('aria-expanded', 'true');
            closeBtn?.focus();
        };

        const closeDrawer = () => {
            sidebar.dataset.open = 'false';
            backdrop.classList.add('hidden');
            openBtn?.setAttribute('aria-expanded', 'false');
            openBtn?.focus();
        };

        openBtn?.addEventListener('click', openDrawer);
        closeBtn?.addEventListener('click', closeDrawer);
        backdrop.addEventListener('click', closeDrawer);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && sidebar.dataset.open === 'true') {
                closeDrawer();
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', initVoltShell);
