/**
 * The NexxBuild lockup for the admin. Both artworks are in the page and CSS shows the one for the
 * active theme (`.brand-logo-*` in app.css), so there is no flash on load. Files: public/brand,
 * copied from the brand kit. The images carry the name as alt text, once, on the dark one; the light
 * copy is hidden from assistive technology so the name is not read twice.
 */
export function BrandLogo({ className = 'h-7 w-auto' }: { className?: string }) {
    return (
        <>
            <img
                src="/brand/nexxbuild-horizontal-compact-dark.svg"
                alt="NexxBuild"
                width={530}
                height={84}
                className={`brand-logo-dark ${className}`}
            />
            <img
                src="/brand/nexxbuild-horizontal-compact-light.svg"
                alt=""
                aria-hidden="true"
                width={530}
                height={84}
                className={`brand-logo-light ${className}`}
            />
        </>
    );
}
