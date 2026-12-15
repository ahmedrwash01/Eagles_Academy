import Alpine from 'alpinejs';
import { registerThemeStore } from './theme';
import { initSidebarScroll, registerSidebarStore } from './sidebar';
import { registerToastStore } from './toast';
import { registerGuardianLookup } from './guardian-lookup';
import { registerCompetitionModal } from './competition-modal';
import { registerLineupEditor } from './lineup';
import { registerPos } from './pos/register';

window.Alpine = Alpine;

registerThemeStore(Alpine);
registerSidebarStore(Alpine);
registerToastStore(Alpine);
registerGuardianLookup(Alpine);
registerCompetitionModal(Alpine);
registerLineupEditor(Alpine);
registerPos(Alpine);

Alpine.start();
initSidebarScroll();

document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!(form instanceof HTMLFormElement) || form.method.toUpperCase() === 'GET') {
    return;
  }
  setTimeout(() => {
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
      btn.setAttribute('disabled', 'disabled');
    });
  }, 0);
});
