import styles from './RegionBadge.module.css';

/** The teal "GLOBAL" / "EUROPE" label: where the key can be activated. */
export default function RegionBadge({ name }: { name: string }) {
  return <span className={styles.badge}>{name}</span>;
}
