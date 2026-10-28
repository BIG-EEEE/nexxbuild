import { describe, expect, it } from "vitest";
import { isFresh, revalidateBodySchema, signBody, verifySignature } from "./revalidate";

const secret = "test-secret-with-enough-length";

describe("revalidate signing", () => {
  const body = JSON.stringify({ tags: ["services"], timestamp: 1_700_000_000 });

  it("accepts a correct signature", () => {
    expect(verifySignature(body, signBody(body, secret), secret)).toBe(true);
  });

  it("rejects a wrong secret, a tampered body and a missing signature", () => {
    expect(verifySignature(body, signBody(body, "another-secret-value-here"), secret)).toBe(false);
    expect(verifySignature(body + " ", signBody(body, secret), secret)).toBe(false);
    expect(verifySignature(body, null, secret)).toBe(false);
    expect(verifySignature(body, "not-hex", secret)).toBe(false);
  });

  it("rejects stale timestamps", () => {
    expect(isFresh(1000, 1100)).toBe(true);
    expect(isFresh(1000, 1000 + 301)).toBe(false);
  });

  it("only allows known tags", () => {
    expect(revalidateBodySchema.safeParse({ tags: ["services"], timestamp: 1 }).success).toBe(true);
    expect(revalidateBodySchema.safeParse({ tags: ["everything"], timestamp: 1 }).success).toBe(
      false,
    );
    expect(revalidateBodySchema.safeParse({ tags: [], timestamp: 1 }).success).toBe(false);
  });
});
