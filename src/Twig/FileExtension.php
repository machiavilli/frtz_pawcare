<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class FileExtension extends AbstractExtension
{
    private string $projectDir;

    public function __construct(string $projectDir)
    {
        $this->projectDir = $projectDir;
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('file_exists_web', [$this, 'fileExistsWeb']),
        ];
    }

    public function fileExistsWeb(string $path): bool
    {
        // Remove leading slash if present
        $path = ltrim($path, '/');
        // Check if file exists in the public directory
        return file_exists($this->projectDir . '/public/' . $path);
    }
}
