import { useEffect, type RefObject } from 'react';

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * Shared behaviour of full-screen panels (side menu, search overlay, filter panel):
 *  - the Escape key closes them;
 *  - the page behind can't scroll while open;
 *  - Tab and Shift+Tab stay inside the panel (a "focus trap"), so keyboard
 *    users can't wander into the page hidden behind it.
 * Moving focus back to the button that opened the panel is done by the
 * component that owns the button (see Header).
 */
export function useOverlay(onClose: () => void, panel?: RefObject<HTMLElement | null>): void {
  useEffect(() => {
    function onKeyDown(event: KeyboardEvent) {
      if (event.key === 'Escape') onClose();
      if (event.key === 'Tab' && panel?.current) keepFocusInside(event, panel.current);
    }

    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    window.addEventListener('keydown', onKeyDown);

    // Cleanup when the panel closes: undo both changes.
    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener('keydown', onKeyDown);
    };
  }, [onClose, panel]);
}

/** Tab on the last element goes to the first one, Shift+Tab on the first goes to the last. */
function keepFocusInside(event: KeyboardEvent, container: HTMLElement) {
  const elements = [...container.querySelectorAll<HTMLElement>(FOCUSABLE)].filter((element) => element.offsetParent !== null);
  if (elements.length === 0) return;

  const first = elements[0];
  const last = elements[elements.length - 1];
  const active = document.activeElement;

  if (!container.contains(active)) {
    event.preventDefault();
    first.focus();
  } else if (event.shiftKey && active === first) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && active === last) {
    event.preventDefault();
    first.focus();
  }
}
