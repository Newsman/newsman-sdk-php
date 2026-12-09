# Bridges

A bridge makes the SDK at home in a framework or a shop platform: the API client built from
the settings of the host, handed to your classes the way the host does it (its service
container, its registry), with its logger, its HTTP stack and its mailer. No API logic lives in
a bridge. Each one is a Composer package of its own that requires `newsman/newsman-sdk-php`,
in a repository of its own.

| Package                                 | For                          | What it gives                                                             |
|-----------------------------------------|------------------------------|---------------------------------------------------------------------------|
| `newsman/newsman-bridge-symfony-mailer` | Symfony Mailer 5.4 to 8      | Mailer transport over the transactional API (`newsman+api://`)            |
| `newsman/newsman-bridge-symfony-bundle` | Symfony 6.4 to 8             | Configuration; the client, every API class and the helpers as services; mailer; SMS for Notifier; `bin/console newsman`; webhooks |
| `newsman/newsman-bridge-laravel`        | Laravel 12 and 13            | Service provider, config, facade, container bindings, mailer, SMS, queue jobs, `php artisan newsman`, webhooks |
| `newsman/newsman-bridge-wordpress`      | WordPress plugins and themes | HTTP transport over the WordPress HTTP API, prefixed build                |
| `newsman/newsman-bridge-magento2`       | Magento 2.4.4 and above      | Module `Newsman_SdkBridge`: the client of a store by constructor injection (`di.xml`) |
| `newsman/newsman-bridge-opencart`       | OpenCart 3 and 4             | The client of a store from extension settings, shared through the registry, OpenCart log |
| `newsman/newsman-bridge-prestashop`     | PrestaShop 8 and 9           | The client of a shop from module configuration, service definitions, PrestaShop logs |
| `newsman/newsman-bridge-cscart`         | CS-Cart 4.20, 4.21; Multi-Vendor 4.22 | The client of a storefront from add-on settings, service provider for `Tygh::$app`, proxy, logs |
| `newsman/newsman-bridge-shopware`       | Shopware 6.7                 | The client of a sales channel from plugin configuration, parent service, mailer |
| `newsman/newsman-bridge-sylius`         | Sylius 2                     | The client of a channel, on top of the Symfony bundle                     |
| `newsman/newsman-bridge-drupal`         | Drupal 10.3 and 11           | Module `newsman_sdk`: settings form, the client as a service, mail plugin, Drush command; Drupal Commerce mappers |
| `newsman/newsman-bridge-joomla`         | Joomla 4.4 to 6              | The client from the parameters of a component or plugin, Joomla's HTTP client and log, console command; VirtueMart and HikaShop mappers |
| `newsman/newsman-bridge-psr11`          | Laminas, Mezzio, Slim (any PSR-11 container) | Container factories and definitions, laminas-cli command    |
| `newsman/newsman-bridge-yii2`           | Yii 2                        | Application component, container, mailer, `yii newsman`                   |
| `newsman/newsman-bridge-codeigniter4`   | CodeIgniter 4.4 and above    | Config class, services, `php spark newsman`                               |
| `newsman/newsman-bridge-cakephp`        | CakePHP 5                    | Plugin: the client in the container, mail transport, `bin/cake newsman`   |
| `newsman/newsman-bridge-craft`          | Craft CMS 5                  | Plugin: settings, application component, mail transport type, `craft newsman`; Craft Commerce mappers |
| `newsman/newsman-bridge-typo3`          | TYPO3 13.4                   | Extension `newsman_sdk`: services, the account per site, mail transport, `typo3 newsman`; an archive for installations without Composer |
| `newsman/newsman-bridge-openmage`       | OpenMage 20; Magento 1.9.4 on PHP 7.4 | Module `Newsman_Sdk`: the client of a store from a helper, optional mail transport (OpenMage), shell script; order and customer mappers; an archive for shops without Composer |
| `newsman/newsman-bridge-whmcs`          | WHMCS                        | Addon module, the client for hooks, mail provider; invoice and client mappers. Written from the public documentation, **not run in WHMCS** |

The Laravel package, the Symfony bundle, the Shopware package, the Craft plugin and the TYPO3
extension use the Symfony Mailer transport; the Sylius plugin uses the Symfony bundle; the
Craft plugin uses the Yii 2 package. The Laravel package also has mappers for two shops built
on Laravel, Bagisto and Lunar.

The providers of the shop platforms (Magento 2, OpenCart, PrestaShop, CS-Cart, Shopware,
Sylius) and of the other packages (Drupal, Joomla, PSR-11, Yii 2, CodeIgniter 4,
CakePHP, Craft, TYPO3, OpenMage, WHMCS) all implement `Newsman\Sdk\ClientProviderInterface`
of the SDK, so code written against the interface runs on each of them. See "Several accounts: a client per store" in the
[configuration guide](../docs/guide/configuration.md).

