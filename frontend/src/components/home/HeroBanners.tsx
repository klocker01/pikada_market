import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { useHomeBlock } from '../../api/queries';
import type { Banner, BannersBlockData, HomeSection } from '../../api/types';
import { cx } from '../../lib/cx';
import { PauseIcon, PlayIcon } from '../icons';
import { Container } from '../ui/Container';
import { ErrorState } from '../ui/ErrorState';
import { Skeleton } from '../ui/Skeleton';
import styles from './HeroBanners.module.css';

/** Time each big banner stays before the next one slides in. */
const ROTATE_MS = 6000;

/** Block type "hero_banner": rotating big banners + small side tiles. */
export default function HeroBanners({ section }: { section: HomeSection }) {
  const { data, isPending, isError, refetch } = useHomeBlock<BannersBlockData>(section.source);

  if (isPending) {
    return (
      <Container className={styles.grid}>
        <Skeleton className={styles.skeletonMain} />
        <Skeleton className={styles.skeletonSide} />
      </Container>
    );
  }

  if (isError) {
    return (
      <Container>
        <ErrorState message="The banners could not be loaded." onRetry={() => refetch()} />
      </Container>
    );
  }

  return (
    <section aria-label="Featured offers">
      <Container className={styles.grid}>
        <MainSlider banners={data.main} />
        <ul className={styles.side}>
          {data.side.map((banner) => (
            <li key={banner.id}>
              <Link to={banner.link_url} className={styles.tile} style={{ backgroundColor: banner.background_color }}>
                <span className={styles.tileTitle}>{banner.title}</span>
                {banner.subtitle && <span className={styles.tileSubtitle}>{banner.subtitle}</span>}
              </Link>
            </li>
          ))}
        </ul>
      </Container>
    </section>
  );
}

/**
 * The big banner. Switches automatically every few seconds, but:
 *  - pauses while the mouse or keyboard focus is on it;
 *  - has a pause button (WCAG 2.2.2: content that moves by itself must be stoppable);
 *  - never moves for visitors who turned on "reduce motion" in their system settings.
 */
function MainSlider({ banners }: { banners: Banner[] }) {
  const [index, setIndex] = useState(0);
  const [hovered, setHovered] = useState(false);
  const [stopped, setStopped] = useState(false);
  const [reduceMotion] = useState(() => window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  const rotates = banners.length > 1 && !reduceMotion;

  useEffect(() => {
    if (!rotates || hovered || stopped) return;

    const timer = setInterval(() => setIndex((current) => (current + 1) % banners.length), ROTATE_MS);
    return () => clearInterval(timer);
  }, [rotates, hovered, stopped, banners.length]);

  const banner = banners[index];
  if (!banner) return null;

  return (
    <div
      className={styles.slider}
      onMouseEnter={() => setHovered(true)}
      onMouseLeave={() => setHovered(false)}
      onFocus={() => setHovered(true)}
      onBlur={() => setHovered(false)}
    >
      {/* key = banner id: React re-creates the slide, which replays the fade-in animation. */}
      <Link key={banner.id} to={banner.link_url} className={styles.slide} style={{ backgroundColor: banner.background_color }}>
        <div className={styles.text}>
          <h2 className={styles.title}>{banner.title}</h2>
          {banner.subtitle && <p className={styles.subtitle}>{banner.subtitle}</p>}
          {banner.cta_text && <span className={styles.cta}>{banner.cta_text}</span>}
        </div>
        {banner.image_url && <img src={banner.image_url} alt="" className={styles.art} width={300} height={400} />}
      </Link>

      {banners.length > 1 && (
        <div className={styles.dots}>
          {rotates && (
            <button
              type="button"
              className={styles.pause}
              onClick={() => setStopped((value) => !value)}
              aria-label={stopped ? 'Start rotating banners' : 'Stop rotating banners'}
            >
              {stopped ? <PlayIcon size={14} /> : <PauseIcon size={14} />}
            </button>
          )}
          {banners.map((item, i) => (
            <button
              key={item.id}
              type="button"
              className={cx(styles.dot, i === index && styles.dotActive)}
              aria-label={`Show banner ${i + 1}: ${item.title}`}
              aria-current={i === index}
              onClick={() => setIndex(i)}
            />
          ))}
        </div>
      )}
    </div>
  );
}
