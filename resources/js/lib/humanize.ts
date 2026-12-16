/**
 * HRIS stores names and offices in capitals ("GMAR CATIGAN PALMA", "MANAGEMENT INFORMATION SYSTEM").
 * humanize() shows them in normal case for display only; the stored value never changes.
 * Text that already has lower-case letters is returned as is, so hand-typed names ("McDonald", "CPSU Main") are safe.
 */

// Kept upper case: university acronyms and Roman numerals (suffixes like "III", position grades).
const ACRONYMS = new Set([
    'CPSU',
    'HRIS',
    'MIS',
    'ICT',
    'IT',
    'HR',
    'BAC',
    'COA',
    'OIC',
    'ROTC',
    'NSTP',
    'CHED',
    'DBM',
    'PS',
    'MOOE',
    'II',
    'III',
    'IV',
    'VI',
    'VII',
    'VIII',
    'IX',
    'XI',
    'XII',
]);
// Kept lower case inside office names ("Office of the President"), never as the first word.
const MINOR = new Set([
    'of',
    'and',
    'the',
    'for',
    'in',
    'on',
    'at',
    'to',
    'a',
    'an',
    'or',
]);

const capitalize = (part: string) =>
    part.charAt(0).toUpperCase() + part.slice(1);

/** "MANAGEMENT INFORMATION SYSTEM" → "Management Information System"; "JUAN DELA CRUZ JR." → "Juan Dela Cruz Jr." */
export function humanize(text: string | null | undefined): string {
    if (!text) {
        return '';
    }

    if (text !== text.toUpperCase()) {
        return text;
    }

    return text
        .toLowerCase()
        .split(/(\s+)/)
        .map((word, i) => {
            const bare = word.replace(/[^a-z]/g, '').toUpperCase();

            if (ACRONYMS.has(bare)) {
                return word.toUpperCase();
            }

            if (i > 0 && MINOR.has(word)) {
                return word;
            }

            // Capitalize after hyphens and apostrophes too ("O'NEIL" → "O'Neil", "ANNE-MARIE" → "Anne-Marie").
            return word
                .split(/([-'’])/)
                .map(capitalize)
                .join('');
        })
        .join('');
}

/** First word of a full name, humanized ("GMAR CATIGAN PALMA" → "Gmar"). */
export const firstNameOf = (fullName: string) =>
    humanize(fullName).split(/\s+/)[0] ?? '';
