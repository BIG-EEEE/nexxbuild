import Image from "next/image";
import { isAssetUrl, mediaAsset } from "@/lib/assets";
import { cn } from "@/lib/utils/cn";

/**
 * A decorative 3D icon (3dicons, CC0: public/3d/icons/LICENSE.txt). Always aria-hidden with empty
 * alt: the words next to it carry the meaning. With `float` it drifts gently; the motion carries
 * `.nx-ambient`, so the pause control and prefers-reduced-motion stop it. `tilt` is in degrees.
 */
export function Icon3d({
  name,
  size = 96,
  float = false,
  tilt = 0,
  delay = 0,
  priority = false,
  className,
}: {
  name: string;
  /** Rendered width in px (the files are 400 px square, so up to about 200 is sharp at 2x). */
  size?: number;
  float?: boolean;
  tilt?: number;
  /** Seconds, to stagger several floating icons. */
  delay?: number;
  priority?: boolean;
  className?: string;
}) {
  return (
    <Image
      src={mediaAsset(isAssetUrl(name) ? name : `/3d/icons/${name}.webp`)}
      alt=""
      aria-hidden="true"
      width={400}
      height={400}
      unoptimized
      priority={priority}
      draggable={false}
      style={
        {
          width: size,
          height: "auto",
          "--tilt": `${tilt}deg`,
          "--float-delay": `${delay}s`,
          ...(float ? {} : { transform: `rotate(${tilt}deg)` }),
        } as React.CSSProperties
      }
      className={cn(
        "pointer-events-none max-w-none select-none",
        float && "nx-float nx-ambient",
        className,
      )}
    />
  );
}
