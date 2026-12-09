import type { ReactNode } from 'react';

/**
 * Small inline SVG icons (24x24, drawn with lines in the current text colour).
 * Inline SVG = no icon library to download, and colour follows CSS `color`.
 * aria-hidden: icons are decoration; buttons get a text label instead.
 */

type IconProps = { size?: number; className?: string };

function Svg({ size = 24, className, children }: IconProps & { children: ReactNode }) {
  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={2}
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
      className={className}
    >
      {children}
    </svg>
  );
}

export const MenuIcon = (props: IconProps) => (
  <Svg {...props}><path d="M4 6h16M4 12h16M4 18h16" /></Svg>
);

export const SearchIcon = (props: IconProps) => (
  <Svg {...props}><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></Svg>
);

export const CartIcon = (props: IconProps) => (
  <Svg {...props}>
    <path d="M3 4h2l2.4 10.2a1 1 0 0 0 1 .8h8.9a1 1 0 0 0 1-.8L20 7H6.2" />
    <circle cx="9" cy="19.5" r="1.5" />
    <circle cx="17" cy="19.5" r="1.5" />
  </Svg>
);

export const UserIcon = (props: IconProps) => (
  <Svg {...props}><circle cx="12" cy="8" r="4" /><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6" /></Svg>
);

export const CloseIcon = (props: IconProps) => (
  <Svg {...props}><path d="M6 6l12 12M18 6 6 18" /></Svg>
);

export const ArrowLeftIcon = (props: IconProps) => (
  <Svg {...props}><path d="M19 12H5M11 6l-6 6 6 6" /></Svg>
);

export const ChevronRightIcon = (props: IconProps) => (
  <Svg {...props}><path d="m9 6 6 6-6 6" /></Svg>
);

export const StoreIcon = (props: IconProps) => (
  <Svg {...props}><path d="M4 9.5 5.5 4h13L20 9.5M4 9.5V20h16V9.5M4 9.5h16M9.5 20v-5h5v5" /></Svg>
);

export const PauseIcon = (props: IconProps) => (
  <Svg {...props}><path d="M9 5v14M15 5v14" /></Svg>
);

export const PlayIcon = (props: IconProps) => (
  <Svg {...props}><path d="M8 5v14l11-7z" /></Svg>
);

export const PlusIcon = (props: IconProps) => (
  <Svg {...props}><path d="M12 5v14M5 12h14" /></Svg>
);

export const MinusIcon = (props: IconProps) => (
  <Svg {...props}><path d="M5 12h14" /></Svg>
);

export const TrashIcon = (props: IconProps) => (
  <Svg {...props}><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" /></Svg>
);

export const CheckIcon = (props: IconProps) => (
  <Svg {...props}><path d="m5 12.5 4.5 4.5L19 7.5" /></Svg>
);

export const CopyIcon = (props: IconProps) => (
  <Svg {...props}><rect x="8" y="8" width="12" height="12" rx="2" /><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3" /></Svg>
);

export const LockIcon = (props: IconProps) => (
  <Svg {...props}><rect x="5" y="11" width="14" height="9" rx="2" /><path d="M8 11V8a4 4 0 0 1 8 0v3" /></Svg>
);

/* ---------- Category icons (the API sends the icon name, e.g. "gamepad") ---------- */

const GamepadIcon = (props: IconProps) => (
  <Svg {...props}>
    <rect x="2.5" y="7" width="19" height="11" rx="5.5" />
    <path d="M7.5 10.5v4M5.5 12.5h4" />
    <path d="M15.5 11.5h.01M17.5 13.5h.01" strokeWidth={3} />
  </Svg>
);

const PuzzleIcon = (props: IconProps) => (
  <Svg {...props}>
    <path d="M5 8h3.5a2 2 0 0 1 4 0H16v3.5a2 2 0 0 1 0 4V19h-3.5a2 2 0 0 0-4 0H5v-3.5a2 2 0 0 0 0-4z" />
  </Svg>
);

const GiftIcon = (props: IconProps) => (
  <Svg {...props}>
    <rect x="3" y="8" width="18" height="4" rx="1" />
    <path d="M5 12v8h14v-8M12 8v12" />
    <path d="M12 8C10.5 5 7 4.5 7 6.5S10 8 12 8zm0 0c1.5-3 5-3.5 5-1.5S14 8 12 8z" />
  </Svg>
);

const CoinsIcon = (props: IconProps) => (
  <Svg {...props}>
    <ellipse cx="9" cy="7" rx="6" ry="2.5" />
    <path d="M3 7v4c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5V7" />
    <path d="M9 14.5v2.5c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5v-4c0-1.4-2.7-2.5-6-2.5" />
  </Svg>
);

const MonitorIcon = (props: IconProps) => (
  <Svg {...props}><rect x="3" y="4" width="18" height="12" rx="2" /><path d="M8 20h8M12 16v4" /></Svg>
);

const CATEGORY_ICONS: Record<string, (props: IconProps) => ReactNode> = {
  gamepad: GamepadIcon,
  puzzle: PuzzleIcon,
  gift: GiftIcon,
  coins: CoinsIcon,
  monitor: MonitorIcon,
};

/** Draws the icon a category asks for; unknown names fall back to a shop icon. */
export function CategoryIcon({ name, ...props }: IconProps & { name?: string }) {
  const Icon = (name && CATEGORY_ICONS[name]) || StoreIcon;
  return <Icon {...props} />;
}
