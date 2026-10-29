<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Global FAQs (M3 §10) — honest answers only. No unlimited-revisions,
 * guaranteed-ranking or guaranteed-outcome promises.
 */
class FaqSeeder extends Seeder
{
    private const GLOBAL_FAQS = [
        [
            'question' => 'How does a KMD website project start?',
            'answer' => 'With a conversation about what you\'re building and why — usually over the contact form, then a short call if there\'s a fit. From there we scope the work, agree what "done" looks like, and start.',
        ],
        [
            'question' => 'Can KMD work with an existing WordPress website?',
            'answer' => 'Yes. Improving, extending or fixing an existing WordPress site is common work — you don\'t need to be starting from scratch.',
        ],
        [
            'question' => 'Do you build custom WordPress plugins?',
            'answer' => 'Yes — custom plugin development is one of KMD\'s core capabilities, and KMD builds and maintains its own WordPress plugins the same way.',
        ],
        [
            'question' => 'Can KMD integrate Paystack or Stripe?',
            'answer' => 'Yes, both are part of the standard ecommerce and custom-systems toolkit.',
        ],
        [
            'question' => 'Can KMD build WooCommerce stores?',
            'answer' => 'Yes — from a straightforward catalogue-and-checkout store to custom commerce functionality WooCommerce doesn\'t handle out of the box.',
        ],
        [
            'question' => 'Do you provide SEO setup?',
            'answer' => 'Yes — technical SEO, Rank Math configuration and performance work are part of the Performance, SEO & Growth service. We won\'t promise a specific ranking or guaranteed traffic; nobody honestly can.',
        ],
        [
            'question' => 'Can KMD build custom dashboards or systems outside WordPress?',
            'answer' => 'Yes — Laravel and React are used for products that need real business logic, a proper database and role-based access, when WordPress isn\'t the right tool for the job.',
        ],
        [
            'question' => 'What happens after I submit a project inquiry?',
            'answer' => 'You\'ll get a reply by email, usually within one business day, with an honest read on scope and fit — not a sales pitch.',
        ],
        [
            'question' => 'How do revisions work?',
            'answer' => 'Revisions are scoped per project and agreed upfront rather than left open-ended. We don\'t offer unlimited revisions — a clear scope is what keeps a project on schedule.',
        ],
        [
            'question' => 'Can KMD maintain the website after launch?',
            'answer' => 'Yes — ongoing support and maintenance is part of what KMD offers once a project ships, so it doesn\'t become someone else\'s problem the day after launch.',
        ],
    ];

    public function run(): void
    {
        foreach (self::GLOBAL_FAQS as $index => $faq) {
            Faq::updateOrCreate(
                ['question' => $faq['question'], 'faqable_id' => null, 'faqable_type' => null],
                $faq + ['status' => 'published', 'order' => $index],
            );
        }

        $ecommerce = Service::where('slug', 'ecommerce')->first();
        if ($ecommerce && ! $ecommerce->faqs()->where('question', 'Can KMD migrate an existing store without losing SEO or order history?')->exists()) {
            $ecommerce->faqs()->create([
                'question' => 'Can KMD migrate an existing store without losing SEO or order history?',
                'answer' => 'Yes — store migrations are planned to preserve URLs, redirects and order history rather than starting the catalogue over.',
                'status' => 'published',
                'order' => 0,
            ]);
        }

        $wpEngineering = Service::where('slug', 'wordpress-engineering')->first();
        if ($wpEngineering && ! $wpEngineering->faqs()->where('question', 'Will a custom plugin survive WordPress core and plugin updates?')->exists()) {
            $wpEngineering->faqs()->create([
                'question' => 'Will a custom plugin survive WordPress core and plugin updates?',
                'answer' => 'That\'s the standard it\'s built to — following WordPress coding standards and hooks rather than patching core files, so updates don\'t break it.',
                'status' => 'published',
                'order' => 0,
            ]);
        }
    }
}
