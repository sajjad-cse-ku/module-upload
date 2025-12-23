<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Nwidart\Modules\Facades\Module;
use ZipArchive;

class ModuleInstaller
{
    /**
     * Extract and install a module from uploaded zip file
     */
    public function installFromZip(string $zipPath): array
    {
        // Verify file exists
        if (!file_exists($zipPath)) {
            throw new \Exception("ZIP file not found at: {$zipPath}");
        }

        // Verify file is a valid ZIP
        if (mime_content_type($zipPath) !== 'application/zip') {
            $actualType = mime_content_type($zipPath);
            throw new \Exception("File is not a valid ZIP archive. Detected type: {$actualType}");
        }

        $zip = new ZipArchive;
        $result = $zip->open($zipPath);

        if ($result !== true) {
            $errorMessages = [
                ZipArchive::ER_EXISTS => 'File already exists',
                ZipArchive::ER_INCONS => 'ZIP archive inconsistent',
                ZipArchive::ER_INVAL => 'Invalid argument',
                ZipArchive::ER_MEMORY => 'Memory allocation failure',
                ZipArchive::ER_NOENT => 'No such file',
                ZipArchive::ER_NOZIP => 'Not a ZIP archive',
                ZipArchive::ER_OPEN => 'Cannot open file',
                ZipArchive::ER_READ => 'Read error',
                ZipArchive::ER_SEEK => 'Seek error',
            ];

            $errorMsg = $errorMessages[$result] ?? "Unknown error (code: {$result})";
            throw new \Exception("Failed to open ZIP file: {$errorMsg}");
        }

        // Get module name from module.json inside zip
        $moduleName = $this->getModuleNameFromZip($zip);

        if (!$moduleName) {
            $zip->close();
            throw new \Exception('Invalid module: module.json not found or invalid');
        }

        $modulesPath = base_path('Modules');
        $moduleDestination = $modulesPath . '/' . $moduleName;

        // Check if module already exists
        if (File::exists($moduleDestination)) {
            $zip->close();
            throw new \Exception("Module '{$moduleName}' already exists");
        }

        // Extract the zip file
        try {
            $zip->extractTo($modulesPath);
            $zip->close();
        } catch (\Exception $e) {
            $zip->close();
            throw new \Exception('Failed to extract module: ' . $e->getMessage());
        }

        // Enable the module first (so it's recognized by the module system)
        $this->enableModule($moduleName);

        // Install composer dependencies if composer.json exists (before migrations)
        $this->installComposerDependencies($moduleDestination);

        // Clear all caches to ensure the module is fully recognized
        Artisan::call('cache:clear');
        Artisan::call('config:clear');

        // Clear module cache
        try {
            Artisan::call('module:cache');
        } catch (\Exception $e) {
            Log::warning("Module cache clear failed: " . $e->getMessage());
        }

        // Give the system a moment to recognize the new module
        usleep(500000); // 0.5 seconds

        // Run migrations
        try {
            Log::info("Running migrations for module: {$moduleName}");
            $result = Artisan::call('module:migrate', [
                'module' => $moduleName,
                '--force' => true
            ]);
            Log::info("Migration result: " . $result);
        } catch (\Exception $e) {
            Log::error("Migration failed for module {$moduleName}: " . $e->getMessage());
            Log::error("Migration trace: " . $e->getTraceAsString());
            throw new \Exception('Migration failed: ' . $e->getMessage());
        }

        // Run seeders
        try {
            $this->runModuleSeeders($moduleName);
        } catch (\Exception $e) {
            Log::warning("Seeder failed for module {$moduleName}: " . $e->getMessage());
            // Don't throw exception for seeders, just log warning
        }

        // Install npm dependencies if package.json exists
        $this->installNpmDependencies($moduleDestination);

        return [
            'success' => true,
            'module' => $moduleName,
            'message' => "Module '{$moduleName}' installed successfully"
        ];
    }

    /**
     * Get module name from module.json inside zip
     */
    private function getModuleNameFromZip(ZipArchive $zip): ?string
    {
        // Try to find module.json in the root or first directory
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);

            if (str_ends_with($filename, 'module.json')) {
                $content = $zip->getFromIndex($i);
                $json = json_decode($content, true);

                if (isset($json['name'])) {
                    return $json['name'];
                }
            }
        }

        return null;
    }

    /**
     * Run migrations for a specific module
     */
    private function runModuleMigrations(string $moduleName): void
    {
        Artisan::call('module:migrate', [
            'module' => $moduleName,
            '--force' => true
        ]);
    }

    /**
     * Run seeders for a specific module
     */
    private function runModuleSeeders(string $moduleName): void
    {
        Artisan::call('module:seed', [
            'module' => $moduleName,
            '--force' => true
        ]);
    }

    /**
     * Enable a module
     */
    private function enableModule(string $moduleName): void
    {
        $module = Module::find($moduleName);

        if ($module) {
            $module->enable();
        }
    }

    /**
     * Install composer dependencies for module
     */
    private function installComposerDependencies(string $modulePath): void
    {
        $composerPath = $modulePath . '/composer.json';

        if (File::exists($composerPath)) {
            // Run composer dump-autoload to register new module
            exec('cd ' . base_path() . ' && composer dump-autoload 2>&1', $output, $returnCode);

            if ($returnCode !== 0) {
                Log::warning("Composer autoload failed: " . implode("\n", $output));
            }
        }
    }

    /**
     * Install npm dependencies for module
     */
    private function installNpmDependencies(string $modulePath): void
    {
        $packagePath = $modulePath . '/package.json';

        if (File::exists($packagePath)) {
            // Don't run npm install automatically as it might take long
            // Log that manual npm install is needed
            Log::info("Module has package.json. Run 'npm install' and 'npm run build' to compile assets.");
        }
    }

    /**
     * Get all installed modules with their info
     */
    public function getAllModules(): array
    {
        $modules = Module::all();
        $result = [];

        foreach ($modules as $module) {
            $result[] = [
                'name' => $module->getName(),
                'alias' => $module->getLowerName(),
                'description' => $module->getDescription(),
                'enabled' => $module->isEnabled(),
                'path' => $module->getPath(),
                'menu' => $this->getModuleMenu($module->getName()),
            ];
        }

        return $result;
    }

    /**
     * Get module menu configuration
     */
    private function getModuleMenu(string $moduleName): ?array
    {
        $menuPath = base_path("Modules/{$moduleName}/config/menu.php");

        if (File::exists($menuPath)) {
            return require $menuPath;
        }

        return null;
    }

    /**
     * Enable a module by name
     */
    public function enable(string $moduleName): bool
    {
        $module = Module::find($moduleName);

        if ($module) {
            $module->enable();
            return true;
        }

        return false;
    }

    /**
     * Disable a module by name
     */
    public function disable(string $moduleName): bool
    {
        $module = Module::find($moduleName);

        if ($module) {
            $module->disable();
            return true;
        }

        return false;
    }

    /**
     * Delete a module
     */
    public function delete(string $moduleName): bool
    {
        $module = Module::find($moduleName);

        if ($module) {
            $module->delete();
            return true;
        }

        return false;
    }
}
