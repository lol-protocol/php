// Row checks on the website and the frameworks (three states each; see leyes-comunes/js/dataset/check-memberships.js).
import { checkReferenceUrl, createCheckMemberships } from "../../../../leyes-comunes/js/dataset.js";
import { FRAMEWORKS } from "./constants.js";

export const checkWebsite = (record, fail) => checkReferenceUrl(record, "website_url", fail);

export const checkFrameworks = createCheckMemberships({ noun: "framework", known: FRAMEWORKS, yesField: "frameworks", noField: "frameworks_not" });
