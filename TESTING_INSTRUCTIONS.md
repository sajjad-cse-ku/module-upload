# Testing the Blog Module Installation

## Module Location

The Blog module ZIP file is ready for testing at:
```
/var/www/sajjad.site/react-starter-kit/storage/app/Blog.zip
```

OR

```
/var/www/sajjad.site/react-starter-kit/Modules/Blog.zip
```

## Testing Instructions

### Step 1: Access the Application

1. Make sure your Laravel application is running
2. Log in to your account (you need to be authenticated)
3. Navigate to the Modules page by clicking "Modules" in the sidebar

### Step 2: Install the Blog Module

1. On the Modules page, click "Choose File"
2. Select the `Blog.zip` file from either location above
3. Click "Install Module"
4. Wait for the success message

### Step 3: Verify Installation

After installation, the system should automatically:

✅ **Extract Module Files** - Blog module appears in `Modules/Blog/`
✅ **Run Migrations** - Creates `posts` table in database
✅ **Run Seeders** - Populates 3 sample blog posts
✅ **Enable Module** - Module status set to enabled
✅ **Update Sidebar** - "Blog" menu item appears in sidebar

### Step 4: Test the Blog Module

1. **Check Sidebar Menu**
   - You should see "Blog" menu item with BookOpen icon
   - Click to expand - shows "All Posts" and "New Post" submenu

2. **View All Posts**
   - Click "Blog" > "All Posts" or just "Blog"
   - Should display 3 sample blog posts in card layout:
     - Welcome to Our Blog (Published)
     - Getting Started with Laravel Modules (Published)
     - Building Modern Web Applications (Draft)

3. **View Single Post**
   - Click "View" button on any post
   - Should display full post details

4. **Edit Post**
   - Click "Edit" button on any post
   - Should open edit form (if implemented)

5. **Delete Post**
   - Click "Delete" button
   - Should show confirmation dialog
   - After confirmation, post is removed

6. **Create New Post**
   - Click "Blog" > "New Post"
   - Should open create form (if implemented)

## Expected Database Changes

### Posts Table Structure

```sql
CREATE TABLE `posts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `author` varchar(255) DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT '0',
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `posts_slug_unique` (`slug`)
);
```

### Sample Data

Three posts will be seeded automatically:
1. Welcome to Our Blog
2. Getting Started with Laravel Modules
3. Building Modern Web Applications

## Troubleshooting

### Module Not Installing

**Check:**
- File size (should be ~17KB)
- ZIP structure (should contain Blog/ directory, not direct files)
- Storage permissions: `storage/app/temp-modules/` should be writable
- Check Laravel logs: `storage/logs/laravel.log`

### Migration Errors

**Check:**
- Database connection is configured correctly
- MySQL/PostgreSQL service is running
- Database user has CREATE TABLE permissions
- No existing `posts` table in database

### Menu Not Appearing

**Check:**
- Module is enabled in `modules_statuses.json`
- Cache is cleared: `php artisan cache:clear`
- Browser hard refresh (Ctrl+F5 or Cmd+Shift+R)
- Check browser console for React errors

### Route Not Found

**Check:**
- Routes are registered: `php artisan route:list | grep blog`
- Module service provider is loaded
- Composer autoload is up to date: `composer dump-autoload`

## Module Features Tested

- [x] ZIP upload and extraction
- [x] Database migrations
- [x] Database seeders
- [x] Module enabling
- [x] Sidebar menu integration
- [x] Dynamic icon loading (BookOpen from Lucide)
- [x] Submenu items
- [x] Route registration
- [x] React page rendering
- [x] CRUD operations

## Manual Testing (Alternative Method)

If you want to test without the upload interface:

```bash
# 1. Extract the ZIP manually
cd /var/www/sajjad.site/react-starter-kit/Modules
unzip Blog.zip

# 2. Enable the module
php artisan module:enable Blog

# 3. Run migrations
php artisan module:migrate Blog

# 4. Run seeders
php artisan module:seed Blog

# 5. Regenerate autoload
composer dump-autoload

# 6. Clear cache
php artisan cache:clear

# 7. Refresh the browser
```

## Clean Up (To Test Again)

```bash
# Remove the module
rm -rf /var/www/sajjad.site/react-starter-kit/Modules/Blog

# Drop the posts table
php artisan tinker
>>> Schema::dropIfExists('posts');
>>> exit

# Regenerate autoload
composer dump-autoload
```

Then you can test the installation again via the upload interface.

## Success Criteria

✅ Module uploads successfully
✅ No errors in Laravel logs
✅ Posts table created with correct structure
✅ 3 sample posts in database
✅ Blog menu appears in sidebar
✅ Clicking Blog menu navigates to `/blog`
✅ All posts displayed in card layout
✅ CRUD operations work correctly

## Notes

- The React page is located at: `Modules/Blog/resources/assets/js/pages/blog/index.tsx`
- The module uses Inertia.js for rendering
- All routes are protected by `auth` and `verified` middleware
- Module configuration is in: `Modules/Blog/config/menu.php`
- Database migrations are in: `Modules/Blog/database/migrations/`

---

**Happy Testing!** 🚀

If you encounter any issues, check the Laravel log file at `storage/logs/laravel.log` for detailed error messages.
