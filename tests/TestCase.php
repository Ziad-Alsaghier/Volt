<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Entries the application actually asks Vite for. Filament renders the panel
     * theme from the panel provider, and the portal/welcome views load the app bundle.
     *
     * @var list<string>
     */
    private const VITE_ENTRIES = [
        'resources/css/app.css',
        'resources/js/app.js',
        'resources/css/filament/admin/theme.css',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->stubViteManifest();
    }

    /**
     * A fresh clone has no public/build, so every page-rendering test used to die on
     * ViteManifestNotFoundException. Stub the manifest in the testing environment so
     * the suite reports real failures only - and never requires `npm run build`.
     */
    private function stubViteManifest(): void
    {
        $manifestPath = public_path('build/manifest.json');

        if (file_exists($manifestPath)) {
            return;
        }

        $directory = dirname($manifestPath);

        if (! is_dir($directory) && ! mkdir($directory, 0o755, true) && ! is_dir($directory)) {
            return;
        }

        $manifest = [];

        foreach (self::VITE_ENTRIES as $entry) {
            $name = pathinfo($entry, PATHINFO_FILENAME);
            $extension = pathinfo($entry, PATHINFO_EXTENSION);

            $manifest[$entry] = [
                'file' => 'assets/'.$name.'-test.'.$extension,
                'src' => $entry,
                'isEntry' => true,
            ];
        }

        file_put_contents($manifestPath, (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
