<?php

declare(strict_types=1);

namespace Newsman\Sdk\Remarketing;

use Newsman\Sdk\Exception\InvalidArgumentException;

/**
 * Renders the NewsMAN Remarketing JavaScript for a page: the loader and the events of the page.
 *
 *     $script = TrackingScript::fromSettings($newsman->remarketing()->getSettings(1000))
 *         ->currency('RON')
 *         ->identify('john@example.org', 'John', 'Doe')
 *         ->viewProduct(['id' => 'S-003', 'name' => 'Elkton Jacket', 'category' => 'Jackets', 'price' => '249']);
 *
 *     echo $script->render();          // a <script> element, to print before </body>
 *
 * Every value is JSON-encoded in a way that cannot close the script element or break out of a
 * string, so data coming from customers (names, search terms, product titles) is safe to pass.
 */
final class TrackingScript
{
    public const DEFAULT_SCRIPT_HOST = 'https://t.newsmanapp.com';

    private const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

    private string $remarketingId;

    private string $scriptHost = self::DEFAULT_SCRIPT_HOST;

    private ?string $nonce = null;

    private ?string $currency = null;

    private bool $sendPageview = true;

    private bool $ecommerce = false;

    /** @var array<string, mixed> */
    private array $config = [];

    /** @var array<int, string> JavaScript statements, in order */
    private array $statements = [];

    /**
     * @param string $remarketingId The remarketing id of the list, "site-list-form-hash", from the
     *                              NewsMAN account (Settings > Remarketing)
     */
    public function __construct(string $remarketingId)
    {
        $remarketingId = trim($remarketingId);
        if (1 !== preg_match('/^[A-Za-z0-9]+(-[A-Za-z0-9]+){3}$/D', $remarketingId)) {
            throw new InvalidArgumentException('The remarketing id must have four parts joined by dashes: site-list-form-hash.');
        }

        $this->remarketingId = $remarketingId;
    }

    /**
     * @param mixed $settings The answer of remarketing.getSettings
     */
    public static function fromSettings($settings): self
    {
        $parts = [];
        foreach (['site_id', 'list_id', 'form_id', 'control_list_hash'] as $key) {
            $value = is_array($settings) ? ($settings[$key] ?? null) : null;
            if (!is_scalar($value) || '' === (string) $value) {
                throw new InvalidArgumentException(sprintf('The remarketing settings have no %s.', $key));
            }
            $parts[] = (string) $value;
        }

        return new self(implode('-', $parts));
    }

    public function getRemarketingId(): string
    {
        return $this->remarketingId;
    }

    /**
     * Sets the nonce of the page's Content Security Policy on the script element.
     */
    public function nonce(?string $nonce): self
    {
        $this->nonce = $nonce;

        return $this;
    }

    /**
     * Loads the tracking script from another host (a first-party proxy of t.newsmanapp.com).
     */
    public function scriptHost(string $url): self
    {
        if (1 !== preg_match('#^https://[A-Za-z0-9.-]+(:\d+)?(/[A-Za-z0-9._~/-]*)?$#D', $url)) {
            throw new InvalidArgumentException('The script host must be an https URL without a query string.');
        }
        $this->scriptHost = rtrim($url, '/');

        return $this;
    }

    /**
     * Sets the currency of the prices on the page, for example "EUR".
     */
    public function currency(string $code): self
    {
        $this->currency = $code;

        return $this;
    }

    /**
     * Sets one option of the tracker (_nzm_config), for example "no_tracking" => 1.
     *
     * @param mixed $value
     */
    public function config(string $name, $value): self
    {
        if (1 !== preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $name)) {
            throw new InvalidArgumentException('The option name is not valid.');
        }
        $this->config[$name] = $value;

