<?php

namespace App\Http\Controllers;

use App\Services\ModuleInstaller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

class ModuleController extends Controller
{
    protected ModuleInstaller $installer;

    public function __construct(ModuleInstaller $installer)
    {
        $this->installer = $installer;
    }

    /**
     * Display module management page
     */
    public function index()
    {
        $modules = $this->installer->getAllModules();

        return Inertia::render('modules/index', [
            'modules' => $modules,
        ]);
    }

    /**
     * Upload and install a module
     */
    public function upload(Request $request)
    {
        $request->validate([
            'module' => 'required|file|mimes:zip|max:51200', // Max 50MB
        ]);

        try {
            $file = $request->file('module');

            if (!$file) {
                throw new \Exception('No file uploaded');
            }

            if (!$file->isValid()) {
                throw new \Exception('File upload failed: ' . $file->getErrorMessage());
            }

            // Get the temporary uploaded file path
            $tempUploadPath = $file->getRealPath();

            // Create destination path
            $fileName = time() . '_' . $file->getClientOriginalName();
            $destinationPath = storage_path('app/temp-modules/' . $fileName);

            // Log for debugging
            \Log::info('Temp upload path: ' . $tempUploadPath);
            \Log::info('Destination path: ' . $destinationPath);

            // Copy the uploaded file to our temp directory
            if (!copy($tempUploadPath, $destinationPath)) {
                throw new \Exception('Failed to copy uploaded file to temporary storage');
            }

            // Verify file exists
            if (!File::exists($destinationPath)) {
                throw new \Exception('Uploaded file not found at: ' . $destinationPath);
            }

            \Log::info('File copied successfully, size: ' . filesize($destinationPath) . ' bytes');

            $result = $this->installer->installFromZip($destinationPath);

            // Clean up temp file
            File::delete($destinationPath);

            return back()->with('success', $result['message']);
        } catch (\Exception $e) {
            \Log::error('Module upload failed: ' . $e->getMessage());
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Enable a module
     */
    public function enable(string $module)
    {
        try {
            $success = $this->installer->enable($module);

            if (!$success) {
                return back()->withErrors(['error' => 'Module not found']);
            }

            // Run migrations after enabling
            try {
                \Artisan::call('module:migrate', [
                    'module' => $module,
                    '--force' => true
                ]);
                \Log::info("Migrations run successfully for module: {$module}");
            } catch (\Exception $e) {
                \Log::error("Migration failed for module {$module}: " . $e->getMessage());
                return back()->withErrors(['error' => "Module enabled but migration failed: " . $e->getMessage()]);
            }

            // Run seeders after migrations
            try {
                \Artisan::call('module:seed', [
                    'module' => $module,
                    '--force' => true
                ]);
                \Log::info("Seeders run successfully for module: {$module}");
            } catch (\Exception $e) {
                \Log::warning("Seeder failed for module {$module}: " . $e->getMessage());
                // Don't fail if seeders fail, just log warning
            }

            return back()->with('success', "Module '{$module}' enabled successfully and migrations/seeders executed");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Disable a module
     */
    public function disable(string $module)
    {
        try {
            $success = $this->installer->disable($module);

            if ($success) {
                return back()->with('success', "Module '{$module}' disabled successfully");
            }

            return back()->withErrors(['error' => 'Module not found']);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Delete a module
     */
    public function destroy(string $module)
    {
        try {
            $success = $this->installer->delete($module);

            if ($success) {
                return back()->with('success', "Module '{$module}' deleted successfully");
            }

            return back()->withErrors(['error' => 'Module not found']);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Get module menu items for frontend
     */
    public function getMenuItems()
    {
        $modules = $this->installer->getAllModules();
        $menuItems = [];

        foreach ($modules as $module) {
            if ($module['enabled'] && $module['menu']) {
                $menuItems[] = $module['menu'];
            }
        }

        return response()->json(['items' => $menuItems]);
    }
}
