// Same-origin JSON API client with CSRF header and consistent error objects.

/** URL prefix when installed in a subfolder (e.g. /dtech-portal). */
export const BASE = document.querySelector('meta[name="base-path"]')?.content ?? '';
export const u = (path) => (path.startsWith('/') ? BASE + path : path);

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export class ApiError extends Error {
  constructor(status, code, message, fields = {}) {
    super(message);
    this.status = status;
    this.code = code;
    this.fields = fields;
  }
}

/**
 * @param {string} url
 * @param {{method?:string, body?:any, form?:FormData, signal?:AbortSignal}} opts
 * @returns {Promise<any>} the `data` member of a successful response
 */
export async function api(url, { method = 'GET', body, form, signal } = {}) {
  const headers = { Accept: 'application/json' };
  if (method !== 'GET') headers['X-CSRF-Token'] = csrf();
  let payload;
  if (form) {
    payload = form;
  } else if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }
  let res;
  try {
    res = await fetch(u(url), { method, headers, body: payload, credentials: 'same-origin', signal });
  } catch (e) {
    if (e.name === 'AbortError') throw e;
    throw new ApiError(0, 'network', 'Network error. Check your connection and try again.');
  }
  let json = null;
  try { json = await res.json(); } catch { /* non-JSON */ }
  if (res.status === 401) {
    window.location.assign(u('/login'));
    throw new ApiError(401, 'unauthenticated', json?.error?.message ?? 'Please sign in again.');
  }
  if (!res.ok || !json || json.ok !== true) {
    const err = json?.error ?? {};
    throw new ApiError(res.status, err.code ?? 'error', err.message ?? `Request failed (${res.status}).`, err.fields ?? {});
  }
  return json.data;
}

export function qs(params) {
  const p = new URLSearchParams();
  for (const [k, v] of Object.entries(params)) {
    if (v !== undefined && v !== null && v !== '') p.set(k, String(v));
  }
  const s = p.toString();
  return s ? `?${s}` : '';
}
