"use client";

import { useEffect } from "react";
import { Button } from "@/components/ui/button";
import { Container } from "@/components/ui/container";
import { ErrorState } from "@/components/ui/states";

export default function RouteError({
  error,
  reset,
}: {
  error: Error & { digest?: string };
  reset: () => void;
}) {
  useEffect(() => {
    // Replace with the monitoring client chosen in M8/M9. Never log request bodies or personal data.
    console.error("Route error", error.digest ?? error.message);
  }, [error]);

  return (
    <section className="section-y">
      <Container className="max-w-2xl">
        <ErrorState
          title="This page could not load"
          description="Something went wrong on our side. Try again, and if it keeps happening, come back in a few minutes."
          action={
            <Button onClick={reset} variant="primary">
              Try again
            </Button>
          }
        />
      </Container>
    </section>
  );
}
