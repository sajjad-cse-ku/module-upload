# Module Development Guide

This guide explains how to create and package modules for the Laravel React Starter Kit with Nwidart Modules integration.

## Table of Contents

- [Module Structure](#module-structure)
- [Creating a New Module](#creating-a-new-module)
- [Adding Menu Items](#adding-menu-items)
- [Database Migrations and Seeders](#database-migrations-and-seeders)
- [Packaging Your Module](#packaging-your-module)
- [Installation](#installation)

## Module Structure

A typical module has the following structure:

```
YourModule/
├── app/
│   ├── Http/
│   │   └── Controllers/
│   │       └── YourModuleController.php
│   └── Providers/
│       ├── YourModuleServiceProvider.php
│       └── RouteServiceProvider.php
├── config/
│   ├── config.php
│   └── menu.php                    # Menu configuration (required for sidebar)
├── database/
│   ├── migrations/
│   │   └── 2024_01_01_000000_create_table.php
│   └── seeders/
│       └── YourModuleDatabaseSeeder.php
├── resources/
│   ├── assets/
│   │   └── js/
│   │       └── pages/              # React pages (optional)
│   └── views/                      # Blade views (optional)
├── routes/
│   ├── web.php
│   └── api.php
├── tests/
├── composer.json
├── module.json                     # Required module metadata
├── package.json                    # Optional for frontend assets
└── vite.config.js                  # Optional for frontend assets
```

## Creating a New Module

### 1. Generate Module Using Artisan

```bash
php artisan module:make YourModule
```

This creates the basic module structure in the `Modules` directory.

### 2. Update module.json

Edit `Modules/YourModule/module.json`:

```json
{
    "name": "YourModule",
    "alias": "yourmodule",
    "description": "Description of your module",
    "keywords": [],
    "priority": 0,
    "providers": [
        "Modules\\YourModule\\app\\Providers\\YourModuleServiceProvider"
    ],
    "files": []
}
```

### 3. Create Controllers and Routes

Create your controllers in `app/Http/Controllers/`:

```php
<?php

namespace Modules\YourModule\app\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;

class YourModuleController extends Controller
{
    public function index()
    {
        return Inertia::render('yourmodule/index', [
            'items' => [],
        ]);
    }
}
```

Define routes in `routes/web.php`:

```php
<?php

use Illuminate\Support\Facades\Route;
use Modules\YourModule\app\Http\Controllers\YourModuleController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/yourmodule', [YourModuleController::class, 'index'])
        ->name('yourmodule.index');
});
```

## Adding Menu Items

Create a menu configuration file at `config/menu.php`:

```php
<?php

return [
    'title' => 'Your Module',
    'href' => '/yourmodule',
    'icon' => 'LayoutGrid',        // Lucide React icon name
    'order' => 10,                  // Menu order (lower numbers appear first)
    'children' => [                 // Optional submenu items
        [
            'title' => 'View All',
            'href' => '/yourmodule',
        ],
        [
            'title' => 'Add New',
            'href' => '/yourmodule/create',
        ],
    ],
];
```

### Available Lucide Icons

You can use any icon from [Lucide React](https://lucide.dev/icons/). Common examples:

- `LayoutGrid` - Grid layout
- `Package` - Package/box
- `Settings` - Gear icon
- `Users` - Multiple users
- `FolderTree` - Folder with tree
- `FileText` - Document
- `ShoppingCart` - Shopping cart
- `Database` - Database
- `Mail` - Email

## Database Migrations and Seeders

### Creating Migrations

```bash
php artisan module:make-migration create_items_table YourModule
```

Edit the migration file in `database/migrations/`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
```

### Creating Seeders

```bash
php artisan module:make-seed YourModuleDatabaseSeeder YourModule
```

Edit the seeder in `database/seeders/`:

```php
<?php

namespace Modules\YourModule\database\seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class YourModuleDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('items')->insert([
            ['name' => 'Sample Item 1', 'description' => 'Description 1'],
            ['name' => 'Sample Item 2', 'description' => 'Description 2'],
        ]);
    }
}
```

Don't forget to register your seeder in the module's `DatabaseSeeder`:

```php
public function run(): void
{
    $this->call([
        YourModuleDatabaseSeeder::class,
    ]);
}
```

## React Pages (Optional)

Create React pages in `resources/assets/js/pages/yourmodule/`:

```tsx
// resources/assets/js/pages/yourmodule/index.tsx
import { AppLayout } from '@/layouts/app-layout';

interface Props {
    items: any[];
}

export default function YourModuleIndex({ items }: Props) {
    return (
        <AppLayout title="Your Module">
            <div className="container mx-auto py-8">
                <h1 className="text-3xl font-bold mb-4">Your Module</h1>
                {/* Your content here */}
            </div>
        </AppLayout>
    );
}
```

## Packaging Your Module

### 1. Ensure All Files Are Present

Make sure your module includes:
- `module.json` - Module metadata
- `config/menu.php` - Menu configuration
- `composer.json` - Composer dependencies
- Database migrations and seeders
- Controllers and routes

### 2. Test Your Module Locally

```bash
# Enable the module
php artisan module:enable YourModule

# Run migrations
php artisan module:migrate YourModule

# Run seeders
php artisan module:seed YourModule
```

### 3. Create a ZIP Archive

Create a ZIP file of your module directory. The structure should be:

```
YourModule.zip
└── YourModule/
    ├── app/
    ├── config/
    ├── database/
    ├── resources/
    ├── routes/
    ├── module.json
    └── composer.json
```

**Important:** The module directory should be inside the ZIP, not the files directly.

### Command Line:

```bash
cd Modules
zip -r YourModule.zip YourModule/
```

## Installation

### Via Web Interface

1. Log in to your application
2. Navigate to **Modules** in the sidebar
3. Click **Choose File** and select your module ZIP file
4. Click **Install Module**

The system will automatically:
- Extract the module files
- Run database migrations
- Run database seeders
- Enable the module
- Add menu items to the sidebar

### Via Artisan Command

```bash
# Manually install by placing in Modules directory
cp -r /path/to/YourModule Modules/

# Enable the module
php artisan module:enable YourModule

# Run migrations
php artisan module:migrate YourModule

# Run seeders (optional)
php artisan module:seed YourModule

# Regenerate autoload files
composer dump-autoload
```

## Module Management

### Enable/Disable Modules

Modules can be enabled or disabled from the web interface without deleting them.

### Delete Modules

Modules can be deleted from the web interface. This removes all module files but does not roll back database changes.

**Note:** Always backup your database before deleting modules with database migrations.

## Best Practices

1. **Namespace Properly**: Always use the correct namespace format: `Modules\YourModule\app\...`
2. **Version Control**: Use semantic versioning in your `module.json`
3. **Database**: Always provide `down()` methods in migrations for reversibility
4. **Testing**: Test your module thoroughly before packaging
5. **Documentation**: Include a README.md in your module with specific instructions
6. **Dependencies**: List all Composer and NPM dependencies in respective files
7. **Menu Order**: Use order values in multiples of 10 to allow for future insertions

## Troubleshooting

### Module Not Appearing in Sidebar

- Ensure `config/menu.php` exists and returns a valid array
- Check that the module is enabled in `modules_statuses.json`
- Clear cache: `php artisan cache:clear`

### Migrations Not Running

- Verify migration file names follow Laravel conventions
- Check that migrations are in `database/migrations/` directory
- Run manually: `php artisan module:migrate YourModule`

### Routes Not Working

- Ensure routes are registered in `RouteServiceProvider`
- Check middleware is correctly applied
- Run `php artisan route:list` to verify routes are registered

### Classes Not Found

- Run `composer dump-autoload`
- Verify namespace in composer.json matches your file structure
- Clear config cache: `php artisan config:clear`

## Example Module

The **Category** module included in this installation serves as a complete example. Refer to:

- `/Modules/Category/` - Full module structure
- `/Modules/Category/config/menu.php` - Menu configuration example
- `/Modules/Category/app/Http/Controllers/` - Controller examples

## Support

For issues and questions:
- Check Laravel documentation: https://laravel.com/docs
- Check Nwidart Modules documentation: https://nwidart.com/laravel-modules
- Review the example Category module included in the project
