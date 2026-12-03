// Row checks on the website and the frameworks (three states per framework).
import { FRAMEWORKS } from "./constants.js";
import { isHttpUrl, isPrivateHost } from "../../../../leyes-comunes/dataset-core.js";

export function checkWebsite(record, fail) {
  if (!isHttpUrl(record.website_url)) {
    fail(`website_url must be an http(s) URL, got ${JSON.stringify(record.website_url)}`);
  }
  if (record.website_url && isHttpUrl(record.website_url) && isPrivateHost(record.website_url)) {
    fail(`website_url must point at the public web, not a local or private host: ${JSON.stringify(record.website_url)}`);
  }
}

export function checkFrameworks(record, fail) {
  if (record.frameworks) {
    const listed = record.frameworks.split("/");
    for (const framework of listed) {
      if (!FRAMEWORKS.includes(framework)) fail(`unknown framework ${JSON.stringify(framework)} (allowed: ${FRAMEWORKS.join(", ")})`);
    }
    if (new Set(listed).size !== listed.length) fail(`frameworks lists the same value twice: ${record.frameworks}`);
  }
  // Three states per framework: in frameworks (takes part), in frameworks_not (confirmed not), or in neither (not confirmed).
  if (record.frameworks_not) {
    const listed = record.frameworks_not.split("/");
    for (const framework of listed) {
      if (!FRAMEWORKS.includes(framework)) fail(`unknown framework ${JSON.stringify(framework)} in frameworks_not (allowed: ${FRAMEWORKS.join(", ")})`);
    }
    if (new Set(listed).size !== listed.length) fail(`frameworks_not lists the same value twice: ${record.frameworks_not}`);
    const both = listed.filter((f) => (record.frameworks || "").split("/").includes(f));
    if (both.length) fail(`${both.join(", ")} is listed both in frameworks and in frameworks_not`);
  }
}
