// Dates, URLs, headers and texts: what counts as a real date, a public http(s) URL, the right columns.

export const isRealDate = (value) => {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
  const d = new Date(`${value}T00:00:00Z`);
  return !Number.isNaN(d.getTime()) && d.toISOString().slice(0, 10) === value;
};

export const todayIso = () => new Date().toISOString().slice(0, 10);

export const daysBetween = (from, to) => (Date.parse(`${to}T00:00:00Z`) - Date.parse(`${from}T00:00:00Z`)) / 86_400_000;

// A value that still needs checking ends in "(unconfirmed)", or in "; unconfirmed)" when it already closes with a note.
// Verifying it removes the mark and keeps the note.
export const isUnconfirmed = (value) => /(\(|;\s*)unconfirmed\)\s*$/i.test(value ?? "");
export const stripUnconfirmed = (value) =>
  String(value ?? "").replace(/\s*\(unconfirmed\)\s*$/i, "").replace(/;\s*unconfirmed\)\s*$/i, ")");

// A value that says nothing: it is neither translated nor checked.
export const isNotSpecified = (value) => /^not specified$/i.test(String(value ?? "").trim());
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
// Anchored to a whole address: "10.example.com" is a name, not a private address.
const PRIVATE_IPV4 = /^(?=\d+\.\d+\.\d+\.\d+$)(0\.|10\.|127\.|169\.254\.|172\.(1[6-9]|2\d|3[01])\.|192\.168\.|100\.(6[4-9]|[7-9]\d|1[01]\d|12[0-7])\.|(24\d|25[0-5])\.)/;
// Loopback, unspecified, IPv4-mapped, link-local and unique-local. It needs the colon: "fcc.gov" and "fda.gov" are public.
const PRIVATE_IPV6 = /^(::1?$|::ffff:|fe[89ab][0-9a-f]:|f[cd][0-9a-f]{2}:)/;

export const isPrivateHost = (value) => {
  try {
    const host = new URL(value).hostname.toLowerCase().replace(/^\[|\]$|\.$/g, "");
    return (
      host === "localhost" ||
      /\.(localhost|local|internal|lan)$/.test(host) ||
      PRIVATE_IPV4.test(host) ||
      PRIVATE_IPV6.test(host)
    );
  } catch {
    return false;
  }
};

/** A reference URL as the dataset accepts it: http(s) and on the public web. */
export const isPublicUrl = (value) => isHttpUrl(value) && !isPrivateHost(value);

/** What is wrong with the header of a CSV, or null. `file` names it in the message (none for the master). */
export const headerProblem = (header, columns, file = "") =>
  header.join(",") === columns.join(",") ? null : `${file ? `${file}: ` : ""}header must be exactly: ${columns.join(",")}`;

/** Order of plain text by code unit, the same on every machine (localeCompare depends on the locale). */
export const byText = (a, b) => (a < b ? -1 : a > b ? 1 : 0);
