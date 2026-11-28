import { bnCompact } from '../src/lib/bn.ts';
const cases = [[999,'৯৯৯'],[1000,'১ হাজার'],[12400,'১২ হাজার'],[99999,'৯৯ হাজার'],[100000,'১ লাখ'],[999999,'৯.৯ লাখ'],[1250000,'১২ লাখ'],[10000000,'১ কোটি']];
let bad = 0;
for (const [n, want] of cases) { const got = bnCompact(n); if (got !== want) { bad++; console.error(n, got, '!=', want); } }
if (bad) process.exit(1); console.log('bnCompact ok');
