/** Joins CSS class names and skips empty ones: cx('a', false && 'b', 'c') -> "a c". */
export function cx(...classes: Array<string | false | null | undefined>): string {
  return classes.filter(Boolean).join(' ');
}
