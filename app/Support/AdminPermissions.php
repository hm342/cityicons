<?php

namespace App\Support;

class AdminPermissions
{
    /**
     * Granular admin capability groups used across RBAC middleware, sidebar, and Role Builder UI.
     *
     * @return array<string, array{label: string, icon: string, description: string, permissions: array<string, array{label: string, hint: string}>}>
     */
    public static function groups(): array
    {
        return [
            'overview' => [
                'label' => 'Dashboard & Overview',
                'icon' => 'fa-solid fa-chart-line',
                'description' => 'Access workspace metrics, activity summaries, and city analytics.',
                'permissions' => [
                    'dashboard.view' => [
                        'label' => 'View Dashboard',
                        'hint' => 'See overview KPIs and recent activity feeds.',
                    ],
                ],
            ],
            'articles' => [
                'label' => 'Articles & Stories',
                'icon' => 'fa-solid fa-newspaper',
                'description' => 'Manage editorial features, city stories, and dispatches.',
                'permissions' => [
                    'articles.view' => [
                        'label' => 'View Stories',
                        'hint' => 'Browse and search stories within allowed cities.',
                    ],
                    'articles.create' => [
                        'label' => 'Create Stories',
                        'hint' => 'Compose new articles and dispatches.',
                    ],
                    'articles.edit' => [
                        'label' => 'Edit Stories',
                        'hint' => 'Modify headlines, copy, media, and tags.',
                    ],
                    'articles.publish' => [
                        'label' => 'Publish & Bulk Status',
                        'hint' => 'Publish, draft, archive, and notify subscribers.',
                    ],
                    'articles.delete' => [
                        'label' => 'Trash & Delete Stories',
                        'hint' => 'Move stories to trash, restore, or permanently delete.',
                    ],
                ],
            ],
            'people' => [
                'label' => 'People Directory (Icons & Rising)',
                'icon' => 'fa-solid fa-users',
                'description' => 'Control Icon profiles, Rising stars, and The List entries.',
                'permissions' => [
                    'people.view' => [
                        'label' => 'View Profiles',
                        'hint' => 'Browse documented profiles in allowed cities.',
                    ],
                    'people.create' => [
                        'label' => 'Add Profiles',
                        'hint' => 'Create new Icon or Rising talent profiles.',
                    ],
                    'people.edit' => [
                        'label' => 'Edit Profiles',
                        'hint' => 'Update biographies, portraits, and monthly archive dates.',
                    ],
                    'people.publish' => [
                        'label' => 'Publish & Bulk Status',
                        'hint' => 'Publish or unpublish profiles in bulk or individually.',
                    ],
                    'people.delete' => [
                        'label' => 'Trash & Delete Profiles',
                        'hint' => 'Move profiles to trash, restore, or permanently delete.',
                    ],
                ],
            ],
            'nominations' => [
                'label' => 'Nominations & Submissions',
                'icon' => 'fa-solid fa-inbox',
                'description' => 'Review public story nominations and convert to profiles.',
                'permissions' => [
                    'nominations.view' => [
                        'label' => 'View Nominations',
                        'hint' => 'Read submitted nominations and notes.',
                    ],
                    'nominations.manage' => [
                        'label' => 'Review, Convert & Delete',
                        'hint' => 'Approve, reject, convert to People profile, or delete.',
                    ],
                ],
            ],
            'taxonomy' => [
                'label' => 'Categories & Tags',
                'icon' => 'fa-solid fa-folder-tree',
                'description' => 'Organize editorial sections and story tags.',
                'permissions' => [
                    'categories.view' => [
                        'label' => 'View Categories',
                        'hint' => 'See available editorial categories.',
                    ],
                    'categories.manage' => [
                        'label' => 'Create & Delete Categories',
                        'hint' => 'Add, update, and remove categories.',
                    ],
                    'tags.view' => [
                        'label' => 'View Tags',
                        'hint' => 'See existing story and profile tags.',
                    ],
                    'tags.manage' => [
                        'label' => 'Create & Delete Tags',
                        'hint' => 'Add, rename, and delete tags.',
                    ],
                ],
            ],
            'publishing' => [
                'label' => 'Partners, Magazine & Subscribers',
                'icon' => 'fa-solid fa-book-open',
                'description' => 'Manage commercial partners, print/digital issues, and email list.',
                'permissions' => [
                    'brands.view' => [
                        'label' => 'View Featured Partners',
                        'hint' => 'See brand collaborators and disclosure labels.',
                    ],
                    'brands.manage' => [
                        'label' => 'Manage Featured Partners',
                        'hint' => 'Create, edit, and delete brand partners.',
                    ],
                    'magazine.view' => [
                        'label' => 'View Magazine Editions',
                        'hint' => 'Browse digital and print magazine issues.',
                    ],
                    'magazine.manage' => [
                        'label' => 'Manage Magazine Editions',
                        'hint' => 'Release, edit, and delete magazine issues.',
                    ],
                    'subscribers.view' => [
                        'label' => 'View & Export Subscribers',
                        'hint' => 'Browse subscriber list and export CSV.',
                    ],
                    'subscribers.manage' => [
                        'label' => 'Remove Subscribers',
                        'hint' => 'Delete subscriber records.',
                    ],
                ],
            ],
            'builders' => [
                'label' => 'Pages, Landing & City Section Builders',
                'icon' => 'fa-solid fa-layer-group',
                'description' => 'Control custom menu pages, landing page layout, and city page sections.',
                'permissions' => [
                    'pages.manage' => [
                        'label' => 'Custom Pages Builder',
                        'hint' => 'Create custom menu pages picking page title and dynamic data.',
                    ],
                    'city_sections.manage' => [
                        'label' => 'City Page Sections & Nav',
                        'hint' => 'Toggle, rename, and reorder sections inside assigned city pages.',
                    ],
                ],
            ],
            'administration' => [
                'label' => 'Network, Design & Access Control',
                'icon' => 'fa-solid fa-user-shield',
                'description' => 'High-level platform architecture, national menus, cities, roles, and users.',
                'permissions' => [
                    'cities.manage' => [
                        'label' => 'Add, Edit & Delete Cities',
                        'hint' => 'Create clean city editions, edit branding, or delete cities.',
                    ],
                    'navigation.manage' => [
                        'label' => 'Manage National Navigation & Cities Box',
                        'hint' => 'Configure All-India header drawer, footer, and Cities Box.',
                    ],
                    'settings.manage' => [
                        'label' => 'Landing Page & Design Settings',
                        'hint' => 'Control landing sections, 1/2/multiple cities, themes, and footer CTAs.',
                    ],
                    'roles.manage' => [
                        'label' => 'Define Roles & Permissions',
                        'hint' => 'Create custom roles with granular module and city access.',
                    ],
                    'users.manage' => [
                        'label' => 'Manage Team Users',
                        'hint' => 'Create, edit, assign roles/cities, and remove team accounts.',
                    ],
                ],
            ],
        ];
    }