## Repositories

| Package                                 | Repository                                                                                        |
|-----------------------------------------|---------------------------------------------------------------------------------------------------|
| `newsman/newsman-sdk-php`               | [Newsman/newsman-sdk-php](https://github.com/Newsman/newsman-sdk-php) (this one)                  |
| `newsman/newsman-bridge-symfony-mailer` | [Newsman/newsman-bridge-symfony-mailer](https://github.com/Newsman/newsman-bridge-symfony-mailer) |
| `newsman/newsman-bridge-symfony-bundle` | [Newsman/newsman-bridge-symfony-bundle](https://github.com/Newsman/newsman-bridge-symfony-bundle) |
| `newsman/newsman-bridge-laravel`        | [Newsman/newsman-bridge-laravel](https://github.com/Newsman/newsman-bridge-laravel)               |
| `newsman/newsman-bridge-wordpress`      | [Newsman/newsman-bridge-wordpress](https://github.com/Newsman/newsman-bridge-wordpress)           |
| `newsman/newsman-bridge-magento2`       | [Newsman/newsman-bridge-magento2](https://github.com/Newsman/newsman-bridge-magento2)             |
| `newsman/newsman-bridge-opencart`       | [Newsman/newsman-bridge-opencart](https://github.com/Newsman/newsman-bridge-opencart)             |
| `newsman/newsman-bridge-prestashop`     | [Newsman/newsman-bridge-prestashop](https://github.com/Newsman/newsman-bridge-prestashop)         |
| `newsman/newsman-bridge-cscart`         | [Newsman/newsman-bridge-cscart](https://github.com/Newsman/newsman-bridge-cscart)                 |
| `newsman/newsman-bridge-shopware`       | [Newsman/newsman-bridge-shopware](https://github.com/Newsman/newsman-bridge-shopware)             |
| `newsman/newsman-bridge-sylius`         | [Newsman/newsman-bridge-sylius](https://github.com/Newsman/newsman-bridge-sylius)                 |
| `newsman/newsman-bridge-drupal`         | [Newsman/newsman-bridge-drupal](https://github.com/Newsman/newsman-bridge-drupal)                 |
| `newsman/newsman-bridge-joomla`         | [Newsman/newsman-bridge-joomla](https://github.com/Newsman/newsman-bridge-joomla)                 |
| `newsman/newsman-bridge-psr11`          | [Newsman/newsman-bridge-psr11](https://github.com/Newsman/newsman-bridge-psr11)                   |
| `newsman/newsman-bridge-yii2`           | [Newsman/newsman-bridge-yii2](https://github.com/Newsman/newsman-bridge-yii2)                     |
| `newsman/newsman-bridge-codeigniter4`   | [Newsman/newsman-bridge-codeigniter4](https://github.com/Newsman/newsman-bridge-codeigniter4)     |
| `newsman/newsman-bridge-cakephp`        | [Newsman/newsman-bridge-cakephp](https://github.com/Newsman/newsman-bridge-cakephp)               |
| `newsman/newsman-bridge-craft`          | [Newsman/newsman-bridge-craft](https://github.com/Newsman/newsman-bridge-craft)                   |
| `newsman/newsman-bridge-typo3`          | [Newsman/newsman-bridge-typo3](https://github.com/Newsman/newsman-bridge-typo3)                   |
| `newsman/newsman-bridge-openmage`       | [Newsman/newsman-bridge-openmage](https://github.com/Newsman/newsman-bridge-openmage)             |
| `newsman/newsman-bridge-whmcs`          | [Newsman/newsman-bridge-whmcs](https://github.com/Newsman/newsman-bridge-whmcs)                   |

Until the packages are on Packagist, each bridge takes the SDK (and the other bridges it needs)
from these Git repositories: its `composer.json` has `repositories` entries of type `vcs` and
`minimum-stability: dev`; the SDK and the bridges alias their `main` branch to `1.0.x-dev`.

The bridges for shops (WooCommerce in the WordPress one, Magento 2, OpenCart, PrestaShop,
CS-Cart, Shopware, Sylius, Drupal Commerce, VirtueMart and HikaShop in the Joomla one, Bagisto
and Lunar in the Laravel one, Craft Commerce, OpenMage, and WHMCS invoices) also have two
mappers: `OrderMapper` copies an order of the shop
into the SDK's `Remarketing\Order`, `SubscriberMapper` a customer or the buyer of an order
into a subscriber row. See "Orders and customers for NewsMAN" in each README.

The bridges were also run inside the real platform (see "Tested with" in each README): their unit
tests use stand-ins for the platform, which cannot tell whether the platform really behaves
that way. The one exception is WHMCS, paid closed software with no copy to run it in: its
README says what to check first.
