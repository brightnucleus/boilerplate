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

namespace BrightNucleus\Boilerplate\Scripts;

use BrightNucleus\Boilerplate\Scripts\Task\AskAboutProjectParameters;
use BrightNucleus\Boilerplate\Scripts\Task\InitializeVCS;
use BrightNucleus\Boilerplate\Scripts\Task\ReplacePlaceholdersInTemplateFiles;
use BrightNucleus\Boilerplate\Scripts\Task\VerifyProjectParameters;
use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\Config\ConfigInterface;
use Composer\Script\Event;
use Composer\Util\Filesystem;
use RuntimeException;

/**
 * Class Setup.
 *
 * @since   0.1.0
 *
 * @package BrightNucleus\Boilerplate\Scripts
 * @author  Alain Schlesser <alain.schlesser@gmail.com>
 */
class Setup
{
    private const GENERATOR_DIRECTORIES = ['_config', '_templates', '_scripts'];

    /**
     * Run the setup, one task at a time.
     *
     * @since 0.1.0
     *
     * @param Event $event The Composer event that is being handled.
     */
    public static function run(Event $event)
    {
        $root = SetupHelper::getRootFolder();
        $vendor = $event->getComposer()->getConfig()->get('vendor-dir');
        if (realpath($root) !== getcwd() || !is_dir($vendor) || realpath($vendor) !== realpath($root . '/vendor')
            || is_link($root . '/vendor') || file_exists($root . '/.git') || is_link($root . '/.git')) {
            throw new RuntimeException('Run composer create-project in a fresh target with a local vendor directory.');
        }
        foreach (self::GENERATOR_DIRECTORIES as $folder) {
            if (!is_dir("$root/$folder") || is_link("$root/$folder")) {
                throw new RuntimeException("Expected a local $folder directory.");
            }
        }

        foreach (['GIT_DIR', 'GIT_COMMON_DIR', 'GIT_WORK_TREE', 'GIT_INDEX_FILE', 'GIT_OBJECT_DIRECTORY'] as $variable) {
            if (getenv($variable) !== false) {
                throw new RuntimeException("Unset $variable before creating a new repository.");
            }
        }

        $event->getIO()->write('<info>Now running setup tasks...</info>');
        $config = static::getConfig($event);
        $tasks  = static::getSetupTasks($event);
        foreach ($tasks as $task) {
            /** @var SetupTask $taskStep */
            $taskStep = new $task($config, $event);
            $event->getIO()->write(
                sprintf(
                    '<info>Task %1$s</info>',
                    $taskStep->getName()
                )
            );
            $taskStep->complete();
        }
        // Composer manages VCS history and reconciles vendor against the new manifest.
        $filesystem = new Filesystem();
        foreach (self::GENERATOR_DIRECTORIES as $folder) {
            if (!$filesystem->removeDirectory("$root/$folder")) {
                throw new RuntimeException("Failed to remove $folder from the generated project.");
            }
        }
    }

    /**
     * Get the key that is used in the `composer.json` file to pass extra information.
     *
     * @since 0.1.4
     *
     * @return string
     */
    protected static function getExtraKey()
    {
        return 'brightnucleus-boilerplate';
    }

    /**
     * Get the set of tasks to complete, in the correct order.
     *
     * @since 0.1.0
     *
     * @param Event $event The Composer event that is being handled.
     *
     * @return array Array of classes implementing the SetupTask interface.
     */
    protected static function getSetupTasks(Event $event)
    {
        return [
            AskAboutProjectParameters::class,
            VerifyProjectParameters::class,
            ReplacePlaceholdersInTemplateFiles::class,
            InitializeVCS::class,
        ];
    }

    /**
     * Get the configuration file to use.
     *
     * @since 0.1.4
     *
     * @param Event $event The Composer event that is being handled.
     *
     * @return ConfigInterface Configuration file to use.
     */
    protected static function getConfig(Event $event)
    {
        $key   = static::getExtraKey();
        $extra = $event->getComposer()->getPackage()->getExtra();

        $configFile = isset($extra[$key])
                      && isset($extra[$key]['config-file'])
            ? $extra[$key]['config-file']
            : '_config/defaults.php';

        $configPrefix = isset($extra[$key])
                        && isset($extra[$key]['config-prefix'])
            ? $extra[$key]['config-prefix']
            : 'BrightNucleus/Boilerplate';

        $root = realpath(SetupHelper::getRootFolder());
        $path = realpath($root . '/' . $configFile);
        if (!$path || !is_file($path) || !str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Use a configuration file inside the new project.');
        }

        return ConfigFactory::create($path)->getSubConfig($configPrefix);
    }
}
