# Plandalf for Sonata Admin 4

Setup guide with screenshots: https://plandalf.com/docs/frameworks/sonata-admin

Add a Buy button, inline Checkout or Deadline timer to a Doctrine page. Sellers need a Plandalf account. Free for your first $2k in sales.

## Install

In a Symfony app with Sonata Admin and Sonata Doctrine ORM Admin configured, install from the [v1.0.0 release](https://github.com/plandalf/sonata-plandalf-bundle/releases/download/v1.0.0/sonata-plandalf-bundle-1.0.0.zip) via Composer:

```sh
composer config repositories.plandalf vcs https://github.com/plandalf/sonata-plandalf-bundle
composer require plandalf/sonata-plandalf-bundle:^1.0
```

Add `Plandalf\SonataPlandalfBundle\SonataPlandalfBundle::class => ['all' => true],` in config/bundles.php. Enable framework CSRF protection and sessions. In config/routes.yaml add:

```yaml
plandalf:
  resource: '../vendor/plandalf/sonata-plandalf-bundle/src/SettingsController.php'
  type: attribute
  prefix: /admin
```

Clear the Symfony cache. Open **Plandalf settings** as ROLE_ADMIN. Keep var/plandalf.json writable, persistent and shared between web nodes. Defaults are admin.plandalf.dev, Live and load on every page off. For Deadline timers use your shop’s own host. For example choose YOUR-ORG.plandalf.dev and Test. Add your site’s address in Plandalf under Settings > Advanced > Test domains and connect a Stripe test account. Without both the checkout is live even when you choose Test.

## Page fields

Add three nullable JSON properties to your entity, for example `#[ORM\Column(type: 'json', nullable: true)] public ?array $buy = null;` with Doctrine ORM Mapping imported as ORM. Repeat for checkout and timer. Generate and apply your normal database migration.

In your page admin import `use Plandalf\SonataPlandalfBundle\Form\{BuyType, CheckoutType, TimerType};`. In configureFormFields use:

```php
$form->with('Plandalf Buy button')->add('buy', BuyType::class, ['label'=>false, 'required'=>false])->end();
$form->with('Plandalf inline Checkout')->add('checkout', CheckoutType::class, ['label'=>false, 'required'=>false])->end();
$form->with('Plandalf Deadline timer')->add('timer', TimerType::class, ['label'=>false, 'required'=>false])->end();
```

In configureListFields use `$list->add('buy','string',['sortable'=>false,'template'=>'@SonataPlandalf/list.html.twig']);`. In configureShowFields use `$show->add('buy','string',['template'=>'@SonataPlandalf/show.html.twig']);`. Repeat for checkout and timer.

Paste a Checkout link or its slug. A button opens the Checkout over the page and needs Button text. An inline Checkout sits in the page. A Deadline timer uses a Timer slug. Clear the link or standalone timer slug to remove an element.

## Public Twig

Include this once after the page content, outside paragraphs, in each public template including any separate mobile layout:

```twig
{% include '@SonataPlandalf/elements.html.twig' ignore missing with {buy: page.buy, checkout: page.checkout, timer: page.timer} only %}
```

For custom placement call `{{ plandalf_buy(page.buy) }}`, `{{ plandalf_checkout(page.checkout) }}`, `{{ plandalf_timer(page.timer) }}`, then `{{ plandalf_scripts() }}` before closing body. Pass the page nonce to plandalf_scripts if needed. Cache the rendered page as a whole. The visitor’s browser loads https://YOUR-ORG.plandalf.dev/js/plandalf-sdk.js asynchronously once on pages with an element or on every page when selected. The bundle makes no server requests to Plandalf. See https://plandalf.com/docs/help/troubleshooting#csp and Markup::policy().

Remove the admin fields, custom Twig calls, route and bundle entry before `composer remove plandalf/sonata-plandalf-bundle`. Clear Symfony and page caches after removal or settings changes. The optional include can stay. JSON values remain in the database.

MIT. Run `php tests/unit.php` for markup checks.

Use matching Symfony Form and Validator minor versions to avoid duplicate errors. Tested Sonata Admin 4.46.0 and Doctrine ORM Admin 4.22.0 with Symfony 6.4.53 on PHP 8.2.16, 7.4.27 on 8.3.11 and 8.2.2 on 8.4.19.
