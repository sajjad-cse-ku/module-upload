<?php

return [
    'title' => 'Categories',
    'href' => '/categories',
    'icon' => 'FolderTree', // Lucide React icon name
    'order' => 10, // Menu order priority
    'children' => [
        [
            'title' => 'All Categories',
            'href' => '/categories',
        ],
        [
            'title' => 'Add Category',
            'href' => '/categories/create',
        ],
    ],
];
