<?php

use Plandalf\SonataPlandalfBundle\{Markup, Shop};

require __DIR__.'/../src/Markup.php';
require __DIR__.'/../src/Shop.php';

function verify(bool $ok): void
{
    if (!$ok) {
        throw new RuntimeException('Check failed at line '.debug_backtrace()[0]['line']);
    }
}

$defaults = (new Shop(__DIR__.'/no-file'))->read();
$renderer = new Markup($defaults);
verify('live' === $defaults['mode'] && !$defaults['load_on_every_page']);
foreach (['evil.example', 'plandalf.dev', '-foo.plandalf.dev', 'x..plandalf.dev', 'host.plandalf.dev.evil'] as $host) {
    try {
        new Markup(['host' => $host] + $defaults);
        verify(false);
    } catch (InvalidArgumentException) {
    }
}
verify('slug' === Markup::slug(' &nbsp;https://example.test/slug/?a=1 '));
verify('' === $renderer->render('timer', ['timer' => 'x"']));
foreach (['link','mode','timer','frame','size','align'] as $field) {
    verify('' === $renderer->render('buy', [$field => '"><', 'unused' => ''] + ['link' => 'sale']));
}
$html = $renderer->render('buy', ['link' => 'sale', 'css' => 'x" onclick="bad', 'label' => '<img>', 'timer' => 'sale']);
verify(!str_contains($html, 'background:') && !str_contains($html, 'onclick="') && str_contains($html, '&lt;img&gt;'));
verify(str_contains($html, 'data-plandalf-apply-promo="sale"'));
verify(!str_contains($renderer->render('timer', ['frame' => 'bar', 'timer' => 'sale']), 'margin'));
foreach (array_slice($argv, 1) as $path) {
    $data = json_decode(file_get_contents($path), true);
    if (!is_array($data) || !is_string($data['kind'] ?? null) || '' === $renderer->render($data['kind'], $data)) {
        fwrite(STDERR, $path.": Invalid element. Check the Checkout link or Timer slug and options.\n");
        exit(1);
    }
}
echo PHP_VERSION." markup passed\n";
