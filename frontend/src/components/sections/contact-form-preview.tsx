"use client";

import { AlertCircle } from "lucide-react";
import { useState, type FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { FileDrop } from "@/components/ui/file-drop";
import { FormField, Input, Select, Textarea } from "@/components/ui/form-field";
import { site } from "@/config/site";

export type ProjectTypeOption = { value: string; label: string };

const TIMELINES = [
  "As soon as possible",
  "Within three months",
  "Within six months",
  "No fixed date",
  "Just exploring",
] as const;

/**
 * M6: client-side checks as before, then a real submission to the
 * Form Builder's "contact" form through /api/contact (a server-side
 * proxy to the Laravel admin's public submit endpoint — see that
 * route's own comment for why it isn't a direct browser POST).
 */
export function ContactFormPreview({ projectTypes }: { projectTypes: ProjectTypeOption[] }) {
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [status, setStatus] = useState<"idle" | "submitting" | "success" | "error">("idle");
  const [formError, setFormError] = useState<string | null>(null);

  function validate(data: FormData): Record<string, string> {
    const next: Record<string, string> = {};
    if (!String(data.get("name") ?? "").trim()) next.name = "Enter your name.";
    if (!/^\S+@\S+\.\S+$/.test(String(data.get("email") ?? "")))
      next.email = "Enter a valid work email.";
    if (String(data.get("description") ?? "").trim().length < 20) {
      next.description = "Tell us a little more (at least 20 characters).";
    }
    const link = String(data.get("link") ?? "").trim();
    if (link) {
      try {
        new URL(link);
      } catch {
        next.link = "Enter a full link, for example https://example.com.";
      }
    }
    return next;
  }

  async function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = new FormData(form);
    // The trap input carries a neutral name so browser autofill and password
    // managers never recognise it. It only becomes the server's `_hp` flag
    // when something actually filled it; an empty one is not sent at all.
    const trap = String(data.get("nx_trap") ?? "");
    data.delete("nx_trap");
    if (trap) data.set("_hp", trap);
    const next = validate(data);
    setErrors(next);
    if (Object.keys(next).length > 0) return;

    setStatus("submitting");
    setFormError(null);
    try {
      const response = await fetch("/api/contact", { method: "POST", body: data });
      if (response.ok) {
        setStatus("success");
        form.reset();
        return;
      }
      const body = await response.json().catch(() => null);
      const fieldErrors = body?.errors as Record<string, string[]> | undefined;
      setErrors(
        fieldErrors
          ? Object.fromEntries(Object.entries(fieldErrors).map(([k, v]) => [k, v[0] ?? ""]))
          : {},
      );
      setFormError(body?.message ?? "Something went wrong sending your message. Please try again.");
      setStatus("error");
    } catch {
      setFormError("We couldn't reach the server. Please try again.");
      setStatus("error");
    }
  }

  if (status === "success") {
    return (
      <div role="status" className="grid gap-2 py-6 text-center">
        <p className="font-display text-h3">Thanks — we&rsquo;ve received your message.</p>
        <p className="text-muted-foreground">
          We&rsquo;ll be in touch shortly. In the meantime, feel free to email{" "}
          <a href={`mailto:${site.contact.emails[0]}`} className="nx-control underline underline-offset-4">
            {site.contact.emails[0]}
          </a>
          .
        </p>
      </div>
    );
  }

  return (
    <form noValidate onSubmit={onSubmit} className="grid gap-5" aria-describedby="form-note">
      <div className="grid gap-5 md:grid-cols-2">
        <FormField label="Name" required error={errors.name}>
          {(c) => <Input name="name" autoComplete="name" placeholder="Your full name" {...c} />}
        </FormField>
        <FormField label="Work email" required error={errors.email}>
          {(c) => (
            <Input
              name="email"
              type="email"
              autoComplete="email"
              placeholder="you@company.com"
              {...c}
            />
          )}
        </FormField>
        <FormField label="Company">
          {(c) => (
            <Input name="company" autoComplete="organization" placeholder="Company name" {...c} />
          )}
        </FormField>
        <FormField label="What do you need?">
          {(c) => (
            <Select name="projectType" defaultValue="" {...c}>
              <option value="" disabled>
                Choose a service&hellip;
              </option>
              {projectTypes.map((t) => (
                <option key={t.value} value={t.value}>
                  {t.label}
                </option>
              ))}
              <option value="not-sure">Not sure yet</option>
            </Select>
          )}
        </FormField>
        <FormField label="Timeline">
          {(c) => (
            <Select name="timeline" defaultValue="" {...c}>
              <option value="" disabled>
                When would you like to start?
              </option>
              {TIMELINES.map((t) => (
                <option key={t} value={t}>
                  {t}
                </option>
              ))}
            </Select>
          )}
        </FormField>
        <FormField label="Budget" helper="A range, or &ldquo;not sure yet&rdquo;, is fine.">
          {(c) => <Input name="budget" placeholder="Optional" {...c} />}
        </FormField>
      </div>
      <FormField label="About your project" required error={errors.description}>
        {(c) => (
          <Textarea
            name="description"
            placeholder="What are you trying to build, and for whom?"
            {...c}
          />
        )}
      </FormField>
      <FormField label="A link to an example or your current site" error={errors.link}>
        {(c) => <Input name="link" type="url" inputMode="url" placeholder="https://" {...c} />}
      </FormField>
      <FileDrop />
      {/* Honeypot: never shown, never filled by a real visitor. Laravel's
          FormSubmissionController treats a filled `_hp` as a bot and
          fakes success without persisting anything. */}
      <input
        type="text"
        name="nx_trap"
        tabIndex={-1}
        autoComplete="off"
        aria-hidden="true"
        className="sr-only"
      />
      <div className="flex flex-col items-start gap-3">
        <Button type="submit" variant="accent" withIcon disabled={status === "submitting"}>
          {status === "submitting" ? "Sending…" : "Send enquiry"}
        </Button>
        {formError && (
          <p role="alert" className="flex items-start gap-1.5 text-label font-medium text-foreground">
            <AlertCircle className="mt-px size-4 shrink-0 text-[#f59e0b]" aria-hidden="true" />
            <span>{formError}</span>
          </p>
        )}
        <p id="form-note" className="text-label text-muted-foreground">
          Your message comes straight to us. Prefer email? Write to{" "}
          <a
            href={`mailto:${site.contact.emails[0]}`}
            className="nx-control rounded-chip underline underline-offset-4"
          >
            {site.contact.emails[0]}
          </a>{" "}
          or call us.
        </p>
      </div>
    </form>
  );
}
