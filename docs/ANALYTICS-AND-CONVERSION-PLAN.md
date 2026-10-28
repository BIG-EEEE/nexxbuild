# ANALYTICS-AND-CONVERSION-PLAN

No tracking IDs or credentials appear here. Tool choice is open (see decisions).

## Three levels, never mixed
1. **Interaction** (client-side): a CTA click, form field focus. Not a conversion.
2. **Submission** (server-confirmed): the enquiry was accepted and stored.
3. **Qualified lead** (business judgement): a person set the CMS status after review.

## Events (snake_case, past tense)
| Event | Fires when | Level |
|---|---|---|
| `cta_clicked` (`location`, `label`) | CTA clicked | 1 |
| `enquiry_started` | first field edited | 1 |
| `enquiry_validation_failed` (`field`) | client or server validation error | 1 |
| `enquiry_submitted` | server returns 201 | 2 |
| `enquiry_qualified` | status set in the CMS | 3 (server-side or CSV import) |
| `project_viewed` (`slug`) | project page view | 1 |

## Attribution
Capture landing page, referrer and UTM parameters on first visit in a first-party cookie or session storage (consent permitting) and submit them with the enquiry into the CMS so organic enquiries can be counted from first-party data.

## Reports
Organic landing pages, service-page enquiry rate (submissions divided by sessions), referral traffic, organic conversions, validation-failure rate, spam rate.

## Privacy and consent
Prefer a cookie-free, privacy-conscious analytics tool. If cookies are used, show an opt-in consent banner (decline by default). Do not send names or emails to analytics. Document retention.

## Spam protection
Honeypot field, server-side rate limit (existing `throttle`), optional reCAPTCHA (settings exist), duplicate-submission check.

## Verification
Test each event in a staging environment, confirm the server event matches the stored record, and confirm no personal data appears in analytics payloads.
