// Dates and URLs: what counts as a real date, a public http(s) URL.

export const isRealDate = (value) => {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
  const d = new Date(`${value}T00:00:00Z`);
  return !Number.isNaN(d.getTime()) && d.toISOString().slice(0, 10) === value;
};

export const todayIso = () => new Date().toISOString().slice(0, 10);

export const daysBetween = (from, to) => (Date.parse(`${to}T00:00:00Z`) - Date.parse(`${from}T00:00:00Z`)) / 86_400_000;

// An empty cell or "Not specified": nothing to check, translate or publish.
export const isNotSpecified = (value) => /^(not specified)?$/i.test(String(value ?? "").trim());

// A value that still needs checking ends in "(unconfirmed)"; verifying it removes the mark.
export const isUnconfirmed = (value) => /\(unconfirmed\)\s*$/i.test(value ?? "");
export const stripUnconfirmed = (value) => String(value ?? "").replace(/\s*\(unconfirmed\)\s*$/i, "");

export const isHttpUrl = (value) => {
  // new URL() acepta espacios y barras invertidas (los navegadores los arreglan solos); en una fuente de datos son un error de tipeo.
  if (/[\s\\]/.test(value)) return false;
  try {
    const u = new URL(value);
    return u.protocol === "http:" || u.protocol === "https:";
  } catch {
    return false;
  }
};

// Reference URLs are fetched by the text cache and shown as links: keep them pointing at the public web.
export const PRIVATE_IPV4 = /^(0\.|10\.|127\.|169\.254\.|172\.(1[6-9]|2\d|3[01])\.|192\.168\.|100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\.)/;

// Unspecified, loopback, IPv4-mapped, link-local (fe80::/10) and unique local (fc00::/7). Only for hosts with a ":":
// "fda.gov" and "fcc.gov" also start with these letters.
export const PRIVATE_IPV6 = /^(::1?$|::ffff:|fe[89ab][0-9a-f]:|f[cd][0-9a-f]{2}:)/;

export const isPrivateHost = (value) => {
  try {
    const host = new URL(value).hostname.toLowerCase().replace(/^\[|\]$|\.$/g, "");
    if (host.includes(":")) return PRIVATE_IPV6.test(host);
    return (
      host === "localhost" ||
      /\.(localhost|local|internal|lan)$/.test(host) ||
      PRIVATE_IPV4.test(host)
    );
  } catch {
    return false;
  }
};

/** An http(s) URL on the public web: what every stored reference has to be. */
export const isPublicUrl = (value) => isHttpUrl(value) && !isPrivateHost(value);
