import { checkUrl, classify, mapLimit } from "../scripts/check-links.js";
import { defineCheckLinksClassify } from "../../leyes-comunes/tests/check-links-classify.js";

defineCheckLinksClassify({ checkUrl, classify, mapLimit });
