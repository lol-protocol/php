// Shared engine behind privacy-laws/scripts/check-links.js and copyright-laws/scripts/check-links.js,
// which were, until this split, the same file kept in sync by hand. What differs between the two
// projects — the URL column, the unit label for the summary, the User-Agent and each project's own
// ./lib/dataset.js (different CSV columns) — is passed in via createCheckLinks(); everything else
// (HTTP checking, classification, concurrency, CLI parsing, reporting) lives here once.
//
// HEAD first, GET when a server refuses HEAD. Exit status 1 when a link is broken:
// 404/410 (any other 4xx), a host that no longer exists (DNS), an expired or wrong certificate.
// Warnings do not fail the run: 401/403/429 ("bots not welcome"), 5xx that persist after one
// retry (a server error or a firewall turning away cloud runners says nothing about whether
// the page is gone), timeouts and temporary DNS failures (many government sites throttle or
// geo-block cloud runners), an incomplete certificate chain (browsers repair it, Node does not) and
// a redirect loop (a cookie wall: the site sets a cookie and redirects, browsers keep it, fetch does not)
// and a TLS handshake the server refuses (it answers, but not to Node's TLS settings or to a cloud runner;
// a dead host fails earlier, in DNS or with a refused connection). An expired or wrong certificate is
// still broken. A refused connection is broken too, except at the hosts listed in
// (HTTP checking, classification, concurrency, CLI parsing, reporting) now lives in check-links/, one file each.
export { classify } from "./check-links/classify.js";
export { mapLimit } from "./check-links/pool.js";
export { createCheckLinks } from "./check-links/create.js";
