<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo mode
    |--------------------------------------------------------------------------
    |
    | When true, this installation is a public CodeCanyon showcase — not a
    | real customer's production site. Every DEMO_MODE-aware check in the
    | app (RestrictDemoActions middleware, license-page masking, payment
    | bypass) reads this single flag, never a hardcoded domain check, so
    | the exact same codebase behaves as a normal, fully-unlocked product
    | for every real customer whose install leaves this unset.
    |
    | This is intentionally config/env-only — there is no settings-page
    | toggle and no database column for it, because a value a logged-in
    | visitor could ever flip (even a Super Admin one) is not a safe place
    | to root "is this the public demo" from.
    |
    */
    'enabled' => (bool) env('DEMO_MODE', false),

    /*
    |--------------------------------------------------------------------------
    | Blocked route names
    |--------------------------------------------------------------------------
    |
    | Route-name glob patterns (Str::is syntax) that RestrictDemoActions
    | refuses to let through on any state-changing verb (POST/PUT/PATCH/
    | DELETE) while demo mode is on. GET requests are never blocked here —
    | browsing every admin screen is exactly what the demo is for; only
    | the destructive/credential-changing submit is stopped.
    |
    | Kept as data, not scattered `if (DemoMode::enabled())` checks in a
    | dozen controllers, so the whole protected surface is auditable in
    | one place and a new destructive route is opt-out by default (add it
    | here) rather than opt-in (remember to guard it).
    |
    */
    'blocked_routes' => [
        // Licensing — never let a demo visitor touch the real license.
        'portal.admin.platform.license.*',
        'portal.admin.platform.activate',

        // Updates — an installed demo must never run a real update
        // transaction against its own files/database (M18 §D).
        'portal.admin.platform.update.*',

        // Scheduler/upload operational tuning — not sensitive, but a
        // demo visitor changing it would persist for every other visitor.
        'portal.admin.platform.operations.update',

        // Payment provider credentials.
        'portal.admin.commerce.payment-settings.update',

        // SMTP / outbound email credentials, and sending real test mail.
        'portal.admin.communications.email.settings.update',
        'portal.admin.communications.email.test',
        'portal.admin.communications.sms.settings.update',
        'portal.admin.communications.sms.test',

        // Platform identity / system configuration.
        'portal.admin.settings.update',
        'portal.admin.settings.social-links.*',
        'portal.admin.settings.social-links-reorder',
        'portal.admin.homepage.update',
        'portal.admin.navigation.*',
        'portal.admin.navigation-reorder',
        'portal.admin.trust-items.*',
        'portal.admin.trust-items-reorder',
        'portal.admin.pricing.settings.update',
        'portal.admin.status.settings.update',
        'portal.admin.status.incidents.*',

        // Staff/team management — role changes, deactivation, invitations,
        // and revocations all touch real access control.
        'portal.admin.team.invite',
        'portal.admin.team.invitations.revoke',
        'portal.admin.team.role.update',
        'portal.admin.team.active.toggle',

        // Installer — an installed demo must never be re-run or reset.
        'install.*',
    ],

    /*
    |--------------------------------------------------------------------------
    | Message shown for a blocked action
    |--------------------------------------------------------------------------
    */
    'blocked_message' => 'This action is disabled in the live demo. Install KMD Agency on your own server to manage this setting.',

];
