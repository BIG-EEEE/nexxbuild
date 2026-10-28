import { serialiseJsonLd } from "@/lib/seo/jsonld";

/** Server Component. Renders one structured-data block. */
export function JsonLd({ data }: { data: unknown }) {
  return (
    <script
      type="application/ld+json"
      dangerouslySetInnerHTML={{ __html: serialiseJsonLd(data) }}
    />
  );
}
