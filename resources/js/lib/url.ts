/**
 * Prefixes an app path with the folder the app is served from ('/cpsu-one' when APP_URL is
 * https://is.cpsu.edu.ph/cpsu-one, '' at a domain root), so `appUrl('/scan')` works in both.
 * Paths from the server (route(), redirects) and Wayfinder already carry the prefix.
 */
export const appUrl = (path: string): string =>
    `${import.meta.env.VITE_APP_BASE ?? ''}${path}`;
