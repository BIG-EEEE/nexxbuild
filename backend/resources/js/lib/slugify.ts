/**
 * The one slugify implementation — previously copy-pasted identically
 * across Blog/Posts/Form.tsx, Blog/Categories/Index.tsx, and
 * Blog/Tags/Index.tsx.
 */
export function slugify(value: string): string {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}
