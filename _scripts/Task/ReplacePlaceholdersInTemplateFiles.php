<?php
/**
 * Bright Nucleus Boilerplate.
 *
 * @package   BrightNucleus\Boilerplate
 * @author    Alain Schlesser <alain.schlesser@gmail.com>
 * @license   MIT
 * @link      http://www.brightnucleus.com/
 * @copyright 2016 Alain Schlesser, Bright Nucleus
 */

namespace BrightNucleus\Boilerplate\Scripts\Task;

use BrightNucleus\Boilerplate\Scripts\SetupHelper;
use Composer\Package\Loader\ValidatingArrayLoader;
use Composer\Util\Filesystem;
use Mustache\Engine;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

class ReplacePlaceholdersInTemplateFiles extends AbstractTask
{
    // Only the generator's own top-level files can be replaced.
    private const REPLACEABLE = ['.gitignore', 'CHANGELOG.md', 'LICENSE', 'README.md', 'composer.json'];

    public function complete()
    {
        $root = SetupHelper::getRootFolder();
        $templates = new RecursiveDirectoryIterator("$root/_templates", RecursiveDirectoryIterator::SKIP_DOTS);
        $extension = $this->getConfigKey('TemplateExtension');
        $values = $this->getPlaceholderArray();
        $outputs = [];

        // Check every destination and render every file before changing the project.
        $iterator = new RecursiveIteratorIterator($templates, RecursiveIteratorIterator::SELF_FIRST);
        foreach ($iterator as $file) {
            if ($file->isLink()) {
                throw new RuntimeException("Unexpected template link at $file.");
            }
            if ($file->isDir()) {
                continue;
            }

            $path = str_replace('\\', '/', $iterator->getSubIterator()->getSubPathname());
            if ($extension !== '' && str_ends_with($path, $extension)) {
                $path = substr($path, 0, -strlen($extension));
            }
            if (!$file->isFile() || isset($outputs[$path]) || !$this->canWrite($root, $path)) {
                throw new RuntimeException("Cannot generate $path in this project.");
            }

            $template = file_get_contents($file->getPathname());
            if ($template === false) {
                throw new RuntimeException("Cannot read $file.");
            }
            $outputs[$path] = $this->render($path, $template, $values);
        }

        if (!isset($outputs['composer.json'])) {
            throw new RuntimeException('Missing composer.json template.');
        }
        $filesystem = new Filesystem();
        foreach ($outputs as $path => $contents) {
            $filesystem->ensureDirectoryExists(dirname("$root/$path"));
            if (file_put_contents("$root/$path", $contents) !== strlen($contents)) {
                throw new RuntimeException("Cannot write $path.");
            }
        }
    }

    private function canWrite(string $root, string $path): bool
    {
        foreach (explode('/', $path) as $part) {
            if (in_array(strtolower($part), ['', '.', '..', '.git'], true)) {
                return false;
            }
        }

        // A new top-level directory cannot contain a link to an existing project.
        $top = $root . '/' . explode('/', $path, 2)[0];
        if (is_link($top)) {
            return false;
        }
        if (!file_exists($top)) {
            return true;
        }

        return in_array($path, self::REPLACEABLE, true) && is_file($top) && stat($top)['nlink'] === 1;
    }

    private function render(string $path, string $template, array $values): string
    {
        $json = str_ends_with($path, '.json');
        $mustache = new Engine([
            'strict_tags' => true,
            'escape' => static fn($value) => $json
                ? substr(json_encode((string) $value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES), 1, -1)
                : $value,
        ]);
        $contents = $mustache->render($template, $values);
        if ($json) {
            $data = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
            if ($path === 'composer.json') {
                $name = $data['name'] ?? '';
                $error = ValidatingArrayLoader::hasPackageNamingError($name);
                if ($error !== null) {
                    throw new RuntimeException($error);
                }
                if (isset($data['require'][$name]) || isset($data['require-dev'][$name])) {
                    throw new RuntimeException("Package $name cannot require itself.");
                }
            }
        } elseif (str_ends_with($path, '.php')) {
            token_get_all($contents, TOKEN_PARSE);
        }
        return $contents;
    }

    /**
     * Get an array of placeholder => value combinations to be used by Mustache.
     *
     * @since 0.1.0
     *
     * @return array Array of placeholder => value combinations.
     */
    protected function getPlaceholderArray()
    {
        $placeholderArray = [];
        foreach ($this->getConfigKey('Placeholders') as $key => $data) {
            $placeholderArray[$key] = $data['value'];
        }

        return $placeholderArray;
    }
}
