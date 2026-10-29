<?php

namespace Database\Seeders;

use App\Models\ProjectCategory;
use Illuminate\Database\Seeder;

/**
 * Categories only for real, seeded project types — not a speculative
 * taxonomy for work that doesn't exist yet (M4 §31).
 */
class ProjectCategorySeeder extends Seeder
{
    private const CATEGORIES = [
        ['slug' => 'website-redesign', 'name' => 'Website Redesign', 'order' => 0],
        ['slug' => 'saas-landing-page', 'name' => 'SaaS Landing Page', 'order' => 1],
        ['slug' => 'website', 'name' => 'Website', 'order' => 2],
        ['slug' => 'software-platform', 'name' => 'Software Platform', 'order' => 3],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $category) {
            ProjectCategory::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
