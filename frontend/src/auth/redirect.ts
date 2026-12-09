/** Only follow redirects inside our own site ("/orders"), never "//evil.com" or "https://…". */
export function safeRedirect(target: string | null): string {
  if (!target || !target.startsWith('/') || target.startsWith('//') || target.startsWith('/\\')) return '/';
  if (target.startsWith('/login') || target.startsWith('/register')) return '/';
  return target;
}
