# Production Readiness & Performance

The framework is engineered for zero-overhead performance in production through ahead-of-time (AOT) compilation of configuration, dependency injection definitions, and routing tables.

---

## The 3 Pillars of Framework Production Performance

```mermaid
flowchart TD
    subgraph Production Compilation
        P1["1. Compiled Environment<br/>(var/cache/env.php)"]
        P2["2. Compiled DI Container<br/>(var/cache/CompiledContainer.php)"]
        P3["3. Compiled Route Dispatcher<br/>(var/cache/routes.cache.php)"]
    end

    P1 --> FastBoot[Zero I/O & Reflection at<br/>Runtime]
    P2 --> FastBoot
    P3 --> FastBoot
```

---

### Pillar 1: Compiled Environment (`env.php`)

In development, the framework parses the `.env` file via `vlucas/phpdotenv`. In production, parsing `.env` on every request introduces unnecessary file parsing and string splitting.

To compile `.env` into a single standalone PHP array:

```bash
php vendor/bin/dump_env.php
```

This generates `var/cache/env.php`. When this file exists, `ConfigFactory` loads the cached array directly into `$_ENV` and `$_SERVER` with zero file parsing overhead.

> [!IMPORTANT]
> **Custom Cache Directory Discovery (`APP_CACHE_DIR`)**:
> If your application sets a custom cache folder other than `var/cache`, set `APP_CACHE_DIR` in your server environment variables (`$_SERVER['APP_CACHE_DIR']` or `getenv('APP_CACHE_DIR')`), or pass `cacheDir` directly when instantiating `ConfigFactory` in `public/index.php`.

---

### Pillar 2: Compiled DI Container (`CompiledContainer.php`) & Property Cache

In development, PHP-DI uses reflection to autowire constructors on the fly and discover `#[Property]` classes.

In production (when `app.env` is set to `'production'` or `'prod'`), the container bootstrap creates two optimized cache files in `var/cache/`:
1. `CompiledContainer.php`: Compiled PHP-DI dependency graph and factories.
2. `property_classes.php`: Compiled list of discovered `#[Property]` classes.

---

### Pillar 3: Compiled Route Dispatcher (`routes.cache.php`)

In development, `AttributeRouteLoader` dynamically scans controller classes in your `src/` directory to discover route attributes (`#[Get]`, `#[Post]`, `#[Route]`), enabling instant hot reloading when you add or modify routes.

In production (when `app.env` is set to `'production'` or `'prod'`), `RouterFactory` automatically compiles the route table into FastRoute cache:
```
var/cache/routes.cache.php
```
Subsequent requests load the pre-compiled regex dispatcher directly from disk with zero directory scanning and zero reflection.

---

## Production Deployment Checklist

When deploying your application to a production environment:

1. **Configure Environment Variables**:
   * Set `APP_ENV=production`
   * Set `APP_DEBUG=false`
2. **Compile the Environment**:
   ```bash
   php vendor/bin/dump_env.php
   ```
3. **Clear / Reset Previous Release Caches**:
   ```bash
   php vendor/bin/clear_cache.php
   ```
4. **Ensure Directory Permissions**:
   * Verify that `var/cache/` and `var/log/` are writable by the web server user (`www-data`, `nginx`, etc.).

---

## Scheduled Maintenance & Cache Pruning

File-based PSR-16 cache items can accumulate expired entries over time. Set up a periodic cron job to prune expired cache items without clearing valid active data (the maintenance tool bootstraps the container automatically):

```bash
# Prune expired PSR-16 cache files every hour
0 * * * * cd /path/to/project && php vendor/bin/clear_cache.php --prune > /dev/null 2>&1
```
