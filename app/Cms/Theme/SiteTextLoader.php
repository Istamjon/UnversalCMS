<?php

namespace App\Cms\Theme;

use App\Cms\Install\Installation;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\Arr;

/** Tarjima fayllarini o'qiydigan Laravel yuklagichi ustiga paneldan o'zgartirilgan sayt matnlarini qo'yadi. */
class SiteTextLoader implements Loader
{
    public function __construct(private Loader $files) {}

    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->files->load($locale, $group, $namespace);
        if ($group === 'site' && ($namespace === null || $namespace === '*') && Installation::done()) {
            foreach (rescue(fn () => SiteTexts::changed($locale), [], false) as $key => $text) {
                Arr::set($lines, $key, $text);
            }
        }

        return $lines;
    }

    public function addNamespace($namespace, $hint)
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path)
    {
        $this->files->addJsonPath($path);
    }

    public function namespaces()
    {
        return $this->files->namespaces();
    }

    public function __call(string $method, array $arguments): mixed
    {
        return $this->files->{$method}(...$arguments);
    }
}
