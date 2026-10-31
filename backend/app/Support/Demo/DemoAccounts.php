<?php

namespace App\Support\Demo;

/**
 * The fixed set of demo accounts shown on the login page and seeded by
 * `php artisan demo:accounts` (M17.2). Deliberately its own dedicated
 * accounts — never the real production owner/staff credentials — with
 * fixed, publicly-shown emails and one shared password, since the whole
 * point is that a buyer can read and use them straight off the login
 * page. Every entry here is looked up server-side by its `key`; nothing
 * about which account gets logged into is ever taken from client input.
 */
class DemoAccounts
{
    public const PASSWORD = 'Explore-KMD-2026!';

    /**
     * @return array<string, array{role: string, label: string, name: string, email: string, headline: string}>
     */
    public static function all(): array
    {
        return [
            'super-admin' => [
                'role' => 'Super Admin',
                'label' => 'Super Admin',
                'name' => 'Ama Serwaa',
                'email' => 'demo-superadmin@kmdagency.demo',
                'headline' => 'Full access — analytics, licensing, settings, every module.',
            ],
            'admin' => [
                'role' => 'Admin',
                'label' => 'Admin',
                'name' => 'Kwabena Owusu',
                'email' => 'demo-admin@kmdagency.demo',
                'headline' => 'Day-to-day operations across clients, projects, and content.',
            ],
            'project-manager' => [
                'role' => 'Project Manager',
                'label' => 'Project Manager',
                'name' => 'Efua Mensah',
                'email' => 'demo-pm@kmdagency.demo',
                'headline' => 'Assigned projects, milestones, requests, and client work.',
            ],
            'developer' => [
                'role' => 'Developer',
                'label' => 'Developer',
                'name' => 'Kojo Asante',
                'email' => 'demo-developer@kmdagency.demo',
                'headline' => 'Assigned build work, scoped to what a developer needs to see.',
            ],
            'client' => [
                'role' => 'Client',
                'label' => 'Client',
                'name' => 'Naa Adjeley',
                'email' => 'demo-client@kmdagency.demo',
                'headline' => 'The client portal — projects, milestones, files, orders.',
            ],
        ];
    }

    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
