"use client";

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
 * Form FOUNDATION only (M2, extended for the enquiry fields in docs/CONTENT-MODEL.md): labelled
 * fields, helper and error conventions, client-side checks. It does not submit anywhere. The real
 * enquiry pipeline (Form Builder via a Next.js route handler, honeypot, captcha, attribution
 * fields) is M6 (docs/ANALYTICS-AND-CONVERSION-PLAN.md), and needs a contact email (decision D-11).
 */
export function ContactFormPreview({ projectTypes }: { projectTypes: ProjectTypeOption[] }) {
  const [errors, setErrors] = useState<Record<string, string>>({});

  function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const data = new FormData(event.currentTarget);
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
    setErrors(next);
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
      <div className="flex flex-col items-start gap-3">
        <Button type="submit" variant="accent" withIcon disabled>
          Send enquiry
        </Button>
        <p id="form-note" className="text-label text-muted-foreground">
          Online sending opens soon. Until then, email{" "}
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
