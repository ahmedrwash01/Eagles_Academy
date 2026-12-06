const STORAGE_KEY = 'ea-theme';

function resolveInitialTheme() {
  const stored = localStorage.getItem(STORAGE_KEY);
  if (stored === 'light' || stored === 'dark') {
    return stored;
  }

  return 'dark';
}

function applyTheme(theme) {
  document.documentElement.dataset.theme = theme;
}

export function registerThemeStore(Alpine) {
  Alpine.store('theme', {
    current: resolveInitialTheme(),

    init() {
      applyTheme(this.current);
    },

    toggle() {
      this.set(this.current === 'dark' ? 'light' : 'dark');
    },

    set(theme) {
      this.current = theme === 'dark' ? 'dark' : 'light';
      localStorage.setItem(STORAGE_KEY, this.current);
      applyTheme(this.current);
    },
  });
}
