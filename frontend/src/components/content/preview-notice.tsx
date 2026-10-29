import { Badge } from "@/components/ui/badge";
import { Container } from "@/components/ui/container";

/**
 * Shown on any page whose record is not "published" (only possible in a non-production preview).
 * It says so in words, so a reviewer cannot mistake a waiting-for-approval page for live content.
 */
export function PreviewNotice({ what, message }: { what?: string; message?: string }) {
  return (
    <div className="border-b border-border bg-muted py-3" role="note">
      <Container className="flex flex-wrap items-center gap-x-3 gap-y-1">
        <Badge variant="notice">Preview only</Badge>
        <p className="text-small text-muted-foreground">
          {message ??
            `This ${what} is waiting for the owner’s approval and is not public. It is hidden from visitors, search engines and the sitemap.`}
        </p>
      </Container>
    </div>
  );
}
