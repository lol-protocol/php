// What changed between a git revision and the master CSV, as new entries of changes.csv.
import { relative } from "node:path";
import { followRenames, sameRow } from "./compare.js";

export function makeRecorder({ dataset }) {
  const { CHANGE_COLUMNS, CHANGES_FILE, MASTER_CSV, LEGACY_MASTER_CSVS = [], ROOT, diffRecords, loadMaster, loadSide, loadSources, parseMaster, writeCsv, writeSources } = dataset;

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

  function recordChanges({ since, date, masterPath = MASTER_CSV, gitShow }) {
    const before = parseMaster(showMaster(gitShow, since, masterPath)).records;
    const after = loadMaster(masterPath).records;
    const changes = loadSide(masterPath, CHANGES_FILE, CHANGE_COLUMNS);
    // Correrlo dos veces sin commitear entre medias comparaba con el mismo HEAD y anotaba todo otra vez: solo
    // se agrega lo que changes.csv todavia no tiene (y, si hay filas repetidas de antes, se quedan una).
    const entries = diffRecords(before, after, date).filter((e) => !changes.rows.some((r) => sameRow(e, r)));
    const sources = loadSources(masterPath);
    followRenames(entries, changes.rows);
    followRenames(entries, sources.rows);
    const all = [...changes.rows, ...entries].filter((row, i, rows) => rows.findIndex((other) => sameRow(row, other)) === i).sort(
      (a, b) => a.date.localeCompare(b.date) || a.country_code.localeCompare(b.country_code) || a.law_name.localeCompare(b.law_name)
    );
    // Lo que --check compara: una fila de changes.csv de antes de `since` no es evidencia de que el cambio de
    // hoy esté anotado, aunque coincida en pais+ley+campo+valor nuevo (un valor puede volver a repetirse). Una
    // fila que no existia todavia en `since` no se puede perder (CHANGES_FILE puede no haber existido ahi).
    let recordedBefore;
    try {
      recordedBefore = parseMaster(gitShow(since, relative(ROOT, changes.path))).records;
    } catch {
      recordedBefore = [];
    }
    const addedSince = changes.rows.filter((r) => !recordedBefore.some((s) => sameRow(r, s)));
    return { entries, all, changes, sources, addedSince, masterPath };
  }

  /** Writes changes.csv and, when a law was renamed, field_sources.csv with its rows moved to the new name. */
  function writeRecorded({ entries, all, changes, sources, masterPath }) {
    writeCsv(changes.path, CHANGE_COLUMNS, all);
    if (entries.some((e) => e.field === "law_name") && sources.rows.length) writeSources(masterPath, sources.rows);
  }

  return { recordChanges, writeRecorded };
}
