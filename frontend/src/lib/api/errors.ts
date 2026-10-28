/** Typed failures so callers can render the right state (loading/empty/error/not-found). */
export class ApiError extends Error {
  readonly kind: "not-configured" | "timeout" | "network" | "http" | "invalid-response";
  readonly status?: number;
  readonly fieldErrors?: Record<string, string[]>;

  constructor(
    kind: ApiError["kind"],
    message: string,
    options: { status?: number; fieldErrors?: Record<string, string[]>; cause?: unknown } = {},
  ) {
    super(message, { cause: options.cause });
    this.name = "ApiError";
    this.kind = kind;
    this.status = options.status;
    this.fieldErrors = options.fieldErrors;
  }

  get isNotFound() {
    return this.kind === "http" && this.status === 404;
  }
}
