// verify: the repeatable part of checking "(unconfirmed)" values against the text of their sources. (part 2) (the test lives in leyes-comunes/tests/).
import { sandbox, csv } from "./helpers/verify-env.js";
import { defineVerify2 } from "../../leyes-comunes/tests/verify-2.js";

defineVerify2({ sandbox, csv });
