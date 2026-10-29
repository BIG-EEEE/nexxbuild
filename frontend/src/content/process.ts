/**
 * The engagement steps already approved on the homepage ("How we work", seven steps). Service pages
 * reuse them so the wording cannot drift. A service sets its own `process` only if it genuinely
 * differs. The CMS will own these from M5 (docs/CONTENT-MODEL.md, homepage_blocks).
 */
export const engagementSteps = [
  {
    title: "Discover",
    description:
      "Understand the business, users, goals and constraints before anyone opens a design tool or an editor.",
  },
  {
    title: "Plan",
    description:
      "Define information architecture, scope, functionality and the technical direction.",
  },
  {
    title: "Design",
    description:
      "Interfaces designed to be built, not reinterpreted by whoever picks up the file next.",
  },
  {
    title: "Build",
    description: "The stack the product actually calls for: Laravel, React, Next.js or WordPress.",
  },
  {
    title: "Refine",
    description: "Test, optimise, correct and polish before anything ships.",
  },
  {
    title: "Launch",
    description: "Deployed and verified in production, ready for handover.",
  },
  {
    title: "Hand-off",
    description:
      "Documentation, credentials and a walkthrough, so nothing stays as knowledge only we hold.",
  },
] as const;
