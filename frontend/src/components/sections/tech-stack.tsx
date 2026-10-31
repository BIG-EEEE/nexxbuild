"use client";

import Image from "next/image";
import { mediaAsset } from "@/lib/assets";
import { LazyMotion, domAnimation, useReducedMotion as useMotionReduced } from "motion/react";
import * as m from "motion/react-m";
import { useEffect, useState } from "react";
import { isMotionPaused } from "@/components/motion/pause-control";
import { spring } from "@/components/motion/motion-tokens";

/**
 * Hero tile stack: the front technology logo cycles. Tile colours are each technology's own brand
 * colour (docs/DESIGN-SYSTEM.md: official coloured logos), so they are data here, not theme tokens.
 * Brand-use terms for each logo are still open (decision D-21). Representative M2 implementation of
 * the motion infrastructure: spring.settle, reduced-motion guard, global pause control.
 */
const tiles = [
  { name: "Next.js", src: "/tech/nextdotjs.svg", color: "#000000" },
  { name: "React", src: "/tech/react-dark.svg", color: "#61DAFB" },
  { name: "Node.js", src: "/tech/nodedotjs.svg", color: "#5FA04E" },
  { name: "TypeScript", src: "/tech/typescript.svg", color: "#3178C6" },
  { name: "HTML5", src: "/tech/html5.svg", color: "#E34F26" },
  { name: "CSS", src: "/tech/css.svg", color: "#663399" },
  { name: "JavaScript", src: "/tech/javascript-dark.svg", color: "#F7DF1E" },
  { name: "Framer", src: "/tech/framer.svg", color: "#0055FF" },
  { name: "Claude", src: "/tech/claude.svg", color: "#D97757" },
  { name: "Laravel", src: "/tech/laravel.svg", color: "#FF2D20" },
  { name: "Tailwind CSS", src: "/tech/tailwindcss.svg", color: "#06B6D4" },
  { name: "PHP", src: "/tech/php.svg", color: "#777BB4" },
  { name: "MySQL", src: "/tech/mysql.svg", color: "#4479A1" },
  { name: "WordPress", src: "/tech/wordpress.svg", color: "#21759B" },
  { name: "Figma", src: "/tech/figma.svg", color: "#F24E1E" },
] as const;

const slot = [
  { y: 0, scale: 1, opacity: 1, zIndex: 5 },
  { y: -8, scale: 0.9, opacity: 1, zIndex: 4 },
  { y: -16, scale: 0.8, opacity: 1, zIndex: 3 },
] as const;
const hidden = { y: -22, scale: 0.72, opacity: 0, zIndex: 1 } as const;

export function TechStack() {
  const reduced = useMotionReduced();
  const [front, setFront] = useState(0);

  useEffect(() => {
    if (reduced) return;
    const id = window.setInterval(() => {
      if (!isMotionPaused() && !document.hidden) setFront((i) => (i + 1) % tiles.length);
    }, 1300);
    return () => window.clearInterval(id);
  }, [reduced]);

  const label = `Technologies we build with: ${tiles.map((t) => t.name).join(", ")}`;

  return (
    <LazyMotion features={domAnimation} strict>
      <div role="img" aria-label={label} className="relative mx-auto mb-2 h-[92px] w-[84px]">
        {tiles.map((tile, i) => {
          const position = (i - front + tiles.length) % tiles.length;
          const target = position < 3 ? slot[position]! : hidden;
          return (
            <m.span
              key={tile.name}
              initial={false}
              animate={target}
              transition={reduced ? { duration: 0 } : spring.settle}
              style={{ backgroundColor: tile.color }}
              className="absolute bottom-0 left-0 grid size-[84px] place-items-center rounded-[22px]"
            >
              <Image
                src={mediaAsset(tile.src)}
                alt=""
                width={44}
                height={44}
                unoptimized
                className={
                  position === 0
                    ? "size-11 opacity-100 transition-opacity duration-300"
                    : "size-11 opacity-0"
                }
              />
            </m.span>
          );
        })}
      </div>
    </LazyMotion>
  );
}
