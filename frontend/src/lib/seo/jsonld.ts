import { site } from "@/config/site";
import { absoluteUrl } from "./urls";

/**
 * JSON-LD builders. Rules (docs/SEO-STRATEGY.md): output only facts that exist and are visible or
 * verified. There is deliberately no address, rating, review, price, founding date, client count or
 * sameAs list here. Email and telephone are the numbers the owner supplied (config/site.ts). Add a
 * field only when the value is real and the CMS supplies it.
 */
export function organizationJsonLd(origin: string) {
  return {
    "@context": "https://schema.org",
    "@type": "Organization",
    "@id": `${origin}/#organization`,
    name: site.name,
    url: origin,
    logo: absoluteUrl(origin, "/brand/nexxbuild-icon.svg"),
    description: site.description,
    slogan: site.tagline,
    ...(site.contact.email ? { email: site.contact.email } : {}),
    ...(site.contact.phones[0] ? { telephone: site.contact.phones[0].tel } : {}),
    ...(site.social.length ? { sameAs: site.social.map((s) => s.href) } : {}),
  };
}

export function websiteJsonLd(origin: string) {
  return {
    "@context": "https://schema.org",
    "@type": "WebSite",
    "@id": `${origin}/#website`,
    url: origin,
    name: site.name,
    inLanguage: site.locale,
    publisher: { "@id": `${origin}/#organization` },
  };
}

export type Crumb = { name: string; path: string };

export function breadcrumbJsonLd(origin: string, crumbs: Crumb[]) {
  return {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    itemListElement: crumbs.map((c, i) => ({
      "@type": "ListItem",
      position: i + 1,
      name: c.name,
      item: absoluteUrl(origin, c.path),
    })),
  };
}

/** Serialise for a <script type="application/ld+json"> without allowing "</script>" injection. */
export function serialiseJsonLd(data: unknown): string {
  return JSON.stringify(data).replace(/</g, "\\u003c");
}

/**
 * A single service page. `provider` points at the Organization already declared on every page
 * (@id), so the Organization is not duplicated. No price, rating, review or area is stated.
 */
export function serviceJsonLd(
  origin: string,
  service: { slug: string; name: string; description: string },
) {
  const url = absoluteUrl(origin, `/services/${service.slug}`);
  return {
    "@context": "https://schema.org",
    "@type": "Service",
    "@id": `${url}#service`,
    name: service.name,
    serviceType: service.name,
    description: service.description,
    url,
    provider: { "@id": `${origin}/#organization` },
  };
}

/**
 * A project page as a CreativeWork. Deliberately no author, creator, client, date or result:
 * attribution (decision D-22) and verified outcomes are not recorded, so none is claimed.
 */
export function projectJsonLd(
  origin: string,
  project: {
    slug: string;
    name: string;
    description: string;
    imageUrl?: string;
    keywords?: string[];
  },
) {
  const url = absoluteUrl(origin, `/work/${project.slug}`);
  return {
    "@context": "https://schema.org",
    "@type": "CreativeWork",
    "@id": `${url}#project`,
    name: project.name,
    description: project.description,
    url,
    inLanguage: site.locale,
    ...(project.imageUrl ? { image: absoluteUrl(origin, project.imageUrl) } : {}),
    ...(project.keywords?.length ? { keywords: project.keywords.join(", ") } : {}),
    isPartOf: { "@id": `${origin}/#website` },
  };
}
