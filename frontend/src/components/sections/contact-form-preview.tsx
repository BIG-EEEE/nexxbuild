"use client";

import { useState, type FormEvent } from "react";
import { Button } from "@/components/ui/button";
import { FormField, Input, Textarea } from "@/components/ui/form-field";

/**
 * Form FOUNDATION only (M2): labelled fields, helper and error conventions, client-side checks.
 * It does not submit anywhere. The real enquiry pipeline (Form Builder via a Next.js route
 * handler, honeypot, captcha, attribution fields) is M6 (docs/ANALYTICS-AND-CONVERSION-PLAN.md).
 */
export function ContactFormPreview() {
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
    setErrors(next);
  }

  return (
    <form noValidate onSubmit={onSubmit} className="grid gap-5" aria-describedby="form-note">
      <FormField label="Name" required error={errors.name}>
        {(c) => <Input name="name" autoComplete="name" {...c} />}
      </FormField>
      <FormField
        label="Work email"
        required
        helper="We reply to this address."
        error={errors.email}
      >
        {(c) => <Input name="email" type="email" autoComplete="email" {...c} />}
      </FormField>
      <FormField label="About your project" required error={errors.description}>
        {(c) => <Textarea name="description" {...c} />}
      </FormField>
      <div className="flex flex-col items-start gap-3">
        <Button type="submit" variant="accent" withIcon disabled>
          Send enquiry
        </Button>
        <p id="form-note" className="text-label text-muted-foreground">
          Online enquiries open soon. Sending is switched off in this build.
        </p>
      </div>
    </form>
  );
}
