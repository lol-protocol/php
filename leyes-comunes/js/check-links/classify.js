// Deciding what an HTTP result or a network error means: ok, a warning, or a broken link.
import { readFileSync } from "node:fs";

// Hosts that are alive but refuse GitHub's runners (see data/hosts-that-refuse-runners.txt).
const REFUSING_HOSTS = readFileSync(new URL("../../data/hosts-that-refuse-runners.txt", import.meta.url), "utf-8")
  .split("\n")
  .map((line) => line.replace(/#.*/, "").trim().toLowerCase())
  .filter(Boolean);

function refusesRunners(url) {
  try {
    const host = new URL(url).hostname.toLowerCase();
    return REFUSING_HOSTS.some((h) => host === h || host.endsWith(`.${h}`));
  } catch {
    return false;
  }
}

const SOFT = new Set([401, 403, 429]);

// Network failures that say little about whether the page is gone.
const SOFT_ERRORS = /timeout|ETIMEDOUT|UND_ERR_CONNECT_TIMEOUT|UND_ERR_SOCKET|ECONNRESET|EAI_AGAIN|UNABLE_TO_VERIFY_LEAF_SIGNATURE|UNABLE_TO_GET_ISSUER_CERT|redirect count exceeded|TLS_ALERT_HANDSHAKE_FAILURE/;

/** @returns {{status: "ok"|"warning"|"broken", code: number|null, detail: string, finalUrl: string}} */
export function classify(code, error, finalUrl) {
  if (error && /ECONNREFUSED/.test(error) && refusesRunners(finalUrl)) {
    return { status: "warning", code: null, detail: `${error} (this host is known to refuse cloud runners)`, finalUrl };
  }
  if (error && SOFT_ERRORS.test(error)) return { status: "warning", code: null, detail: `${error} (may work in a browser)`, finalUrl };
  if (error) return { status: "broken", code: null, detail: error, finalUrl };
  if (code >= 200 && code < 400) return { status: "ok", code, detail: "", finalUrl };
  if (SOFT.has(code)) return { status: "warning", code, detail: `HTTP ${code} (the site may block automated checks)`, finalUrl };
  if (code >= 500) return { status: "warning", code, detail: `HTTP ${code} (server error, also on retry; may be temporary or block automated checks)`, finalUrl };
  return { status: "broken", code, detail: `HTTP ${code}`, finalUrl };
}