        return $this;
    }

    /**
     * Leaves out the page view the script sends at its end. For a script that only reports an
     * action made on a page already tracked.
     */
    public function withoutPageview(): self
    {
        $this->sendPageview = false;

        return $this;
    }

    /**
     * Tells the tracker who the visitor is, after a login or once the email is known.
     */
    public function identify(string $email, string $firstname = '', string $lastname = ''): self
    {
        $person = ['email' => $email];
        if ('' !== $firstname) {
            $person['first_name'] = $firstname;
        }
        if ('' !== $lastname) {
            $person['last_name'] = $lastname;
        }
        $this->statements[] = '_nzm.identify(' . self::json($person) . ');';

        return $this;
    }

    /**
     * A product page was viewed.
     *
     * @param array<string, mixed> $product id, name, category, price, and optionally brand, variant
     */
    public function viewProduct(array $product): self
    {
        $this->ecommerce = true;
        $this->run('ec:addProduct', self::product($product));
        $this->run('ec:setAction', 'detail');

        return $this;
    }

    /**
     * Products were shown in a list (category page, search results).
     *
     * @param array<int, array<string, mixed>> $products Each with id, name, category, and optionally list, position
     */
    public function viewList(array $products): self
    {
        $this->ecommerce = true;
        foreach ($products as $product) {
            $this->run('ec:addImpression', self::product($product));
        }

        return $this;
    }

    /**
     * A product was added to the cart.
     *
     * @param array<string, mixed> $product id, name, price, quantity, and optionally brand, category
     */
    public function addToCart(array $product): self
    {
        $this->ecommerce = true;
        $this->run('ec:addProduct', self::product($product));
        $this->run('ec:setAction', 'add');
        $this->run('send', 'event', 'UX', 'click', 'add to cart');

        return $this;
    }

    /**
     * A product was removed from the cart.
     *
     * @param array<string, mixed> $product id and quantity
     */
    public function removeFromCart(array $product): self
    {
        $this->ecommerce = true;
        $this->run('ec:addProduct', self::product($product));
        $this->run('ec:setAction', 'remove');
        $this->run('send', 'event', 'UX', 'click', 'remove from cart');

        return $this;
    }

    /**
     * An order was placed. Print it once, on the page shown right after the purchase.
     *
     * @param array<string, mixed>             $order    id and revenue, and optionally affiliation, tax, shipping
     * @param array<int, array<string, mixed>> $products Each with id, name, category, price, quantity
     */
    public function purchase(array $order, array $products): self
    {
        if (!isset($order['id']) || !is_scalar($order['id']) || '' === (string) $order['id']) {
            throw new InvalidArgumentException('The purchase needs the order id.');
        }
        if ([] === $products) {
            throw new InvalidArgumentException('The purchase needs at least one product.');
        }

        $this->ecommerce = true;
        foreach ($products as $product) {
            $this->run('ec:addProduct', self::product($product));
        }
        $this->run('ec:setAction', 'purchase', $order);

        return $this;
    }

    /**
     * Reports a custom event with its properties.
     *
     * @param array<string, mixed> $properties
     */
    public function track(string $event, array $properties = []): self
    {
        $this->statements[] = '_nzm.track(' . self::json($event) . ', ' . self::json([] === $properties ? new \stdClass() : $properties) . ');';

        return $this;
    }

    /**
     * Adds any other tracker command: _nzm.run(...$arguments).
     *
     * @param mixed ...$arguments
     */
    public function run(...$arguments): self
    {
        if ([] === $arguments) {
            throw new InvalidArgumentException('A tracker command needs at least its name.');
        }
        $this->statements[] = '_nzm.run(' . implode(', ', array_map([self::class, 'json'], $arguments)) . ');';

        return $this;
    }

    /**
     * The JavaScript alone, without the script element: for a page that prints scripts through
     * its own mechanism.
     */
    public function renderJs(): string
    {
        $lines = ['var _nzm = _nzm || []; var _nzm_config = _nzm_config || [];'];
        foreach ($this->config as $name => $value) {
            $lines[] = '_nzm_config[' . self::json($name) . '] = ' . self::json($value) . ';';
        }
        $lines[] = '(function(w, d, e, f, c, l, n) { ["identify", "track", "run"].map(function(m) { w[f][m] = function() { w[f].push([m].concat([].slice.call(arguments))); }; });'
            . ' l = d.createElement(e); l.async = 1; l.src = (w[c].js_prefix || ' . self::json($this->scriptHost) . ') + "/jt/t.js";'
            . ' l.setAttribute("data-site-id", ' . self::json($this->remarketingId) . ');'
            . ' n = d.getElementsByTagName(e)[0]; n.parentNode.insertBefore(l, n); })(window, document, "script", "_nzm", "_nzm_config");';

        if ($this->ecommerce) {
            $lines[] = '_nzm.run("require", "ec");';
        }
        if (null !== $this->currency) {
            $lines[] = '_nzm.run("set", "currencyCode", ' . self::json($this->currency) . ');';
        }
        foreach ($this->statements as $statement) {
            $lines[] = $statement;
        }
        if ($this->sendPageview) {
            $lines[] = '_nzm.run("send", "pageview");';
        }

        return implode("\n", $lines);
    }

    /**
     * The script element, ready to print before the closing body tag.
     */
    public function render(): string
    {
        $nonce = null === $this->nonce || '' === $this->nonce
            ? ''
            : ' nonce="' . htmlspecialchars($this->nonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';

        return '<script' . $nonce . ">\n" . $this->renderJs() . "\n</script>";
    }

    public function __toString(): string
    {
        return $this->render();
    }

    /**
     * @param mixed $product
     *
     * @return array<string, mixed>
     */
    private static function product($product): array
    {
        if (!is_array($product) || !isset($product['id']) || !is_scalar($product['id']) || '' === (string) $product['id']) {
            throw new InvalidArgumentException('A product needs an id.');
        }
        $clean = [];
        foreach ($product as $key => $value) {
            $clean[(string) $key] = $value;
        }

        return $clean;
    }

    /**
     * @param mixed $value
     */
    private static function json($value): string
    {
        try {
            return json_encode($value, self::JSON_FLAGS);
        } catch (\JsonException $exception) {
            throw new InvalidArgumentException(
                sprintf('A value of the tracking script cannot be encoded: %s.', $exception->getMessage()),
                0,
                $exception
            );
        }
    }
}
