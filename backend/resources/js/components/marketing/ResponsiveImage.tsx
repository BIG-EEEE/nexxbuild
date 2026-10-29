import { type ImgHTMLAttributes } from 'react';

/**
 * An <img> that also offers the narrow WebP copies `php artisan media:webp`
 * writes beside every PNG/JPEG ("shot.png.w480.webp", "shot.png.w960.webp",
 * "shot.png.webp"), so a 200px card downloads a 480px file instead of the
 * full upload. Missing copies fall back to the original on the server
 * (public/.htaccess), and browsers without WebP use the plain `src`.
 *
 * The <picture> is `display: contents`, so it adds no box: the <img> lays
 * out exactly as it did before, and existing classes keep working.
 *
 * `sizes` says how wide the image is drawn, e.g. "80px" for a thumbnail or
 * "(min-width: 1024px) 33vw, 100vw" for a grid card.
 */
export function ResponsiveImage({
    src,
    sizes,
    ...img
}: ImgHTMLAttributes<HTMLImageElement> & { src?: string | null; sizes: string }) {
    if (!src || !/^\/[^?#]+\.(png|jpe?g)$/i.test(src)) {
        return <img src={src ?? undefined} {...img} />;
    }

    const srcSet = `${src}.w480.webp 480w, ${src}.w960.webp 960w, ${src}.webp 1600w`;

    return (
        <picture className="contents">
            <source type="image/webp" srcSet={srcSet} sizes={sizes} />
            <img src={src} {...img} />
        </picture>
    );
}
