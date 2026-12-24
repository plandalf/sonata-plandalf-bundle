<?php

namespace Plandalf\SonataPlandalfBundle;

use Symfony\Component\Filesystem\Filesystem;

final class Shop
{
    public const NOTE = 'Add your site’s address in Plandalf under Settings > Advanced > Test domains and connect a Stripe test account. Without both the checkout is live even when you choose Test.';
    private const DEFAULTS = ['host' => 'admin.plandalf.dev', 'mode' => 'live', 'load_on_every_page' => false];

    public function __construct(private string $path)
    {
    }

    public function read(): array
    {
        $data = is_file($this->path) ? json_decode(file_get_contents($this->path), true) : null;

        return array_filter((array) $data, static fn ($v) => null !== $v) + self::DEFAULTS;
    }

    public function save(array $data): void
    {
        new Markup($data);
        (new Filesystem())->dumpFile($this->path, json_encode($data, JSON_THROW_ON_ERROR));
    }
}