    /**
     * Flat list of all valid permission keys.
     *
     * @return array<int, string>
     */
    public static function allKeys(): array
    {
        $keys = [];
        foreach (self::groups() as $group) {
            foreach (array_keys($group['permissions']) as $permKey) {
                $keys[] = $permKey;
            }
        }

        return $keys;
    }

    /**
     * Default permissions for the Editor system role.
     *
     * @return array<int, string>
     */
    public static function editorDefaults(): array
    {
        return [
            'dashboard.view',
            'articles.view',
            'articles.create',
            'articles.edit',
            'articles.publish',
            'articles.delete',
            'people.view',
            'people.create',
            'people.edit',
            'people.publish',
            'people.delete',
            'nominations.view',
            'nominations.manage',
            'categories.view',
            'categories.manage',
            'tags.view',
            'tags.manage',
            'brands.view',
            'brands.manage',
            'magazine.view',
            'magazine.manage',
            'subscribers.view',
            'subscribers.manage',
            'pages.manage',
            'city_sections.manage',
        ];
    }

    /**
     * Default permissions for the Contributor system role.
     *
     * @return array<int, string>
     */
    public static function contributorDefaults(): array
    {
        return [
            'dashboard.view',
            'articles.view',
            'articles.create',
            'articles.edit',
            'people.view',
            'people.create',
            'people.edit',
        ];
    }
}
