// From record.js: showMaster() was a function inside makeRecorder({ dataset }), which took LEGACY_MASTER_CSVS from the dataset.

// From each module's scripts/lib/dataset/constants.js:
// Where the master CSV was before source/ and built/ existed: `npm run changes` still reads a base that has it there.
// @deprecated since 2026-12-17 (#1014): only for `npm run changes --since=<a revision from before the split>`; kept as a
// reference, it can stop being read once no open PR has its base before that commit.
// privacy-laws
// export const LEGACY_MASTER_CSVS = [join(DATA_ROOT, "privacy_laws_master.csv")];
// copyright-laws
// export const LEGACY_MASTER_CSVS = [join(DATA_ROOT, "copyright_laws_master.csv")];

export function makeShowMaster({ MASTER_CSV, LEGACY_MASTER_CSVS = [], ROOT, relative }) {
  /**
   * The master CSV at `since`: where it is now, or where it was before the data folders were split (source/, built/).
   * The fallback to the legacy path (LEGACY_MASTER_CSVS in each module's constants.js) is deprecated since 2026-12-17 (#1014).
   */
  function showMaster(gitShow, since, masterPath) {
    const paths = [masterPath, ...(masterPath === MASTER_CSV ? LEGACY_MASTER_CSVS : [])];
    let failure;
    for (const path of paths) {
      try {
        return gitShow(since, relative(ROOT, path));
      } catch (error) {
        failure = error;
      }
    }
    throw failure;
  }

  return showMaster;
}
