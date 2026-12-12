// One URL over HTTP: HEAD first, GET when the server refuses HEAD, one retry for a 5xx.
import { classify } from "./classify.js";

export function makeChecker({ userAgent }) {
  async function request(url, method, timeoutMs) {
    const response = await fetch(url, {
      method,
      redirect: "follow",
      signal: AbortSignal.timeout(timeoutMs),
      headers: { "User-Agent": userAgent, Accept: "text/html,application/xhtml+xml,application/pdf;q=0.9,*/*;q=0.5" },
    });
    await response.body?.cancel(); // only the status matters
    return response;
  }

  async function checkUrl(url, { timeoutMs = 15_000, retryDelayMs = 5_000 } = {}) {
    try {
      let response = await request(url, "HEAD", timeoutMs);
      // Many servers answer HEAD with 403/405/501 (or 404) while GET works.
      if (response.status >= 400) response = await request(url, "GET", timeoutMs);
      // One more try for a 5xx: overloaded servers often recover within seconds.
      if (response.status >= 500) {
        await new Promise((resolve) => setTimeout(resolve, retryDelayMs));
        response = await request(url, "GET", timeoutMs);
      }
      return classify(response.status, null, response.url || url);
    } catch (error) {
      const cause = error.cause?.code || error.cause?.message;
      const detail = error.name === "TimeoutError" ? `timeout after ${timeoutMs / 1000} s` : cause ? `${error.message} (${cause})` : error.message;
      return classify(null, detail, url);
    }
  }

  return { checkUrl };
}
