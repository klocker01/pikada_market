import { useEffect } from 'react';

/**
 * Shared behaviour of full-screen panels (side menu, search overlay):
 * the Escape key closes them, and the page behind can't scroll while open.
 */
export function useOverlay(onClose: () => void): void {
  useEffect(() => {
    function onKeyDown(event: KeyboardEvent) {
      if (event.key === 'Escape') onClose();
    }

    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    window.addEventListener('keydown', onKeyDown);

    // Cleanup when the panel closes: undo both changes.
    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener('keydown', onKeyDown);
    };
  }, [onClose]);
}
