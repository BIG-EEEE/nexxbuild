# After Installation — Quick Start

The installer got the application running. This is what to do next, in the order it actually makes sense to do it.

```
INSTALL
  ↓
CREATE SUPER ADMIN            (the installer's last step)
  ↓
LOG IN
  ↓
COMPLETE THE READINESS CHECKLIST    → Platform → Readiness
  ↓
CONFIGURE BRAND / WEBSITE     → Website Manager
  ↓
CONFIGURE EMAIL               → Communications → Email settings
  ↓
CONFIGURE PAYMENTS            → Commerce → Payment settings
  ↓
ACTIVATE LICENSE              → Platform → License
  ↓
CONFIGURE COMMERCE            → Products, Pricing
  ↓
CONFIGURE CONTENT / BLOG      → Blog
  ↓
INVITE STAFF                  → Team
  ↓
CONFIGURE PROJECTS / CLIENTS  → Clients, Projects
  ↓
ENABLE/DISABLE COMING SOON    → Settings → Coming soon
  ↓
VERIFY SYSTEM HEALTH          → Platform → System Health
  ↓
LAUNCH
```

## 1. Log in

Use the Super Admin account you just created in the installer. Staff sign in at `/login` under the "Staff" option.

## 2. Complete the readiness checklist

**Platform → Readiness.** This is the honest to-do list — every line reflects real, live system state, not a hardcoded "done." Work through anything showing a warning: it tells you exactly what's missing (outgoing email not configured, no payment provider active, branding incomplete, etc.). Once every check passes, the **Mark as activated** button becomes available — that's a record that you reviewed readiness and confirmed the deployment is ready, not a technical gate; nothing stops working if you skip it.

## 3. Configure brand & website

**Website Manager** is the hub for everything visible on the public site: brand name, logo, accent color, contact details, homepage sections, navigation, social links, trust items. Do this before inviting anyone else — it's what they'll see everywhere.

## 4. Configure email

**Communications → Email settings.** Enter your SMTP details and use **Send test email** before moving on — invitations, order confirmations, and every staff/client notification depend on this working. If you skip it, the app still works; emails just queue up undelivered (or fail silently if you're not running a queue worker — see the deployment guide).

## 5. Configure payments

**Commerce → Payment settings.** Set up Paystack and/or Stripe. Only one provider is ever active at checkout — enabling one automatically disables the other. Register the webhook URL shown on this page with your provider before taking real payments; without it, payment confirmations won't reach the app reliably.

## 6. Activate your license

**Platform → License.** Enter the license key you received at purchase. The page shows real status from KMD-Platform — type, domain, expiration, activation count — and clearly distinguishes "this license is invalid" from "the licensing server is temporarily unreachable," so a brief network hiccup never locks you out or falsely invalidates a good license.

## 7. Configure commerce

**Products** and **Pricing** — add what you're actually selling. No products or plans are pre-seeded; the shop and pricing pages show an honest empty state until you add real ones.

## 8. Configure content / the blog

**Blog** — the visual block editor: headings, rich text, images, quotes, tables, embedded video, conversion blocks. Draft and preview before publishing; schedule a post for the future if you want it to go live automatically. SEO fields and structured data are generated from what you actually fill in — nothing is invented.

## 9. Invite staff

**Team.** Invite by email and assign a role — Super Admin, Admin, Project Manager, or Developer. Each role sees only what it's meant to: server-side, not just hidden navigation. You can change anyone's role later from the same page (the platform always keeps at least one active Super Admin — you can't demote or deactivate the last one).

## 10. Configure projects & clients

**Clients** and **Projects.** Add a client, invite their portal user, create a project, assign staff. This is the operational core of the agency side of the product.

## 11. Coming Soon (optional)

**Settings → Coming soon.** If you're still setting things up and don't want the public site visible yet, enable this — it gates unauthenticated public visitors only; the portal, installer, and status page stay reachable, and you (signed in as Super Admin) still see the real public site.

## 12. Verify system health

**Platform → System Health.** A deeper, authenticated view of the same checks the public Status page reports, plus the installer's own server-capability checks — useful to re-run after any server change (PHP upgrade, migration to new hosting) to confirm nothing regressed.

## 13. Launch

Turn off Coming Soon (if it was on) and you're live.
