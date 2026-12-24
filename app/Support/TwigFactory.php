<?php

declare(strict_types=1);

namespace App\Support;

use Twig\Environment;
use Twig\Extension\DebugExtension;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class TwigFactory
{
    /**
     * @param array<string,mixed> $settings
     */
    public static function create(array $settings): Environment
    {
        $loader = new FilesystemLoader($settings['twig']['path']);

        $twig = new Environment($loader, [
            'cache' => $settings['app']['debug'] ? false : $settings['twig']['cache'],
            'debug' => $settings['app']['debug'],
            'autoescape' => 'html',
            'strict_variables' => false,
        ]);

        if ($settings['app']['debug']) {
            $twig->addExtension(new DebugExtension());
        }

        $twig->addGlobal('app', $settings['app']);
        $twig->addGlobal('current_year', date('Y'));

        $twig->addFunction(new TwigFunction('asset', static function (string $path) use ($settings): string {
            $path = ltrim($path, '/');
            $url = '/assets/' . $path;
            $file = $settings['root'] . '/public/assets/' . $path;
            $version = is_file($file)
                ? (string) filemtime($file)
                : (string) ($settings['app']['version'] ?? '');

            return $version === '' ? $url : $url . '?v=' . rawurlencode($version);
        }));

        $twig->addFunction(new TwigFunction('media', static function (?string $path): string {
            return media_url($path);
        }));

        return $twig;
    }
}
