<?php

namespace App\Contracts\Search;

use App\Models\User;

/**
 * One resource type's contribution to the portal Cmd/Ctrl+K search (M18
 * follow-up "search registry"). Each provider owns both halves of its own
 * safety story — authorize() decides whether this user should see this
 * category *at all*, search() decides which *rows* they're allowed to see
 * within it (ownership/assignment scoping) — so a new resource type can
 * never accidentally ship without an authorization check: there's no
 * "third" code path that bypasses this interface, PortalSearchService only
 * ever iterates registered providers.
 */
interface PortalSearchProvider
{
    /**
     * Display heading for this provider's result group (e.g. "Clients").
     */
    public function category(): string;

    /**
     * Whether this user should see this category of result at all. Checked
     * before search() ever runs a query — an unauthorized user never even
     * causes this provider's query to execute.
     */
    public function authorize(User $user): bool;

    /**
     * @return array<int, array{title: string, subtitle: ?string, url: string}>
     */
    public function search(User $user, string $term): array;
}
