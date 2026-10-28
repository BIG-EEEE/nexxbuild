/**
 * Motion vocabulary shared by every animated component (docs/DESIGN-SYSTEM.md, Motion; Apple
 * "Designing Fluid Interfaces"): interface motion 150-300ms, ambient loops 30-70s, smooth
 * deceleration, no bounce except where a gesture carried momentum.
 */
export const duration = {
  fast: 0.15,
  base: 0.2,
  slow: 0.6,
} as const;

/** Same curve as `--ease-decel` in globals.css. */
export const easeDecel = [0.16, 1, 0.3, 1] as const;

/**
 * Springs, expressed for Motion's `bounce` + `duration` API (maps to Apple's damping + response).
 *  - settle: critically damped, no overshoot. Default for anything a user can touch.
 *  - flick: slight overshoot, only after a gesture that carried momentum.
 */
export const spring = {
  settle: { type: "spring", bounce: 0, duration: 0.4 },
  flick: { type: "spring", bounce: 0.2, duration: 0.4 },
} as const;
