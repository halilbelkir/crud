<?php

namespace crudPackage;

use crudPackage\Exceptions\ForeignKeyConstraintException;
use crudPackage\Library\Translation\ModelTranslate;
use crudPackage\Models\DataTranslate;
use crudPackage\Services\ForeignKeyInspectorService;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\FileLoader;
use Illuminate\Cookie\Middleware\EncryptCookies;
use crudPackage\Support\Viewport;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Database\Eloquent\Model;
use crudPackage\Listeners\GlobalCrudListener;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobFailed;
use \Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use crudPackage\Models\Crud;
use crudPackage\Library\Relationships\CrudRelationships;
use crudPackage\Library\Theme\ThemeManager;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class CrudServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->runMigrations();

        $packagePublic = __DIR__ . '/../public';
        $laravelPublic = public_path('crud');

        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadHelpers();
        $this->loadViewsFrom(ThemeManager::viewPaths(), 'crudPackage');
        $this->registerErrorPages();


        if (is_link($laravelPublic))
        {
            unlink($laravelPublic);
        }

        if (!file_exists($laravelPublic))
        {
            self::copyDirectory($packagePublic, $laravelPublic);
        }

        config(['auth.providers.users.model' => \crudPackage\Models\User::class]);

        config(
            [
                'auth.passwords.invites' => config('auth.passwords.invites',
                    [
                        'provider' => 'users',
                        'table'    => config('auth.passwords.users.table', 'password_reset_tokens'),
                        'expire'   => 60 * 24 * 7,
                        'throttle' => 60,
                    ]),
            ]);

        $uploadDisk = config('filesystems.disks.upload');

        if (($uploadDisk['driver'] ?? null) == 'local' && !isset($uploadDisk['permissions']))
        {
            config(
                [
                    'filesystems.disks.upload.permissions'          =>
                        [
                            'dir'  => ['public' => 0755],
                            'file' => ['public' => 0644],
                        ],
                    'filesystems.disks.upload.directory_visibility' => 'public',
                    'filesystems.disks.upload.visibility'           => 'public',
                ]
            );
        }

        $this->app['router']->aliasMiddleware('variables', \crudPackage\Http\Middleware\Variables::class);
        $this->app['router']->aliasMiddleware('checkPermission', \crudPackage\Http\Middleware\CheckPermission::class);
        $this->app['router']->aliasMiddleware('clearFrontCache', \crudPackage\Http\Middleware\ClearFrontCache::class);

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../routes/web.php' => base_path('routes/web.php'),
                __DIR__.'/../resources/lang' => base_path('resources/lang'),
            ], 'all');

            $this->publishes(
                [
                    __DIR__.'/../resources/lang' => $this->app['path.lang'],
                ], 'crud-lang');
        }

        Crud::with('getRelationships')->get()->each(function ($crud)
        {
            (new CrudRelationships($crud))->create();
        });

        Builder::macro('getTranslate', function (string $locale)
        {
            return new ModelTranslate($this->getModel(), $locale);
        });

        Builder::macro('orderByTranslate', function (
            string $column,
            string $direction = 'asc',
            ?string $locale = null
        ) {

            $model  = $this->getModel();
            $table  = $model->getTable();
            $locale = $locale ?? app()->getLocale();

            if (empty($locale) || !function_exists('multipleLanguages') || !multipleLanguages())
            {
                return $this->orderBy("{$table}.{$column}", $direction);
            }

            $this->select("{$table}.*");

            $translated = match (true)
            {
                \crudPackage\Support\ColumnType::integer($table, $column) => 'CAST(dt_order.value AS SIGNED)',
                \crudPackage\Support\ColumnType::decimal($table, $column) => 'CAST(dt_order.value AS DECIMAL(65, 10))',
                default                                                   => 'dt_order.value',
            };

            return $this->leftJoin('data_translates as dt_order', function ($join) use (
                $table, $model, $column, $locale
            ) {
                $join->on('dt_order.foreign_key', '=', "{$table}.id")
                    ->where('dt_order.model', get_class($model))
                    ->where('dt_order.column_name', $column)
                    ->where('dt_order.locale', $locale);
            })
                ->orderByRaw("COALESCE({$translated}, {$table}.{$column}) {$direction}");
        });

        Builder::macro('deleteTranslation', function ()
        {
            $model = $this->getModel();

            DataTranslate::where('model', get_class($model))
                ->where('foreign_key', $model->getKey())
                ->delete();

            return true;
        });

        Builder::macro('safeDelete', function ()
        {
            $model = $this->getModel();

            try
            {
                return $model->delete();
            }
            catch (\Exception $e)
            {
                if ($e->errorInfo[1] == 1451)
                {
                    $service   = app(ForeignKeyInspectorService::class);
                    $relations = $service->getDependentTables($model->getTable());

                    throw new ForeignKeyConstraintException(
                        'Bu kayıt başka verilerle ilişkili olduğu için silinemiyor.',
                        $relations,
                        $e->errorInfo
                    );
                }

                throw new ForeignKeyConstraintException(
                    $e->getMessage(),
                    [],
                    $e->errorInfo
                );
            }
        });

        Queue::createPayloadUsing(function ()
        {
            return auth()->check() ? ['crudCauserId' => auth()->id()] : [];
        });

        Event::listen(JobProcessing::class, function (JobProcessing $event)
        {
            $causerId = $event->job->payload()['crudCauserId'] ?? null;

            if ($causerId)
            {
                $this->app->instance('crud.causer_id', $causerId);
            }
        });

        Event::listen(JobProcessed::class, function ()
        {
            $this->app->forgetInstance('crud.causer_id');
        });

        Event::listen(JobFailed::class, function ()
        {
            $this->app->forgetInstance('crud.causer_id');
        });

        Event::listen('eloquent.created: *', function (string $event, array $data)
        {
            app(GlobalCrudListener::class)->created($data[0]);
        });

        Event::listen('eloquent.updated: *', function (string $event, array $data)
        {
            app(GlobalCrudListener::class)->updated($data[0]);
        });

        Event::listen('eloquent.deleted: *', function (string $event, array $data)
        {
            app(GlobalCrudListener::class)->deleted($data[0]);
        });
    }

    protected function runMigrations()
    {
        Artisan::call('migrate', [
            '--force' => true
        ]);
    }

    public static function publishAssets()
    {
        $source      = __DIR__ . '/../public';
        $destination = function_exists('app') && app() instanceof \Illuminate\Contracts\Foundation\Application ? public_path('crud') : getcwd() . '/public/crud';

        if (is_link($destination))
        {
            unlink($destination);
        }

        self::copyDirectory($source, $destination);
    }

    public static function copyDirectory($source, $destination)
    {
        if (!is_dir($source))
        {
            return;
        }

        if (!is_dir($destination))
        {
            mkdir($destination, 0777, true);
        }

        foreach (scandir($source) as $item)
        {
            if ($item === '.' || $item === '..')
            {
                continue;
            }

            $sourcePath      = $source . DIRECTORY_SEPARATOR . $item;
            $destinationPath = $destination . DIRECTORY_SEPARATOR . $item;

            if (is_dir($sourcePath))
            {
                self::copyDirectory($sourcePath, $destinationPath);
            }
            else
            {
                copy($sourcePath, $destinationPath);
            }
        }
    }


    protected function registerErrorPages(): void
    {
        $this->callAfterResolving(ExceptionHandler::class, function ($handler)
        {
            if (! method_exists($handler, 'renderable'))
            {
                return;
            }

            $handler->renderable(function (HttpExceptionInterface $exception, Request $request)
            {
                $code = $exception->getStatusCode();

                if ($request->expectsJson() || $code === 503)
                {
                    return null;
                }

                if (! View::shared('errors'))
                {
                    View::share('errors', new ViewErrorBag);
                }

                return response(Blade::render('<x-crudPackage::errors.page :code="$code" />', ['code' => $code]), $code, $exception->getHeaders());
            });
        });
    }

    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/panel.php', 'crudPanel');
        $this->registerFallbackTranslations();

        EncryptCookies::except(Viewport::COOKIE);
    }

    protected function registerFallbackTranslations(): void
    {
        $this->app->extend('translation.loader', function ($loader, $app)
        {
            if (! $loader instanceof FileLoader)
            {
                return $loader;
            }

            $projectPath = $app['path.lang'];
            $paths       = array_values(array_diff($loader->paths(), [$projectPath]));
            $paths[]     = __DIR__ . '/../resources/lang';
            $paths[]     = $projectPath;
            $fallback    = new FileLoader($app['files'], $paths);

            foreach ($loader->jsonPaths() as $jsonPath)
            {
                $fallback->addJsonPath($jsonPath);
            }

            foreach ($loader->namespaces() as $namespace => $hint)
            {
                $fallback->addNamespace($namespace, $hint);
            }

            return $fallback;
        });
    }

    protected function loadHelpers()
    {
        $helperFile = __DIR__.'/Helpers/helpers.php';

        if (file_exists($helperFile)) {
            require_once $helperFile;
        }
    }
    protected function replaceWebRoutes()
    {
        $webRouteFile = base_path('routes/web.php');

        if (File::exists($webRouteFile))
        {
            File::delete($webRouteFile);
        }

        $packageRoutes = __DIR__ . '/../routes/web.php';

        File::copy($packageRoutes, $webRouteFile);
    }

    protected function removeDirectory($directory)
    {
        if (!file_exists($directory)) return true;

        if (is_link($directory))
        {
            return unlink($directory);
        }

        if (is_dir($directory))
        {
            return rmdir($directory);
        }

        return unlink($directory);
    }
}