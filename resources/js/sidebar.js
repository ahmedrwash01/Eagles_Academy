export function registerSidebarStore(Alpine) {
  Alpine.store('sidebar', {
    open: false,
    collapsed: localStorage.getItem('ea_sidebar_collapsed') === '1',

    toggle() {
      this.open = !this.open;
    },

    toggleCollapse() {
      this.collapsed = !this.collapsed;
      localStorage.setItem('ea_sidebar_collapsed', this.collapsed ? '1' : '0');
    },

    show() {
      this.open = true;
    },

    close() {
      this.open = false;
    },
  });
}

export function initSidebarScroll() {
  const nav = document.querySelector('[data-sidebar-nav]');
  if (!(nav instanceof HTMLElement)) {
    return;
  }

  const key = 'ea_sidebar_scroll';
  const saved = sessionStorage.getItem(key);
  if (saved !== null) {
    const top = Number.parseInt(saved, 10);
    if (!Number.isNaN(top)) {
      nav.scrollTop = top;
    }
  }

  const active = nav.querySelector('[aria-current="page"]');
  if (active instanceof HTMLElement) {
    const navRect = nav.getBoundingClientRect();
    const itemRect = active.getBoundingClientRect();
    if (itemRect.top < navRect.top || itemRect.bottom > navRect.bottom) {
      active.scrollIntoView({ block: 'nearest' });
    }
  }

  const save = () => sessionStorage.setItem(key, String(nav.scrollTop));
  nav.addEventListener('scroll', save, { passive: true });
  nav.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', save);
  });
}
