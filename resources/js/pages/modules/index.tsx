import AppLayout from '@/layouts/app-layout';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { useForm, usePage } from '@inertiajs/react';
import { FormEventHandler, useRef, useState } from 'react';
import { toast } from 'sonner';
import { Upload, Power, PowerOff, Trash2, Package, FileUp, X, MoreVertical, ExternalLink } from 'lucide-react';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';

interface Module {
    name: string;
    alias: string;
    description: string;
    enabled: boolean;
    path: string;
    menu: {
        title: string;
        href: string;
        icon?: string;
        order?: number;
    } | null;
}

interface Props {
    modules: Module[];
}

export default function ModulesIndex({ modules }: Props) {
    const fileInputRef = useRef<HTMLInputElement>(null);
    const [uploading, setUploading] = useState(false);
    const [isDragging, setIsDragging] = useState(false);
    const { data, setData, post, processing, errors } = useForm({
        module: null as File | null,
    });

    const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        if (e.target.files && e.target.files[0]) {
            setData('module', e.target.files[0]);
        }
    };

    const handleDragOver = (e: React.DragEvent<HTMLDivElement>) => {
        e.preventDefault();
        setIsDragging(true);
    };

    const handleDragLeave = (e: React.DragEvent<HTMLDivElement>) => {
        e.preventDefault();
        setIsDragging(false);
    };

    const handleDrop = (e: React.DragEvent<HTMLDivElement>) => {
        e.preventDefault();
        setIsDragging(false);

        const files = e.dataTransfer.files;
        if (files && files[0]) {
            const file = files[0];
            if (file.name.endsWith('.zip')) {
                setData('module', file);
            } else {
                toast.error('Please upload a .zip file');
            }
        }
    };

    const removeFile = () => {
        setData('module', null);
        if (fileInputRef.current) {
            fileInputRef.current.value = '';
        }
    };

    const handleUpload: FormEventHandler = (e) => {
        e.preventDefault();

        if (!data.module) {
            toast.error('Please select a module file');
            return;
        }

        setUploading(true);
        post('/modules/upload', {
            forceFormData: true,
            onSuccess: () => {
                toast.success('Module installed successfully');
                setData('module', null);
                if (fileInputRef.current) {
                    fileInputRef.current.value = '';
                }
            },
            onError: (errors) => {
                toast.error(errors.error || 'Failed to install module');
            },
            onFinish: () => {
                setUploading(false);
            },
        });
    };

    const handleEnable = (moduleName: string) => {
        post(`/modules/${moduleName}/enable`, {
            onSuccess: () => {
                toast.success('Module enabled successfully');
            },
            onError: (errors) => {
                toast.error(errors.error || 'Failed to enable module');
            },
        });
    };

    const handleDisable = (moduleName: string) => {
        post(`/modules/${moduleName}/disable`, {
            onSuccess: () => {
                toast.success('Module disabled successfully');
            },
            onError: (errors) => {
                toast.error(errors.error || 'Failed to disable module');
            },
        });
    };

    const handleDelete = (moduleName: string) => {
        if (!confirm(`Are you sure you want to delete the "${moduleName}" module? This action cannot be undone.`)) {
            return;
        }

        // Using Inertia router for DELETE request
        const { router } = require('@inertiajs/react');
        router.delete(`/modules/${moduleName}`, {
            onSuccess: () => {
                toast.success('Module deleted successfully');
            },
            onError: (errors: any) => {
                toast.error(errors.error || 'Failed to delete module');
            },
        });
    };

    return (
        <AppLayout title="Module Management">
            <div className="container mx-auto py-8 px-4">
                <div className="mb-8">
                    <h1 className="text-3xl font-bold mb-2">Module Management</h1>
                    <p className="text-muted-foreground">
                        Upload, install, and manage your application modules
                    </p>
                </div>

                {/* Upload Section */}
                <Card className="mb-8">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Upload className="h-5 w-5" />
                            Upload New Module
                        </CardTitle>
                        <CardDescription>
                            Drag and drop your module .zip file or click to browse
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleUpload} className="space-y-4">
                            {/* Drag and Drop Area */}
                            <div
                                onDragOver={handleDragOver}
                                onDragLeave={handleDragLeave}
                                onDrop={handleDrop}
                                onClick={() => fileInputRef.current?.click()}
                                className={`
                                    relative border-2 border-dashed rounded-lg p-8 transition-all cursor-pointer
                                    ${isDragging
                                        ? 'border-primary bg-primary/5 scale-[1.02]'
                                        : 'border-gray-300 dark:border-gray-700 hover:border-primary/50 hover:bg-gray-50 dark:hover:bg-gray-900'
                                    }
                                    ${data.module ? 'bg-primary/5 border-primary' : ''}
                                `}
                            >
                                <input
                                    ref={fileInputRef}
                                    type="file"
                                    accept=".zip"
                                    onChange={handleFileChange}
                                    className="hidden"
                                />

                                {!data.module ? (
                                    <div className="flex flex-col items-center justify-center text-center">
                                        <div className="rounded-full bg-primary/10 p-4 mb-4">
                                            <FileUp className="h-8 w-8 text-primary" />
                                        </div>
                                        <p className="text-lg font-semibold mb-1">
                                            {isDragging ? 'Drop your file here' : 'Choose a file or drag it here'}
                                        </p>
                                        <p className="text-sm text-muted-foreground mb-4">
                                            Upload a .zip file containing your module (max 50MB)
                                        </p>
                                        <Button type="button" variant="outline" size="sm">
                                            Browse Files
                                        </Button>
                                    </div>
                                ) : (
                                    <div className="flex items-center justify-between">
                                        <div className="flex items-center gap-3">
                                            <div className="rounded-lg bg-primary/10 p-3">
                                                <Package className="h-6 w-6 text-primary" />
                                            </div>
                                            <div>
                                                <p className="font-medium">{data.module.name}</p>
                                                <p className="text-sm text-muted-foreground">
                                                    {(data.module.size / 1024).toFixed(2)} KB
                                                </p>
                                            </div>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            onClick={(e) => {
                                                e.stopPropagation();
                                                removeFile();
                                            }}
                                        >
                                            <X className="h-4 w-4" />
                                        </Button>
                                    </div>
                                )}
                            </div>

                            {errors.error && (
                                <div className="rounded-lg bg-destructive/10 border border-destructive/20 p-3">
                                    <p className="text-sm text-destructive">{errors.error}</p>
                                </div>
                            )}

                            {/* Install Button */}
                            <div className="flex justify-end">
                                <Button
                                    type="submit"
                                    disabled={processing || uploading || !data.module}
                                    className="min-w-32"
                                >
                                    {uploading ? (
                                        <>
                                            <div className="animate-spin rounded-full h-4 w-4 border-2 border-current border-t-transparent mr-2" />
                                            Installing...
                                        </>
                                    ) : (
                                        <>
                                            <Upload className="h-4 w-4 mr-2" />
                                            Install Module
                                        </>
                                    )}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                {/* Modules List Header */}
                <div className="flex items-center justify-between mb-6">
                    <div>
                        <h2 className="text-2xl font-bold tracking-tight">Installed Modules</h2>
                        <p className="text-muted-foreground">
                            {modules.length} {modules.length === 1 ? 'module' : 'modules'} installed
                        </p>
                    </div>
                </div>

                {/* Modules Grid */}
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    {modules.length === 0 ? (
                        <div className="col-span-full">
                            <Card className="border-dashed">
                                <CardContent className="flex flex-col items-center justify-center py-16">
                                    <div className="rounded-full bg-muted p-4 mb-4">
                                        <Package className="h-8 w-8 text-muted-foreground" />
                                    </div>
                                    <h3 className="text-lg font-semibold mb-1">No Modules Installed</h3>
                                    <p className="text-sm text-muted-foreground text-center max-w-sm">
                                        Upload your first module to get started with extending your application
                                    </p>
                                </CardContent>
                            </Card>
                        </div>
                    ) : (
                        modules.map((module) => (
                            <Card key={module.name} className="group relative overflow-hidden hover:shadow-md transition-shadow">
                                <CardHeader className="pb-3">
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="flex items-center gap-3 flex-1 min-w-0">
                                            <div className={`
                                                flex h-12 w-12 shrink-0 items-center justify-center rounded-lg
                                                ${module.enabled ? 'bg-primary/10' : 'bg-muted'}
                                            `}>
                                                <Package className={`h-6 w-6 ${module.enabled ? 'text-primary' : 'text-muted-foreground'}`} />
                                            </div>
                                            <div className="flex-1 min-w-0">
                                                <h3 className="font-semibold truncate">{module.name}</h3>
                                                <Badge
                                                    variant={module.enabled ? 'default' : 'secondary'}
                                                    className="mt-1"
                                                >
                                                    {module.enabled ? 'Active' : 'Inactive'}
                                                </Badge>
                                            </div>
                                        </div>
                                        <DropdownMenu>
                                            <DropdownMenuTrigger asChild>
                                                <Button variant="ghost" size="icon" className="h-8 w-8 shrink-0">
                                                    <MoreVertical className="h-4 w-4" />
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent align="end" className="w-48">
                                                {module.enabled ? (
                                                    <DropdownMenuItem
                                                        onClick={() => handleDisable(module.name)}
                                                        disabled={processing}
                                                    >
                                                        <PowerOff className="h-4 w-4 mr-2" />
                                                        Disable
                                                    </DropdownMenuItem>
                                                ) : (
                                                    <DropdownMenuItem
                                                        onClick={() => handleEnable(module.name)}
                                                        disabled={processing}
                                                    >
                                                        <Power className="h-4 w-4 mr-2" />
                                                        Enable
                                                    </DropdownMenuItem>
                                                )}
                                                {module.menu && module.enabled && (
                                                    <>
                                                        <DropdownMenuItem asChild>
                                                            <a href={module.menu.href} className="flex items-center">
                                                                <ExternalLink className="h-4 w-4 mr-2" />
                                                                Open Module
                                                            </a>
                                                        </DropdownMenuItem>
                                                        <DropdownMenuSeparator />
                                                    </>
                                                )}
                                                <DropdownMenuItem
                                                    onClick={() => handleDelete(module.name)}
                                                    disabled={processing}
                                                    className="text-destructive focus:text-destructive"
                                                >
                                                    <Trash2 className="h-4 w-4 mr-2" />
                                                    Delete
                                                </DropdownMenuItem>
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                    </div>
                                </CardHeader>
                                <CardContent className="pb-4">
                                    <p className="text-sm text-muted-foreground line-clamp-2 min-h-[2.5rem]">
                                        {module.description || 'No description available'}
                                    </p>
                                    {module.menu && (
                                        <div className="mt-3 pt-3 border-t">
                                            <div className="flex items-center gap-2 text-xs text-muted-foreground">
                                                <span className="font-medium">Route:</span>
                                                <code className="px-1.5 py-0.5 rounded bg-muted">
                                                    {module.menu.href}
                                                </code>
                                            </div>
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        ))
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
