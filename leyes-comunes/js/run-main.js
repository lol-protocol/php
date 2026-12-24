// What every script's tail did on its own: run `main` only when the file is the one node was started with
// (so tests can import it), and turn an exception into "Error: …" with exit code 2. `main` may be async.
import { pathToFileURL } from "node:url";

export function runMain(metaUrl, main) {
  if (!process.argv[1] || metaUrl !== pathToFileURL(process.argv[1]).href) return;
  const fail = (error) => {
    console.error(`Error: ${error?.message ?? error}`);
    process.exit(2);
  };
  try {
    Promise.resolve(main()).then((code) => process.exit(code), fail);
  } catch (error) {
    fail(error);
  }
}
