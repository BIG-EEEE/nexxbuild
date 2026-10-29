import { usePage } from '@inertiajs/react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { CategoriesTab } from '@/Pages/Portal/Admin/Pricing/CategoriesTab';
import { FeaturesTab } from '@/Pages/Portal/Admin/Pricing/FeaturesTab';
import { PlansTab } from '@/Pages/Portal/Admin/Pricing/PlansTab';
import { SettingsTab } from '@/Pages/Portal/Admin/Pricing/SettingsTab';
import {
    type PricingCategory,
    type PricingCurrency,
    type PricingFeature,
    type PricingPlan,
    type PricingSetting,
} from '@/types/models';

type MinimalService = { id: number; name: string };
type MinimalProject = { id: number; name: string; slug: string };
type MinimalFaq = { id: number; question: string };

export default function PricingIndex({
    categories,
    plans,
    features,
    featureIcons,
    currencies,
    services,
    projects,
    settings,
    faqs,
}: {
    categories: PricingCategory[];
    plans: PricingPlan[];
    features: PricingFeature[];
    featureIcons: string[];
    currencies: PricingCurrency[];
    services: MinimalService[];
    projects: MinimalProject[];
    settings: PricingSetting;
    faqs: MinimalFaq[];
}) {
    const { props } = usePage<{ auth: { permissions?: string[] } }>();
    const canManageSettings = (props.auth.permissions ?? []).includes('manage-settings');

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Pricing</h1>
            <p className="mt-1 text-sm text-muted">
                Plans, categories, and features shown on /pricing — an accessible entry point, a premium
                standard, and a clear path to custom work.
            </p>

            <div className="mt-8">
                <Tabs defaultValue="plans">
                    <TabsList>
                        <TabsTrigger value="plans">Plans</TabsTrigger>
                        <TabsTrigger value="categories">Categories</TabsTrigger>
                        <TabsTrigger value="features">Features</TabsTrigger>
                        {canManageSettings && <TabsTrigger value="settings">Settings</TabsTrigger>}
                    </TabsList>

                    <TabsContent value="plans">
                        <PlansTab
                            plans={plans}
                            categories={categories}
                            features={features}
                            services={services}
                            projects={projects}
                            currencies={currencies}
                        />
                    </TabsContent>

                    <TabsContent value="categories">
                        <CategoriesTab categories={categories} />
                    </TabsContent>

                    <TabsContent value="features">
                        <FeaturesTab features={features} icons={featureIcons} />
                    </TabsContent>

                    {canManageSettings && (
                        <TabsContent value="settings">
                            <SettingsTab settings={settings} faqs={faqs} />
                        </TabsContent>
                    )}
                </Tabs>
            </div>
        </PortalLayout>
    );
}
